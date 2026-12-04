<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *  Modified for MIKHMON V3 ROS 6 & 7 + FreeRADIUS Dynamic Status
 */
session_start();
error_reporting(0);

$session = isset($_GET['session']) ? trim($_GET['session']) : '';
$uname   = isset($_GET['name']) ? trim($_GET['name']) : '';
$source  = isset($_GET['source']) ? strtolower(trim($_GET['source'])) : 'auto'; // auto | local | radius
$format  = isset($_GET['format']) ? strtolower(trim($_GET['format'])) : 'html'; // html | json

$hotspotname = '';
$exp = '';
$detectedSource = '';
$detectedProfile = '';

include_once('../include/config.php');
include_once('../lib/ros_helper.php');
include_once('../lib/radius_db.php');

if ($session !== '' && isset($data[$session])) {
  $iphost      = explode('!', $data[$session][1])[1];
  $userhost    = explode('@|@', $data[$session][2])[1];
  $passwdhost  = explode('#|#', $data[$session][3])[1];
  $hotspotname = explode('%', $data[$session][4])[1];
}

// 1. Check Local MikroTik Hotspot User (ROS 6 & ROS 7)
if ($uname !== '' && $source !== 'radius' && !empty($iphost)) {
  include_once('../lib/routeros_api.class.php');
  $API = new RouterosAPI();
  $API->debug = false;
  $API->attempts = 1;
  $API->timeout = 2;
  $API->delay = 0;
  if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
    $getname = $API->comm('/ip/hotspot/user/print', array('?name' => $uname));
    if (is_array($getname) && count($getname) > 0) {
      $detectedSource  = 'local';
      $detectedProfile = isset($getname[0]['profile']) ? (string)$getname[0]['profile'] : '';
      $comment = isset($getname[0]['comment']) ? trim((string)$getname[0]['comment']) : '';
      if (ros_date_to_iso($comment) !== '') {
        // Strip trailing Mikhmon expire flag (" X" or " N") for clean display
        $exp = trim(preg_replace('/\s+[XN]$/', '', $comment));
      } else {
        $getsch = $API->comm('/sys/sch/print', array('?name' => $uname));
        if (is_array($getsch) && count($getsch) > 0 && !empty($getsch[0]['next-run'])) {
          $exp = trim((string)$getsch[0]['next-run']);
        }
      }
    }
    $API->disconnect();
  }
}

// 2. Fallback / Auto-Detect FreeRADIUS User
if ($uname !== '' && $exp === '' && $source !== 'local') {
  $conn = radius_connect();
  if ($conn['ok']) {
    try {
      $pdo = $conn['pdo'];
      radius_ensure_meta_table($pdo);

      // Verify user exists in FreeRADIUS radcheck
      $stUser = $pdo->prepare("SELECT username FROM radcheck WHERE username = ? AND attribute = 'Cleartext-Password' LIMIT 1");
      $stUser->execute(array($uname));
      if ($stUser->fetch()) {
        $detectedSource = 'radius';

        // Get group / profile
        $stGrp = $pdo->prepare('SELECT groupname FROM radusergroup WHERE username = ? ORDER BY priority ASC LIMIT 1');
        $stGrp->execute(array($uname));
        $gRow = $stGrp->fetch();
        $detectedProfile = $gRow ? (string)$gRow['groupname'] : '';

        // Check Expiration attribute in radcheck first
        $stExp = $pdo->prepare("SELECT value FROM radcheck WHERE username = ? AND attribute = 'Expiration' LIMIT 1");
        $stExp->execute(array($uname));
        $expRow = $stExp->fetch();
        if ($expRow && trim((string)$expRow['value']) !== '') {
          $exp = trim((string)$expRow['value']);
        } elseif ($detectedProfile !== '') {
          // Live compute expiration from first login (radacct) + profile validity (even before 1-min cron runs)
          $stProf = $pdo->prepare('SELECT validity, expire_mode FROM mikhmon_profiles WHERE groupname = ? LIMIT 1');
          $stProf->execute(array($detectedProfile));
          $pRow = $stProf->fetch();
          $validStr = $pRow ? trim((string)$pRow['validity']) : '';
          $validSec = radius_validity_to_seconds($validStr);

          if ($validSec > 0) {
            // Respect voucher created_at so old reused-username history is ignored
            $stMeta = $pdo->prepare('SELECT created_at FROM mikhmon_rad_vouchers WHERE username = ? LIMIT 1');
            $stMeta->execute(array($uname));
            $mRow = $stMeta->fetch();

            if ($mRow && !empty($mRow['created_at'])) {
              $stAcct = $pdo->prepare("SELECT MIN(acctstarttime) AS first_login FROM radacct WHERE username = ? AND acctstarttime IS NOT NULL AND acctstarttime >= TIMESTAMPADD(SECOND, -5, ?)");
              $stAcct->execute(array($uname, $mRow['created_at']));
            } else {
              $stAcct = $pdo->prepare("SELECT MIN(acctstarttime) AS first_login FROM radacct WHERE username = ? AND acctstarttime IS NOT NULL");
              $stAcct->execute(array($uname));
            }
            $aRow = $stAcct->fetch();
            if ($aRow && !empty($aRow['first_login'])) {
              $stCalc = $pdo->prepare("SELECT DATE_FORMAT(TIMESTAMPADD(SECOND, ?, ?), '%d %b %Y %H:%i:%s')");
              $stCalc->execute(array($validSec, $aRow['first_login']));
              $exp = (string)$stCalc->fetchColumn();
            } else {
              $exp = $validStr;
            }
          }
        }
      }
    } catch (Exception $e) {
    }
  }
}

if ($format === 'json') {
  header('Access-Control-Allow-Origin: *');
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(array(
    'ok'       => ($exp !== ''),
    'username' => $uname,
    'source'   => $detectedSource,
    'profile'  => $detectedProfile,
    'expired'  => $exp,
  ));
  exit;
}
?>
<!DOCTYPE html>
<html>
	<head>
		<title>Voucher-<?= htmlspecialchars($hotspotname . "-" . $uname); ?></title>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<meta http-equiv="pragma" content="no-cache" />
		<style>
		html, body {
			font-family: 'Helvetica', Arial, sans-serif;
			font-size: 12.5px;
			font-weight: 600;
			line-height: 22px;
			margin: 0;
			padding: 0;
			background: #ffffff;
			color: #0f172a;
			text-align: right;
			white-space: nowrap;
			overflow: hidden;
		}
		#exp {
			padding: 0 2px;
		}
		</style>
	</head>
	<body>
		<div id="exp"><?= htmlspecialchars($exp !== '' ? $exp : '-'); ?></div>
	</body>
</html>

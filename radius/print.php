<?php
/*
 * MIKHMON V3 — FreeRADIUS Voucher Print (uses native voucher/template*.php)
 */
session_start();
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

if (!empty($_SESSION['timezone'])) {
  date_default_timezone_set($_SESSION['timezone']);
}

$session = isset($_GET['session']) ? $_GET['session'] : '';

include('../include/config.php');
include('../include/readcfg.php');
include('../lib/formatbytesbites.php');
include_once('../lib/radius_db.php');

$qr      = isset($_GET['qr']) ? $_GET['qr'] : 'no';
$small   = isset($_GET['small']) ? $_GET['small'] : 'no';
$thermal = isset($_GET['thermal']) ? $_GET['thermal'] : 'no';
$userp   = isset($_GET['user']) ? trim($_GET['user']) : '';
$comm    = isset($_GET['comment']) ? trim($_GET['comment']) : '';
$prof    = isset($_GET['profile']) ? trim($_GET['profile']) : '';

$conn = radius_connect();
$rows = array();
$titleSuffix = 'RADIUS';
$printErr = '';

if ($conn['ok']) {
  try {
    $pdo = $conn['pdo'];
    radius_ensure_meta_table($pdo);

    // Load profile & voucher metadata independently (avoids cross-table collation errors)
    $profMap = array();
    foreach ($pdo->query('SELECT * FROM mikhmon_profiles')->fetchAll() as $pr) {
      $profMap[$pr['groupname']] = $pr;
    }

    $metaMap = array();
    $commentUsers = array();
    if ($comm !== '') {
      $stM = $pdo->prepare('SELECT username, comment, mode FROM mikhmon_rad_vouchers WHERE comment = ? ORDER BY id ASC');
      $stM->execute(array($comm));
      foreach ($stM->fetchAll() as $mr) {
        $metaMap[$mr['username']] = $mr;
        $commentUsers[] = $mr['username'];
      }
    } else {
      foreach ($pdo->query('SELECT username, comment, mode FROM mikhmon_rad_vouchers')->fetchAll() as $mr) {
        $metaMap[$mr['username']] = $mr;
      }
    }

    $radRows = array();
    if ($userp !== '') {
      $st = $pdo->prepare("
        SELECT rc.id, rc.username, rc.value AS password, COALESCE(rug.groupname, '') AS profile
        FROM radcheck rc
        LEFT JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password' AND rc.username = ?
        LIMIT 1
      ");
      $st->execute(array($userp));
      $radRows = $st->fetchAll();
      $titleSuffix = $userp;
    } elseif ($comm !== '') {
      $titleSuffix = $comm;
      if (count($commentUsers) > 0) {
        $placeholders = implode(',', array_fill(0, count($commentUsers), '?'));
        $st = $pdo->prepare("
          SELECT rc.id, rc.username, rc.value AS password, COALESCE(rug.groupname, '') AS profile
          FROM radcheck rc
          LEFT JOIN radusergroup rug ON rug.username = rc.username
          WHERE rc.attribute = 'Cleartext-Password' AND rc.username IN ({$placeholders})
          ORDER BY rc.id ASC
        ");
        $st->execute($commentUsers);
        $radRows = $st->fetchAll();
      }
    } elseif ($prof !== '') {
      $st = $pdo->prepare("
        SELECT rc.id, rc.username, rc.value AS password, COALESCE(rug.groupname, '') AS profile
        FROM radcheck rc
        LEFT JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password' AND rug.groupname = ?
        ORDER BY rc.id ASC LIMIT 500
      ");
      $st->execute(array($prof));
      $radRows = $st->fetchAll();
      $titleSuffix = $prof;
    } else {
      $radRows = $pdo->query("
        SELECT rc.id, rc.username, rc.value AS password, COALESCE(rug.groupname, '') AS profile
        FROM radcheck rc
        LEFT JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password'
        ORDER BY rc.id DESC LIMIT 500
      ")->fetchAll();
      $titleSuffix = 'ALL';
    }

    foreach ($radRows as $rr) {
      $pInfo = isset($profMap[$rr['profile']]) ? $profMap[$rr['profile']] : array();
      $mInfo = isset($metaMap[$rr['username']]) ? $metaMap[$rr['username']] : array();
      $rows[] = array(
        'id'            => $rr['id'],
        'username'      => $rr['username'],
        'password'      => $rr['password'],
        'profile'       => $rr['profile'],
        'comment'       => isset($mInfo['comment']) ? $mInfo['comment'] : '',
        'mode'          => isset($mInfo['mode']) ? $mInfo['mode'] : '',
        'validity'      => isset($pInfo['validity']) ? $pInfo['validity'] : '',
        'rate_limit'    => isset($pInfo['rate_limit']) ? $pInfo['rate_limit'] : '',
        'shared_users'  => isset($pInfo['shared_users']) ? $pInfo['shared_users'] : 1,
        'price'         => isset($pInfo['price']) ? $pInfo['price'] : 0,
        'selling_price' => isset($pInfo['selling_price']) ? $pInfo['selling_price'] : 0,
      );
    }
  } catch (Exception $e) {
    $printErr = $e->getMessage();
  }
} else {
  $printErr = $conn['error'];
}

$logo = "../img/logo-" . $session . ".png";
if (file_exists($logo)) {
  $logo = "../img/logo-" . $session . ".png?t=" . str_replace(" ", "_", date("Y-m-d H:i:s"));
} else {
  $logo = "../img/logo.png?t=" . str_replace(" ", "_", date("Y-m-d H:i:s"));
}

$TotalReg = count($rows);
$isIndoCurrency = isset($cekindo['indo']) && is_array($cekindo['indo']) && in_array($currency, $cekindo['indo']);

function radius_clean_num_str($num)
{
  $f = (float)$num;
  if ($f == (int)$f) {
    return (string)(int)$f;
  }
  return rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Voucher-RADIUS-<?= htmlspecialchars($hotspotname . "-" . $titleSuffix); ?></title>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
  <meta http-equiv="pragma" content="no-cache" />
  <link rel="icon" href="../img/favicon.png" />
  <script src="../js/qrious.min.js"></script>
  <style>
body {
  color: #000000;
  background-color: #FFFFFF;
  font-size: 14px;
  font-family: 'Helvetica', arial, sans-serif;
  margin: 0px;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
table.voucher {
  display: inline-block;
  border: 2px solid black;
  margin: 2px;
}
@page {
  size: auto;
  margin-left: 7mm;
  margin-right: 3mm;
  margin-top: 9mm;
  margin-bottom: 3mm;
}
@media print {
  table { page-break-after: auto; }
  tr    { page-break-inside: avoid; page-break-after: auto; }
  td    { page-break-inside: avoid; page-break-after: auto; }
  thead { display: table-header-group; }
  tfoot { display: table-footer-group; }
}
#num {
  float: right;
  display: inline-block;
}
.qrc {
  width: 30px;
  height: 30px;
  margin-top: 1px;
}
  </style>
</head>
<body<?= $TotalReg > 0 ? ' onload="window.print()"' : ''; ?>>
<?php if ($TotalReg === 0) { ?>
  <div style="padding:24px;font-family:sans-serif;text-align:center;">
    <h3>Tidak ada voucher RADIUS yang ditemukan untuk dicetak.</h3>
    <?php if ($printErr !== '') { ?>
      <p style="color:#dc2626;font-size:13px;"><?= htmlspecialchars($printErr); ?></p>
    <?php } else { ?>
      <p style="color:#666;font-size:13px;">Pastikan database RADIUS terhubung dan pilihan Comment / Profile / User memiliki voucher.</p>
    <?php } ?>
  </div>
<?php } else {
  for ($i = 0; $i < $TotalReg; $i++) {
    $row = $rows[$i];

    $uid = 'qr_' . $i;
    $idqr = 'qr_id_' . $i;
    $username = $row['username'];
    $password = $row['password'];
    $profile  = $row['profile'];
    $comment  = $row['comment'];
    $getsharedu = $row['shared_users'];

    // Determine voucher mode (vc = username==password, up = username & password)
    if ($row['mode'] === 'vc' || $row['mode'] === 'up') {
      $usermode = $row['mode'];
    } else {
      $usermode = ($username === $password) ? 'vc' : 'up';
    }
    $v_opsi = $usermode;

    // Reset raw validity/timelimit each iteration (templates may format/mutate them)
    $validity  = $row['validity'];
    $timelimit = $row['validity'];
    $datalimit = '';

    // Price formatting matching native voucher/print.php
    $getprice  = radius_clean_num_str($row['price']);
    $getsprice = radius_clean_num_str($row['selling_price']);
    if ($getsprice == "0" && $getprice != "0") {
      $getsprice = $getprice;
      $price = $isIndoCurrency
        ? ($currency . " " . number_format((float)$getprice, 0, ",", "."))
        : ($currency . " " . number_format((float)$getprice, 2));
    } elseif ($getsprice != "0") {
      $price = $isIndoCurrency
        ? ($currency . " " . number_format((float)$getsprice, 0, ",", "."))
        : ($currency . " " . number_format((float)$getsprice, 2));
    } else {
      $price = "";
    }

    $urilogin = "http://" . $dnsname . "/login?username=" . rawurlencode($username) . "&password=" . rawurlencode($password);
    $qrcode = "
      <canvas class='qrcode' id='" . $uid . "'></canvas>
      <script>
        (function() {
          new QRious({
            element: document.getElementById('" . $uid . "'),
            value: " . json_encode($urilogin) . ",
            size: '256'
          });
        })();
      </script>
    ";

    $num = $i + 1;

    if ($userp !== '' || $thermal === 'yes') {
      include('../voucher/template-thermal.php');
    } elseif ($small === 'yes') {
      include('../voucher/template-small.php');
    } else {
      include('../voucher/template.php');
    }
  }
} ?>
</body>
</html>

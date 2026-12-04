<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

// hide all error
error_reporting(0);

$session = isset($_GET['session']) ? $_GET['session'] : '';
require('../lib/routeros_api.class.php');
include('../lib/formatbytesbites.php');
include_once('../lib/ros_helper.php');
include_once('../lib/radius_db.php');
include('../include/config.php');

// theme  
include('../include/theme.php');

$iphost = explode('!', $data[$session][1])[1];
$userhost = explode('@|@', $data[$session][2])[1];
$passwdhost = explode('#|#', $data[$session][3])[1];
$hotspotname = explode('%', $data[$session][4])[1];
$dnsname = explode('^', $data[$session][5])[1];
$currency = explode('&', $data[$session][6])[1];

$cekindo['indo'] = array('RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.', );

$API = new RouterosAPI();
$API->debug = false;
if ($currency == in_array($currency, $cekindo['indo'])) {
	$title = array("Status Voucher", "User/Kode Voucher", "Paket", "Lama Terhubung", "Pemakaian Data", "Sisa Data", "Masa Aktif", "Dari", "Sampai", "tidak terdaftar.", "sudah kadaluarsa.", "Tanggal", "Cek Status", " Hari", " Jam", "Aktif", "Expired");
} else {
	$title = array("Voucher Status", "User/Voucher Code", "Profile", "Uptime", "Data Usage", "Data Remaining", "Validity", "Start", "End", "not registered.", "expired.", "Date", "Check Status", " Day", " Hour", "Active", "Expired");
}
if ($currency == in_array($currency, $cekindo['indo'])) {
	$s = "";
} else {
	$s = "s";
}
$htmlThemeClass = (!isset($theme) || $theme !== 'light') ? 'dark' : '';
?>
<!DOCTYPE html>
<html lang="en" class="<?= $htmlThemeClass; ?>">
<head>
<title><?= $title[0] . " " . $hotspotname; ?></title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta http-equiv="pragma" content="no-cache" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<!-- Font Awesome -->
<link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
<!-- Tailwind UI -->
<link rel="stylesheet" href="../css/tailwind.min.css?v=20261204b">
<link rel="icon" href="../img/favicon.png" />
<script>
function goBack() {
    window.history.back();
}
</script>

</head>
<body class="py-8 px-4">
<div class="max-w-md mx-auto space-y-4">
<div class="card">
  <div class="card-body text-center">
    <h3 class="text-lg font-bold text-slate-900 dark:text-white"><?= $title[0]; ?><br><span class="text-indigo-600 dark:text-indigo-400 text-sm font-semibold"><?= $hotspotname; ?></span></h3>
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-4" id="date1"><?= $title[11] . " : " . date("d-m-Y"); ?></p>
    <form autocomplete="off" class="form" method="post" action="">
      <div class="flex gap-2">
        <input type="text" class="form-control flex-1" name="nama" placeholder="<?= $title[1]; ?>" autofocus required="1" />
        <button type="submit" class="btn bg-primary whitespace-nowrap"><i class="fa fa-search"></i> <?= $title[12]; ?></button>
      </div>
    </form>
  </div>
</div>
<?php
if (isset($_POST['nama'])) {
	$name = trim($_POST['nama']);
	$user = '';
	$profile = '';
	$exp = '';
	$uptime = '0s';
	$bytetot = '0 B';
	$dataleft = 'Unlimited';
	$getvalid = '-';
	$isExpired = false;
	$foundSource = '';

	// 1. Check Local MikroTik Hotspot User
	if (!empty($iphost) && $API->connect($iphost, $userhost, decrypt($passwdhost))) {
		$getuser = $API->comm("/ip/hotspot/user/print", array("?name" => "$name"));
		if (is_array($getuser) && count($getuser) > 0 && !empty($getuser[0]['name'])) {
			$foundSource = 'local';
			$user = $getuser[0]['name'];
			$profile = $getuser[0]['profile'];
			$exp = $getuser[0]['comment'];
			$uptime = formatDTM($getuser[0]['uptime']);
			$getbytein = $getuser[0]['bytes-in'];
			$getbyteo = $getuser[0]['bytes-out'];
			$getbytetot = ($getbytein + $getbyteo);
			$bytetot = formatBytes($getbytetot, 2);
			$limitup = $getuser[0]['limit-uptime'];
			$limitbyte = $getuser[0]['limit-bytes-total'];
			if ($limitbyte == "") {
				$dataleft = "Unlimited";
			} elseif ($limitbyte < $getbytetot) {
				$dataleft = "0 Byte";
			} else {
				$dataleft = formatBytes($limitbyte - $getbytetot, 2);
			}

			$getprofile = $API->comm("/ip/hotspot/user/profile/print", array("?name" => "$profile", ));
			$ponlogin = $getprofile[0]['on-login'];
			$getvalid = explode(",", $ponlogin)[3];
			$unit = substr($getvalid, -1);
			if ($unit == "d") {
				$getvalid = substr($getvalid, 0, strlen($getvalid) - 1) . " " . $title[13];
			} elseif ($unit == "h") {
				$getvalid = substr($getvalid, 0, strlen($getvalid) - 1) . " " . $title[14];
			}

			$isExpired = ($limitup == "1s" || ($limitup != "" && $uptime == $limitup) || ($limitbyte != "" && $getbyteo == $limitbyte));
		}
		$API->disconnect();
	}

	// 2. Fallback: Check FreeRADIUS Database
	if ($foundSource === '') {
		$conn = radius_connect();
		if ($conn['ok']) {
			try {
				$pdo = $conn['pdo'];
				radius_ensure_meta_table($pdo);

				$stU = $pdo->prepare("SELECT username FROM radcheck WHERE username = ? AND attribute = 'Cleartext-Password' LIMIT 1");
				$stU->execute(array($name));
				if ($stU->fetch()) {
					$foundSource = 'radius';
					$user = $name;

					$stG = $pdo->prepare('SELECT groupname FROM radusergroup WHERE username = ? ORDER BY priority ASC LIMIT 1');
					$stG->execute(array($name));
					$gRow = $stG->fetch();
					$profile = $gRow ? (string)$gRow['groupname'] : '-';

					$validStr = '';
					$validSec = 0;
					if ($profile !== '' && $profile !== '-') {
						$stP = $pdo->prepare('SELECT validity FROM mikhmon_profiles WHERE groupname = ? LIMIT 1');
						$stP->execute(array($profile));
						$pRow = $stP->fetch();
						$validStr = $pRow ? trim((string)$pRow['validity']) : '';
						$validSec = radius_validity_to_seconds($validStr);
					}
					$getvalid = $validStr !== '' ? $validStr : 'Unlimited';
					$unit = substr($validStr, -1);
					if ($unit == "d") {
						$getvalid = substr($validStr, 0, strlen($validStr) - 1) . " " . $title[13];
					} elseif ($unit == "h") {
						$getvalid = substr($validStr, 0, strlen($validStr) - 1) . " " . $title[14];
					}

					// Accounting totals since voucher created_at
					$stM = $pdo->prepare('SELECT created_at FROM mikhmon_rad_vouchers WHERE username = ? LIMIT 1');
					$stM->execute(array($name));
					$mRow = $stM->fetch();
					if ($mRow && !empty($mRow['created_at'])) {
						$stA = $pdo->prepare("
							SELECT MIN(acctstarttime) AS first_login,
							       COALESCE(SUM(COALESCE(acctsessiontime, 0)), 0) AS total_sec,
							       COALESCE(SUM(COALESCE(acctinputoctets, 0) + COALESCE(acctoutputoctets, 0)), 0) AS total_bytes
							FROM radacct
							WHERE username = ? AND acctstarttime IS NOT NULL AND acctstarttime >= TIMESTAMPADD(SECOND, -5, ?)
						");
						$stA->execute(array($name, $mRow['created_at']));
					} else {
						$stA = $pdo->prepare("
							SELECT MIN(acctstarttime) AS first_login,
							       COALESCE(SUM(COALESCE(acctsessiontime, 0)), 0) AS total_sec,
							       COALESCE(SUM(COALESCE(acctinputoctets, 0) + COALESCE(acctoutputoctets, 0)), 0) AS total_bytes
							FROM radacct
							WHERE username = ? AND acctstarttime IS NOT NULL
						");
						$stA->execute(array($name));
					}
					$aRow = $stA->fetch();
					$uptime = radius_format_duration($aRow ? (int)$aRow['total_sec'] : 0);
					$bytetot = radius_format_bytes($aRow ? (float)$aRow['total_bytes'] : 0);

					$stE = $pdo->prepare("SELECT value FROM radcheck WHERE username = ? AND attribute = 'Expiration' LIMIT 1");
					$stE->execute(array($name));
					$eRow = $stE->fetch();
					if ($eRow && trim((string)$eRow['value']) !== '') {
						$exp = trim((string)$eRow['value']);
					} elseif ($aRow && !empty($aRow['first_login']) && $validSec > 0) {
						$stCalc = $pdo->prepare("SELECT DATE_FORMAT(TIMESTAMPADD(SECOND, ?, ?), '%d %b %Y %H:%i:%s')");
						$stCalc->execute(array($validSec, $aRow['first_login']));
						$exp = (string)$stCalc->fetchColumn();
					} else {
						$exp = '-';
					}
				}
			} catch (Exception $e) {
			}
		}
	}

	$hasExpDate = ($foundSource === 'radius') ? true : (ros_date_to_iso($exp) !== '');
	if ($user == "" || !$hasExpDate) {
		echo "<h3 class='text-center text-sm font-semibold mt-4'>User <i class='text-indigo-500'>" . htmlspecialchars($name) . "</i> $title[9]</h3>";
	} elseif ($isExpired) {
		echo "<h3 class='text-center text-sm font-semibold mt-4'>User <i class='text-indigo-500'>" . htmlspecialchars($name) . "</i> $title[10]</h3>";
	}
	if ($user == "" || !$hasExpDate) {
	} else {
		?>
<section>
<div class="card">
<div class="card-header">
    <h3>
      <i class="fa fa-user mr-1"></i>
        User Details <?= $foundSource === 'radius' ? '<span class="text-xs font-normal text-indigo-500">(RADIUS)</span>' : ''; ?>
    </h3>
  </div>
  <div class="card-body">
  <?php
	echo "<div style='overflow-x:auto;'>";
	echo "<table class='table table-bordered table-hover text-nowrap'>";
	echo "	<tr>";
	echo "		<td >$title[1]</td>";
	echo "		<td > " . htmlspecialchars($user) . "</td>";
	echo "	</tr>";
	echo "	<tr>";
	echo "		<td >$title[2]</td>";
	echo "		<td > " . htmlspecialchars($profile) . "</td>";
	echo "	</tr>";
	echo "	<tr>";
	echo "		<td >$title[3]</td>";
	echo "		<td > " . htmlspecialchars($uptime) . "</td>";
	echo "	</tr>";
	echo "	<tr>";
	echo "		<td >$title[4]</td>";
	echo "		<td > " . htmlspecialchars($bytetot) . "</td>";
	echo "	</tr>";
	if ($isExpired) {
		echo "	<tr>";
		echo "		<td >Status</td>";
		echo "		<td >$title[16]</td>";
		echo "	</tr>";
		echo "</table>";
		echo "</div>";
	} else {
		echo "	<tr>";
		echo "		<td >$title[5]</td>";
		echo "		<td > " . htmlspecialchars($dataleft) . "</td>";
		echo "	</tr>";
		echo "	<tr>";
		echo "		<td >$title[6]</td>";
		echo "		<td >" . htmlspecialchars($getvalid) . "</td>";
		echo "	</tr>";
				echo "	<tr>";
		echo "		<td >$title[8]</td>";
		echo "		<td >" . htmlspecialchars($exp) . "</td>";
		echo "	</tr>";
		echo "	<tr>";
		echo "		<td >Status</td>";
		echo "		<td >$title[15]</td>";
		echo "	</tr>";
		echo "</table>";
		echo "</div>";
	}
}
}

?>
</div>
</div>
</section>
</div>
</div>
</body>
</html>

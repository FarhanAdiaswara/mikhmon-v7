<?php
/*
 * MIKHMON V3 — FreeRADIUS Voucher Print (uses native voucher/template*.php)
 */
session_start();
error_reporting(0);
ob_start("ob_gzhandler");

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

if ($conn['ok']) {
  $pdo = $conn['pdo'];
  radius_ensure_meta_table($pdo);

  $baseSql = "
    SELECT
      rc.id,
      rc.username,
      rc.value AS password,
      COALESCE(rug.groupname, '') AS profile,
      COALESCE(mv.comment, '') AS comment,
      COALESCE(mv.mode, '') AS mode,
      COALESCE(mp.validity, '') AS validity,
      COALESCE(mp.rate_limit, '') AS rate_limit,
      COALESCE(mp.shared_users, 1) AS shared_users,
      COALESCE(mp.price, 0) AS price,
      COALESCE(mp.selling_price, 0) AS selling_price
    FROM radcheck rc
    LEFT JOIN radusergroup rug ON rug.username = rc.username
    LEFT JOIN mikhmon_profiles mp ON mp.groupname = rug.groupname
    LEFT JOIN mikhmon_rad_vouchers mv ON mv.username = rc.username
    WHERE rc.attribute = 'Cleartext-Password'
  ";

  if ($userp !== '') {
    $st = $pdo->prepare($baseSql . " AND rc.username = ? LIMIT 1");
    $st->execute(array($userp));
    $rows = $st->fetchAll();
    $titleSuffix = $userp;
  } elseif ($comm !== '') {
    $st = $pdo->prepare($baseSql . " AND mv.comment = ? ORDER BY rc.id ASC");
    $st->execute(array($comm));
    $rows = $st->fetchAll();
    $titleSuffix = $comm;
  } elseif ($prof !== '') {
    $st = $pdo->prepare($baseSql . " AND rug.groupname = ? ORDER BY rc.id ASC LIMIT 500");
    $st->execute(array($prof));
    $rows = $st->fetchAll();
    $titleSuffix = $prof;
  } else {
    $rows = $pdo->query($baseSql . " ORDER BY rc.id DESC LIMIT 500")->fetchAll();
    $titleSuffix = 'ALL';
  }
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
    <p style="color:#666;font-size:13px;">Pastikan database RADIUS terhubung dan pilihan Comment / Profile / User memiliki voucher.</p>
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

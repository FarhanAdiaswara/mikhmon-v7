<?php
/*
 * MIKHMON V3 — FreeRADIUS Users & Batch Voucher Generator
 */
session_start();
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

include_once('./lib/radius_db.php');

$conn = radius_connect();
$msg = '';
$msgType = '';
$lastBatchComment = '';
$lastSingleUser = '';

function radius_rand_str($len, $charset)
{
  $pools = array(
    'lower'  => 'abcdefghijkmnopqrstuvwxyz',
    'upper'  => 'ABCDEFGHJKLMNPQRSTUVWXYZ',
    'num'    => '23456789',
    'mix'    => 'abcdefghijkmnopqrstuvwxyz23456789',
    'mixup'  => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
  );
  $chars = isset($pools[$charset]) ? $pools[$charset] : $pools['mix'];
  $max = strlen($chars) - 1;
  $out = '';
  for ($i = 0; $i < $len; $i++) {
    $out .= $chars[mt_rand(0, $max)];
  }
  return $out;
}

if ($conn['ok']) {
  $pdo = $conn['pdo'];
  radius_ensure_meta_table($pdo);

  // Add Single User
  if (isset($_POST['add_user'])) {
    $uname = trim($_POST['username']);
    $upass = trim($_POST['password']);
    $uprof = trim($_POST['profile']);
    $ucomm = trim(isset($_POST['comment']) ? $_POST['comment'] : '');
    $umode = ($uname === $upass) ? 'vc' : 'up';

    if ($uname !== '' && $upass !== '') {
      try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM radcheck WHERE username = ? AND attribute IN ('Cleartext-Password', 'Expiration')")->execute(array($uname));
        $pdo->prepare("INSERT INTO radcheck (username, attribute, op, value) VALUES (?, 'Cleartext-Password', ':=', ?)")->execute(array($uname, $upass));
        $pdo->prepare('DELETE FROM radusergroup WHERE username = ?')->execute(array($uname));
        if ($uprof !== '') {
          $pdo->prepare('INSERT INTO radusergroup (username, groupname, priority) VALUES (?, ?, 1)')->execute(array($uname, $uprof));
        }
        $pdo->prepare('INSERT INTO mikhmon_rad_vouchers (username, comment, mode, created_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE comment = VALUES(comment), mode = VALUES(mode), created_at = NOW()')
            ->execute(array($uname, $ucomm, $umode));
        $pdo->commit();
        $lastSingleUser = $uname;
        $msg = rad_t('User RADIUS <b>' . htmlspecialchars($uname) . '</b> berhasil ditambahkan.', 'RADIUS user <b>' . htmlspecialchars($uname) . '</b> added successfully.');
        $msgType = 'success';
      } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $msg = rad_t('Gagal menambah user: ', 'Failed to add user: ') . htmlspecialchars($e->getMessage());
        $msgType = 'error';
      }
    }
  }

  // Generate Batch Vouchers
  if (isset($_POST['gen_users'])) {
    $qty     = max(1, min(500, (int)$_POST['qty']));
    $mode    = ($_POST['mode'] === 'up') ? 'up' : 'vc';
    $len     = max(4, min(12, (int)$_POST['length']));
    $prefix  = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['prefix']));
    $charset = trim($_POST['charset']);
    $uprof   = trim($_POST['profile']);
    $customC = preg_replace('/[^a-zA-Z0-9._-]/', '', trim(isset($_POST['comment']) ? $_POST['comment'] : ''));
    $batchComment = $mode . '-' . mt_rand(100, 999) . '-' . date('m.d.y') . ($customC !== '' ? '-' . $customC : '');

    try {
      $pdo->beginTransaction();
      $insCheck = $pdo->prepare("INSERT INTO radcheck (username, attribute, op, value) VALUES (?, 'Cleartext-Password', ':=', ?)");
      $insGroup = $pdo->prepare('INSERT INTO radusergroup (username, groupname, priority) VALUES (?, ?, 1)');
      $insMeta  = $pdo->prepare('INSERT INTO mikhmon_rad_vouchers (username, comment, mode, created_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE comment = VALUES(comment), mode = VALUES(mode), created_at = NOW()');
      $chkExist = $pdo->prepare('SELECT COUNT(*) FROM radcheck WHERE username = ?');

      $created = 0;
      $attempts = 0;
      while ($created < $qty && $attempts < $qty * 5) {
        $attempts++;
        $u = $prefix . radius_rand_str($len, $charset);
        $chkExist->execute(array($u));
        if ((int)$chkExist->fetchColumn() > 0) continue;
        $p = ($mode === 'vc') ? $u : radius_rand_str($len, $charset);
        $insCheck->execute(array($u, $p));
        if ($uprof !== '') {
          $insGroup->execute(array($u, $uprof));
        }
        $insMeta->execute(array($u, $batchComment, $mode));
        $created++;
      }
      $pdo->commit();
      if ($created > 0) {
        $lastBatchComment = $batchComment;
      }
      $msg = rad_t(
        'Berhasil generate <b>' . $created . '</b> voucher RADIUS' . ($uprof !== '' ? ' (Profil: ' . htmlspecialchars($uprof) . ')' : '') . ' &middot; Batch: <code>' . htmlspecialchars($batchComment) . '</code>.',
        'Successfully generated <b>' . $created . '</b> RADIUS vouchers' . ($uprof !== '' ? ' (Profile: ' . htmlspecialchars($uprof) . ')' : '') . ' &middot; Batch: <code>' . htmlspecialchars($batchComment) . '</code>.'
      );
      $msgType = 'success';
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = rad_t('Gagal generate voucher: ', 'Failed to generate vouchers: ') . htmlspecialchars($e->getMessage());
      $msgType = 'error';
    }
  }

  // Delete single user
  if (isset($_GET['del_user']) && trim($_GET['del_user']) !== '') {
    $delU = trim($_GET['del_user']);
    try {
      $pdo->beginTransaction();
      $pdo->prepare('DELETE FROM radcheck WHERE username = ?')->execute(array($delU));
      $pdo->prepare('DELETE FROM radreply WHERE username = ?')->execute(array($delU));
      $pdo->prepare('DELETE FROM radusergroup WHERE username = ?')->execute(array($delU));
      $pdo->prepare('DELETE FROM mikhmon_rad_vouchers WHERE username = ?')->execute(array($delU));
      $pdo->commit();
      echo "<script>window.location='./?radius=users&session=" . $session . "'</script>";
      exit;
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = rad_t('Gagal menghapus user: ', 'Failed to delete user: ') . htmlspecialchars($e->getMessage());
      $msgType = 'error';
    }
  }

  // Delete batch users by comment
  if (isset($_GET['del_comment']) && trim($_GET['del_comment']) !== '') {
    $delC = trim($_GET['del_comment']);
    try {
      $pdo->beginTransaction();
      $stList = $pdo->prepare('SELECT username FROM mikhmon_rad_vouchers WHERE comment = ?');
      $stList->execute(array($delC));
      $uList = $stList->fetchAll();
      $delRC = $pdo->prepare('DELETE FROM radcheck WHERE username = ?');
      $delRR = $pdo->prepare('DELETE FROM radreply WHERE username = ?');
      $delRG = $pdo->prepare('DELETE FROM radusergroup WHERE username = ?');
      foreach ($uList as $rowU) {
        $delRC->execute(array($rowU['username']));
        $delRR->execute(array($rowU['username']));
        $delRG->execute(array($rowU['username']));
      }
      $pdo->prepare('DELETE FROM mikhmon_rad_vouchers WHERE comment = ?')->execute(array($delC));
      $pdo->commit();
      echo "<script>window.location='./?radius=users&session=" . $session . "'</script>";
      exit;
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = rad_t('Gagal menghapus batch comment: ', 'Failed to delete comment batch: ') . htmlspecialchars($e->getMessage());
      $msgType = 'error';
    }
  }

  // Auto-process expired users & set wall-clock Expiration on logged-in users
  $expResult = radius_process_expired_users($pdo, true);
  if (isset($_GET['run_expire']) && $_GET['run_expire'] === '1' && $msg === '') {
    if ($expResult['removed'] > 0) {
      $msg = rad_t(
        'Pembersihan selesai: <b>' . $expResult['removed'] . '</b> user expired otomatis dihapus.',
        'Cleanup completed: <b>' . $expResult['removed'] . '</b> expired users removed.'
      );
    } else {
      $msg = rad_t(
        'Tidak ada user expired saat ini.' . ($expResult['marked'] > 0 ? ' (' . $expResult['marked'] . ' user aktif ditandai waktu expired-nya.)' : ''),
        'No expired users right now.' . ($expResult['marked'] > 0 ? ' (' . $expResult['marked'] . ' active users marked with expiration time.)' : '')
      );
    }
    $msgType = 'success';
  }

  $svcInfo = radius_check_service();
  $profiles = array();
  $commentBatches = array();
  $users = array();
  $filterProf = isset($_GET['profile']) ? trim($_GET['profile']) : '';
  $filterComm = isset($_GET['comment']) ? trim($_GET['comment']) : '';

  try {
    $profiles = $pdo->query('SELECT groupname, validity, expire_mode FROM mikhmon_profiles ORDER BY groupname ASC')->fetchAll();

    // Load voucher metadata independently (avoids any cross-table collation conflicts)
    $metaRows = $pdo->query('SELECT id, username, comment, mode, created_at FROM mikhmon_rad_vouchers ORDER BY id DESC')->fetchAll();
    $metaByUser = array();
    foreach ($metaRows as $mr) {
      $metaByUser[$mr['username']] = $mr;
    }

    // Load Expiration & first-login info for Status / Expire column (respecting voucher created_at)
    $expAttrByUser = array();
    foreach ($pdo->query("SELECT username, value FROM radcheck WHERE attribute = 'Expiration'")->fetchAll() as $er) {
      $expAttrByUser[$er['username']] = $er['value'];
    }
    $acctTimesByUser = array();
    foreach ($pdo->query("SELECT username, acctstarttime FROM radacct WHERE acctstarttime IS NOT NULL ORDER BY acctstarttime ASC")->fetchAll() as $ar) {
      $acctTimesByUser[$ar['username']][] = $ar['acctstarttime'];
    }
    $firstLoginByUser = array();
    foreach ($acctTimesByUser as $unameK => $times) {
      $createdTs = !empty($metaByUser[$unameK]['created_at']) ? strtotime($metaByUser[$unameK]['created_at']) - 5 : 0;
      foreach ($times as $tsStr) {
        if ($createdTs === 0 || strtotime($tsStr) >= $createdTs) {
          $firstLoginByUser[$unameK] = $tsStr;
          break;
        }
      }
    }

    // Load FreeRADIUS users + group (both tables come from FreeRADIUS schema)
    if ($filterProf !== '') {
      $stU = $pdo->prepare("
        SELECT rc.id, rc.username, rc.value AS password, rug.groupname
        FROM radcheck rc
        LEFT JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password' AND rug.groupname = ?
        ORDER BY rc.id DESC LIMIT 1000
      ");
      $stU->execute(array($filterProf));
      $allUsers = $stU->fetchAll();
    } else {
      $allUsers = $pdo->query("
        SELECT rc.id, rc.username, rc.value AS password, rug.groupname
        FROM radcheck rc
        LEFT JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password'
        ORDER BY rc.id DESC LIMIT 1000
      ")->fetchAll();
    }

    // Build comment batch dropdown list & attach comment/mode metadata
    $batchAgg = array();
    $allRadUsersForBatch = ($filterProf !== '') ? $pdo->query("
      SELECT rc.username, rug.groupname
      FROM radcheck rc
      LEFT JOIN radusergroup rug ON rug.username = rc.username
      WHERE rc.attribute = 'Cleartext-Password'
    ")->fetchAll() : $allUsers;

    foreach ($allRadUsersForBatch as $ru) {
      $unameKey = $ru['username'];
      if (isset($metaByUser[$unameKey]) && $metaByUser[$unameKey]['comment'] !== '') {
        $cKey = $metaByUser[$unameKey]['comment'];
        if (!isset($batchAgg[$cKey])) {
          $batchAgg[$cKey] = array(
            'comment'   => $cKey,
            'groupname' => isset($ru['groupname']) ? (string)$ru['groupname'] : '',
            'qty'       => 0,
            'max_id'    => (int)$metaByUser[$unameKey]['id'],
          );
        }
        $batchAgg[$cKey]['qty']++;
        if ((int)$metaByUser[$unameKey]['id'] > $batchAgg[$cKey]['max_id']) {
          $batchAgg[$cKey]['max_id'] = (int)$metaByUser[$unameKey]['id'];
        }
      }
    }
    usort($batchAgg, function ($a, $b) {
      return $b['max_id'] - $a['max_id'];
    });
    $commentBatches = array_slice($batchAgg, 0, 100);

    foreach ($allUsers as $uRow) {
      $uk = $uRow['username'];
      $uRow['comment']     = isset($metaByUser[$uk]) ? $metaByUser[$uk]['comment'] : '';
      $uRow['mode']        = isset($metaByUser[$uk]) ? $metaByUser[$uk]['mode'] : '';
      $uRow['expiration']  = isset($expAttrByUser[$uk]) ? $expAttrByUser[$uk] : '';
      $uRow['first_login'] = isset($firstLoginByUser[$uk]) ? $firstLoginByUser[$uk] : '';
      if ($filterComm !== '' && $uRow['comment'] !== $filterComm) {
        continue;
      }
      $users[] = $uRow;
      if (count($users) >= 500) break;
    }
  } catch (Exception $e) {
    $msg = rad_t('Gagal memuat data user RADIUS: ', 'Failed to load RADIUS users: ') . htmlspecialchars($e->getMessage());
    $msgType = 'error';
  }
} else {
  $svcInfo = radius_check_service();
  $profiles = array();
  $commentBatches = array();
  $users = array();
  $filterProf = '';
  $filterComm = '';
}
?>

<div class="space-y-4">
  <?php if (!$conn['ok']) { ?>
    <div class="card">
      <div class="card-body text-center py-10 space-y-3">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl">
          <i class="fa fa-database"></i>
        </div>
        <h3 class="text-base font-bold text-slate-800 dark:text-white"><?= rad_t('Database FreeRADIUS Belum Terhubung', 'FreeRADIUS Database Not Connected'); ?></h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto"><?= htmlspecialchars($conn['error']); ?></p>
        <a href="./?radius=setup&session=<?= $session; ?>" class="btn bg-primary px-4 py-2"><i class="fa fa-cog"></i> <?= rad_t('Buka RADIUS Setup', 'Open RADIUS Setup'); ?></a>
      </div>
    </div>
  <?php } else { ?>
    <?php if ($msg !== '') { ?>
      <div class="mkh-auto-alert px-4 py-3 rounded-xl text-xs font-medium border flex flex-wrap items-center justify-between gap-2 <?= $msgType === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'; ?>" data-dismiss="<?= ($lastBatchComment !== '' || $lastSingleUser !== '') ? '4500' : '3000'; ?>">
        <div><?= $msg; ?></div>
        <?php if ($lastBatchComment !== '') { ?>
          <div class="flex flex-wrap items-center gap-1.5">
            <a target="_blank" href="./radius/print.php?comment=<?= urlencode($lastBatchComment); ?>&qr=no&session=<?= $session; ?>" class="btn bg-primary"><i class="fa fa-print"></i> Print</a>
            <a target="_blank" href="./radius/print.php?comment=<?= urlencode($lastBatchComment); ?>&qr=yes&session=<?= $session; ?>" class="btn bg-info"><i class="fa fa-qrcode"></i> QR</a>
            <a target="_blank" href="./radius/print.php?comment=<?= urlencode($lastBatchComment); ?>&small=yes&session=<?= $session; ?>" class="btn bg-secondary"><i class="fa fa-print"></i> Small</a>
            <a target="_blank" href="./radius/print.php?comment=<?= urlencode($lastBatchComment); ?>&thermal=yes&qr=yes&session=<?= $session; ?>" class="btn bg-warning"><i class="fa fa-ticket"></i> Thermal</a>
          </div>
        <?php } elseif ($lastSingleUser !== '') { ?>
          <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" onclick="window.open('./radius/print.php?user=<?= urlencode($lastSingleUser); ?>&qr=no&session=<?= $session; ?>','_blank','width=320,height=550')" class="btn bg-primary"><i class="fa fa-print"></i> Print</button>
            <button type="button" onclick="window.open('./radius/print.php?user=<?= urlencode($lastSingleUser); ?>&qr=yes&session=<?= $session; ?>','_blank','width=320,height=550')" class="btn bg-info"><i class="fa fa-qrcode"></i> Print QR</button>
          </div>
        <?php } ?>
      </div>
    <?php } ?>

    <?php if (!empty($svcInfo['is_linux']) && empty($svcInfo['expire_cron'])) { ?>
      <div class="px-4 py-2.5 rounded-xl text-xs border bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/70 text-amber-800 dark:text-amber-200 flex flex-wrap items-center justify-between gap-2">
        <div>
          <i class="fa fa-clock-o mr-1"></i>
          <?= rad_t(
            '<b>Cron Auto-Remove (1 menit) belum aktif di Ubuntu.</b> Jalankan sekali di SSH agar user expired otomatis terhapus 24 jam meski web ditutup:',
            '<b>1-minute Auto-Remove Cron is not active on Ubuntu yet.</b> Run once in SSH so expired users are removed 24/7 even when web is closed:'
          ); ?>
          <code class="ml-1 px-2 py-0.5 rounded bg-slate-900 text-amber-300 font-mono">sudo bash <?= htmlspecialchars(dirname(__DIR__)); ?>/scripts/setup-expire-cron.sh</code>
        </div>
      </div>
    <?php } ?>

    <!-- User List (Full Width Clean Table) -->
    <div class="card mb-0">
      <div class="card-header">
        <h3><i class="fa fa-users"></i> <?= rad_t('Daftar Pengguna RADIUS', 'RADIUS Users List'); ?> (<?= count($users); ?>)</h3>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="openRadiusModal('modalAddUser')" class="btn bg-primary">
            <i class="fa fa-user-plus"></i> <?= rad_t('Tambah User', 'Add User'); ?>
          </button>
          <button type="button" onclick="openRadiusModal('modalGenVoucher')" class="btn bg-success">
            <i class="fa fa-magic"></i> <?= rad_t('Generate Voucher', 'Generate Vouchers'); ?>
          </button>
        </div>
      </div>
      <div class="card-body space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <input id="filterTable" type="text" class="form-control max-w-[180px]" placeholder="<?= rad_t('Cari user...', 'Search user...'); ?>">
            <select id="filterProfile" class="form-control max-w-[165px]" onchange="applyRadiusFilter()">
              <option value=""><?= rad_t('Semua Profil', 'All Profiles'); ?></option>
              <?php foreach ($profiles as $p) {
                $sel = ($filterProf === $p['groupname']) ? 'selected' : '';
                echo '<option value="' . htmlspecialchars($p['groupname']) . '" ' . $sel . '>' . htmlspecialchars($p['groupname']) . '</option>';
              } ?>
            </select>
            <select id="filterComment" class="form-control max-w-[240px]" onchange="applyRadiusFilter()">
              <option value=""><?= rad_t('-- Pilih Comment / Batch --', '-- Select Comment / Batch --'); ?></option>
              <?php foreach ($commentBatches as $cb) {
                $sel = ($filterComm === $cb['comment']) ? 'selected' : '';
                $lbl = $cb['comment'] . ($cb['groupname'] !== '' ? ' (' . $cb['groupname'] . ')' : '') . ' [' . (int)$cb['qty'] . ']';
                echo '<option value="' . htmlspecialchars($cb['comment']) . '" ' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
              } ?>
            </select>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn bg-primary" title="<?= rad_t('Print Template Default (wajib pilih Comment)', 'Print Default Template (Comment required)'); ?>" onclick="printRadiusV('qr','no')"><i class="fa fa-print"></i> Print</button>
            <button type="button" class="btn bg-primary" title="<?= rad_t('Print dengan QR Code (wajib pilih Comment)', 'Print with QR Code (Comment required)'); ?>" onclick="printRadiusV('qr','yes')"><i class="fa fa-qrcode"></i> QR</button>
            <button type="button" class="btn bg-primary" title="<?= rad_t('Print Template Small (wajib pilih Comment)', 'Print Small Template (Comment required)'); ?>" onclick="printRadiusV('small','yes')"><i class="fa fa-print"></i> Small</button>
            <button type="button" class="btn bg-secondary" title="<?= rad_t('Print Template Thermal 58mm (wajib pilih Comment)', 'Print 58mm Thermal Template (Comment required)'); ?>" onclick="printRadiusV('thermal','yes')"><i class="fa fa-ticket"></i> Thermal</button>
            <button type="button" class="btn bg-secondary" onclick="exportRadiusCSV()"><i class="fa fa-download"></i> CSV</button>
            <a href="./?radius=users&run_expire=1&session=<?= $session; ?>" class="btn bg-warning" title="<?= rad_t('Cek & hapus user RADIUS yang sudah melewati masa aktif', 'Check & remove expired RADIUS users'); ?>"><i class="fa fa-clock-o"></i> <?= rad_t('Cek Expired', 'Check Expired'); ?></a>
            <?php if ($filterComm !== '') { ?>
              <button type="button" class="btn bg-danger" onclick="mikhmonConfirmDelete('<?= rad_t('Yakin ingin menghapus semua user RADIUS pada batch', 'Are you sure you want to delete all RADIUS users in batch'); ?> <b><?= htmlspecialchars($filterComm); ?></b>?', function(){ window.location='./?radius=users&del_comment=<?= urlencode($filterComm); ?>&session=<?= $session; ?>'; })">
                <i class="fa fa-trash"></i> <?= rad_t('Hapus Batch', 'Delete Batch'); ?>
              </button>
            <?php } ?>
          </div>
        </div>

        <div class="overflow box-bordered" style="max-height: 72vh;">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th class="w-12 text-center"><?= rad_t('Aksi', 'Action'); ?></th>
                <th class="w-12">No</th>
                <th>Username</th>
                <th class="text-center w-20">Print</th>
                <th>Password</th>
                <th><?= rad_t('Profil', 'Profile'); ?></th>
                <th><?= rad_t('Status / Expired', 'Status / Expire'); ?></th>
                <th><?= rad_t('Komentar', 'Comment'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($users) === 0) { ?>
                <tr><td colspan="8" class="text-center py-8 text-slate-400"><?= rad_t('Belum ada user RADIUS. Klik <b>Tambah User</b> atau <b>Generate Voucher</b>.', 'No RADIUS users yet. Click <b>Add User</b> or <b>Generate Vouchers</b>.'); ?></td></tr>
              <?php } else {
                $no = 1;
                foreach ($users as $u) { ?>
                  <tr>
                    <td class="text-center">
                      <i class="fa fa-trash text-danger pointer" title="<?= rad_t('Hapus User', 'Delete User'); ?>"
                         onclick="mikhmonConfirmDelete('<?= rad_t('Yakin ingin menghapus user RADIUS', 'Are you sure you want to delete RADIUS user'); ?> <b><?= htmlspecialchars($u['username']); ?></b>?', function(){ window.location='./?radius=users&del_user=<?= urlencode($u['username']); ?>&session=<?= $session; ?>'; })"></i>
                    </td>
                    <td><?= $no++; ?></td>
                    <td class="font-mono font-semibold"><?= htmlspecialchars($u['username']); ?></td>
                    <td class="text-center space-x-2">
                      <a href="javascript:void(0)" title="Print <?= htmlspecialchars($u['username']); ?>"
                         onclick="window.open('./radius/print.php?user=<?= urlencode($u['username']); ?>&qr=no&session=<?= $session; ?>','_blank','width=320,height=550')">
                        <i class="fa fa-print"></i>
                      </a>
                      <a href="javascript:void(0)" title="Print QR <?= htmlspecialchars($u['username']); ?>"
                         onclick="window.open('./radius/print.php?user=<?= urlencode($u['username']); ?>&qr=yes&session=<?= $session; ?>','_blank','width=320,height=550')">
                        <i class="fa fa-qrcode"></i>
                      </a>
                    </td>
                    <td class="font-mono"><?= htmlspecialchars($u['password']); ?></td>
                    <td>
                      <?php if (!empty($u['groupname'])) { ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400"><?= htmlspecialchars($u['groupname']); ?></span>
                      <?php } else { ?>
                        <span class="text-slate-400">-</span>
                      <?php } ?>
                    </td>
                    <td>
                      <?php if (!empty($u['expiration'])) { ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300" title="<?= rad_t('Login pertama', 'First login'); ?>: <?= htmlspecialchars($u['first_login']); ?>">
                          Exp: <?= htmlspecialchars($u['expiration']); ?>
                        </span>
                      <?php } elseif (!empty($u['first_login'])) { ?>
                        <span class="text-xs text-emerald-600 dark:text-emerald-400"><?= rad_t('Aktif', 'Active'); ?> (<?= htmlspecialchars($u['first_login']); ?>)</span>
                      <?php } else { ?>
                        <span class="text-xs text-slate-400"><?= rad_t('Belum dipakai', 'Unused'); ?></span>
                      <?php } ?>
                    </td>
                    <td>
                      <?php if (!empty($u['comment'])) { ?>
                        <a href="./?radius=users&comment=<?= urlencode($u['comment']); ?>&session=<?= $session; ?>" title="<?= rad_t('Filter batch', 'Filter batch'); ?> <?= htmlspecialchars($u['comment']); ?>" class="text-xs font-mono">
                          <i class="fa fa-search"></i> <?= htmlspecialchars($u['comment']); ?>
                        </a>
                      <?php } else { ?>
                        <span class="text-slate-400">-</span>
                      <?php } ?>
                    </td>
                  </tr>
              <?php }
              } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal 1: Tambah User RADIUS -->
    <div id="modalAddUser" class="hidden fixed inset-0 z-[9990] bg-slate-950/65 backdrop-blur-sm items-center justify-center p-4" onclick="if(event.target===this) closeRadiusModal('modalAddUser')">
      <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
          <h3 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <i class="fa fa-user-plus text-indigo-500"></i> <?= rad_t('Tambah User RADIUS', 'Add RADIUS User'); ?>
          </h3>
          <button type="button" onclick="closeRadiusModal('modalAddUser')" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
            <i class="fa fa-times"></i>
          </button>
        </div>
        <form method="post" action="./?radius=users&session=<?= $session; ?>" class="p-5 space-y-3.5">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Username</label>
              <input type="text" name="username" id="add_u_name" class="form-control" required>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Password</label>
              <input type="text" name="password" class="form-control" required>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Profil', 'Profile'); ?></label>
            <select name="profile" class="form-control">
              <option value=""><?= rad_t('-- Tanpa Profil --', '-- No Profile --'); ?></option>
              <?php foreach ($profiles as $p) {
                echo '<option value="' . htmlspecialchars($p['groupname']) . '">' . htmlspecialchars($p['groupname']) . '</option>';
              } ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Komentar', 'Comment'); ?> <span class="font-normal text-slate-400">(<?= rad_t('opsional', 'optional'); ?>)</span></label>
            <input type="text" name="comment" class="form-control" placeholder="<?= rad_t('Opsional', 'Optional'); ?>">
          </div>
          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
            <button type="button" onclick="closeRadiusModal('modalAddUser')" class="btn bg-secondary px-4 py-2"><i class="fa fa-times"></i> <?= rad_t('Batal', 'Cancel'); ?></button>
            <button type="submit" name="add_user" class="btn bg-primary px-4 py-2"><i class="fa fa-save"></i> <?= rad_t('Tambah User', 'Add User'); ?></button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal 2: Generate Voucher RADIUS -->
    <div id="modalGenVoucher" class="hidden fixed inset-0 z-[9990] bg-slate-950/65 backdrop-blur-sm items-center justify-center p-4" onclick="if(event.target===this) closeRadiusModal('modalGenVoucher')">
      <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
          <h3 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <i class="fa fa-magic text-emerald-500"></i> <?= rad_t('Generate Voucher RADIUS', 'Generate RADIUS Vouchers'); ?>
          </h3>
          <button type="button" onclick="closeRadiusModal('modalGenVoucher')" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
            <i class="fa fa-times"></i>
          </button>
        </div>
        <form method="post" action="./?radius=users&session=<?= $session; ?>" class="p-5 space-y-3.5">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Qty (1-500)</label>
              <input type="number" name="qty" id="gen_qty" class="form-control" value="10" min="1" max="500" required>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Mode</label>
              <select name="mode" class="form-control">
                <option value="vc">Username = Password</option>
                <option value="up">Username &amp; Password</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Prefix</label>
              <input type="text" name="prefix" class="form-control" placeholder="vc-">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Panjang', 'Length'); ?></label>
              <select name="length" class="form-control">
                <?php for ($l = 4; $l <= 12; $l++) {
                  $selL = ($l === 6) ? ' selected' : '';
                  echo '<option value="' . $l . '"' . $selL . '>' . $l . ' ' . rad_t('Karakter', 'Chars') . '</option>';
                } ?>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Karakter', 'Character'); ?></label>
              <select name="charset" class="form-control">
                <option value="mix">abc234</option>
                <option value="mixup">ABC234</option>
                <option value="lower">abcd</option>
                <option value="upper">ABCD</option>
                <option value="num">2345</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Profil', 'Profile'); ?></label>
            <select name="profile" class="form-control" required>
              <option value=""><?= rad_t('-- Pilih Profil --', '-- Select Profile --'); ?></option>
              <?php foreach ($profiles as $p) {
                echo '<option value="' . htmlspecialchars($p['groupname']) . '">' . htmlspecialchars($p['groupname']) . '</option>';
              } ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Komentar / Nama Batch', 'Comment / Batch Name'); ?> <span class="font-normal text-slate-400">(<?= rad_t('opsional', 'optional'); ?>)</span></label>
            <input type="text" name="comment" class="form-control" placeholder="<?= rad_t('Otomatis: vc-xxx-mm.dd.yy', 'Auto: vc-xxx-mm.dd.yy'); ?>">
          </div>
          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
            <button type="button" onclick="closeRadiusModal('modalGenVoucher')" class="btn bg-secondary px-4 py-2"><i class="fa fa-times"></i> <?= rad_t('Batal', 'Cancel'); ?></button>
            <button type="submit" name="gen_users" class="btn bg-success px-4 py-2"><i class="fa fa-magic"></i> <?= rad_t('Generate Voucher', 'Generate Vouchers'); ?></button>
          </div>
        </form>
      </div>
    </div>
  <?php } ?>
</div>

<script>
  $(document).ready(function() {
    $("#filterTable").on("keyup", function() {
      var val = $(this).val().toLowerCase();
      $("#dataTable tbody tr").filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
      });
    });
  });

  function openRadiusModal(id) {
    var m = document.getElementById(id);
    if (m) {
      m.classList.remove('hidden');
      m.classList.add('flex');
      var firstInput = m.querySelector('input:not([type="hidden"])');
      if (firstInput) setTimeout(function() { firstInput.focus(); }, 50);
    }
  }

  function closeRadiusModal(id) {
    var m = document.getElementById(id);
    if (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeRadiusModal('modalAddUser');
      closeRadiusModal('modalGenVoucher');
    }
  });

  function applyRadiusFilter() {
    var prof = document.getElementById('filterProfile').value;
    var comm = document.getElementById('filterComment').value;
    var url = './?radius=users';
    if (prof !== '') url += '&profile=' + encodeURIComponent(prof);
    if (comm !== '') url += '&comment=' + encodeURIComponent(comm);
    url += '&session=<?= $session; ?>';
    window.location = url;
  }

  function printRadiusV(param, val) {
    var comm = document.getElementById('filterComment').value;
    if (comm === '') {
      mikhmonAlert(
        'info',
        <?= json_encode(rad_t('Pilih Comment / Batch Terlebih Dahulu', 'Select Comment / Batch First')); ?>,
        <?= json_encode(rad_t(
          'Silakan pilih salah satu <b>Comment / Batch</b> terlebih dahulu sebelum mencetak voucher agar user lama yang sudah terpakai tidak ikut tercetak.',
          'Please select a <b>Comment / Batch</b> first before printing vouchers so old/used vouchers are not printed.'
        )); ?>,
        function() {
          document.getElementById('filterComment').focus();
        }
      );
      return;
    }
    var url = './radius/print.php?session=<?= $session; ?>&comment=' + encodeURIComponent(comm) + '&' + param + '=' + val;
    if (param === 'thermal') {
      url += '&qr=yes';
    }
    var win = window.open(url, '_blank');
    if (win) win.focus();
  }

  function exportRadiusCSV() {
    var csv = ['Username,Password,Profile,Expire,Comment'];
    $('#dataTable tbody tr:visible').each(function() {
      var cols = $(this).find('td');
      if (cols.length >= 8) {
        csv.push([
          '"' + $(cols[2]).text().trim().replace(/"/g, '""') + '"',
          '"' + $(cols[4]).text().trim().replace(/"/g, '""') + '"',
          '"' + $(cols[5]).text().trim().replace(/"/g, '""') + '"',
          '"' + $(cols[6]).text().trim().replace(/"/g, '""') + '"',
          '"' + $(cols[7]).text().trim().replace(/"/g, '""') + '"'
        ].join(','));
      }
    });
    var blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'radius-users.csv';
    a.click();
  }
</script>

<?php
/*
 * MIKHMON V3 — FreeRADIUS NAS / Router Clients Management
 */
session_start();
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

include_once('./lib/radius_db.php');

$conn = radius_connect();
$cfg = radius_load_config();
$msg = '';
$msgType = '';

if ($conn['ok']) {
  $pdo = $conn['pdo'];

  // Add NAS
  if (isset($_POST['add_nas'])) {
    $nasname   = trim($_POST['nasname']);
    $shortname = trim($_POST['shortname']);
    $secret    = trim($_POST['secret']);
    $ports     = max(1, (int)$_POST['ports']);
    $desc      = trim($_POST['description']);

    if ($nasname !== '' && $secret !== '') {
      try {
        $st = $pdo->prepare('INSERT INTO nas (nasname, shortname, type, ports, secret, description) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute(array($nasname, $shortname ?: $nasname, 'other', $ports, $secret, $desc));
        if (radius_is_linux()) {
          @exec('sudo -n systemctl restart freeradius 2>/dev/null');
        }
        $msg = 'NAS client ' . htmlspecialchars($nasname) . ' berhasil ditambahkan.';
        $msgType = 'success';
      } catch (Exception $e) {
        $msg = 'Gagal menambah NAS: ' . htmlspecialchars($e->getMessage());
        $msgType = 'error';
      }
    }
  }

  // Delete NAS
  if (isset($_GET['del_nas']) && ctype_digit((string)$_GET['del_nas'])) {
    try {
      $st = $pdo->prepare('DELETE FROM nas WHERE id = ?');
      $st->execute(array((int)$_GET['del_nas']));
      if (radius_is_linux()) {
        @exec('sudo -n systemctl restart freeradius 2>/dev/null');
      }
      echo "<script>window.location='./?radius=nas&session=" . $session . "'</script>";
      exit;
    } catch (Exception $e) {
      $msg = 'Gagal menghapus NAS: ' . htmlspecialchars($e->getMessage());
      $msgType = 'error';
    }
  }

  $nasList = $pdo->query('SELECT * FROM nas ORDER BY id DESC')->fetchAll();
} else {
  $nasList = array();
}
?>

<div class="space-y-4">
  <?php if (!$conn['ok']) { ?>
    <div class="card">
      <div class="card-body text-center py-10 space-y-3">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl">
          <i class="fa fa-database"></i>
        </div>
        <h3 class="text-base font-bold text-slate-800 dark:text-white">Database FreeRADIUS Belum Terhubung</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto"><?= htmlspecialchars($conn['error']); ?></p>
        <a href="./?radius=setup&session=<?= $session; ?>" class="btn bg-primary px-4 py-2"><i class="fa fa-cog"></i> Buka RADIUS Setup</a>
      </div>
    </div>
  <?php } else { ?>
    <?php if ($msg !== '') { ?>
      <div class="px-4 py-3 rounded-xl text-xs font-medium border <?= $msgType === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'; ?>">
        <?= $msg; ?>
      </div>
    <?php } ?>

    <div class="grid grid-cols-12 gap-4 items-start">
      <!-- Add NAS Form -->
      <div class="col-span-12 lg:col-span-4">
        <div class="card mb-0">
          <div class="card-header">
            <h3><i class="fa fa-plus-circle"></i> Tambah NAS / Router</h3>
          </div>
          <div class="card-body">
            <form method="post" action="" class="space-y-3">
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">IP / Subnet Router (nasname)</label>
                <input type="text" name="nasname" class="form-control" placeholder="192.168.88.1 atau 0.0.0.0/0" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Singkat (shortname)</label>
                <input type="text" name="shortname" class="form-control" placeholder="MikroTik-Cabang1" required>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Shared Secret</label>
                  <input type="text" name="secret" class="form-control" value="<?= htmlspecialchars($cfg['default_secret']); ?>" required>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">CoA Port</label>
                  <input type="number" name="ports" class="form-control" value="<?= (int)$cfg['coa_port']; ?>">
                </div>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Deskripsi</label>
                <input type="text" name="description" class="form-control" placeholder="Opsional">
              </div>
              <button type="submit" name="add_nas" class="btn bg-primary w-full py-2"><i class="fa fa-save"></i> Tambah NAS</button>
            </form>
          </div>
        </div>
      </div>

      <!-- NAS List -->
      <div class="col-span-12 lg:col-span-8">
        <div class="card mb-0">
          <div class="card-header">
            <h3><i class="fa fa-server"></i> Daftar NAS Clients (<?= count($nasList); ?>)</h3>
            <a href="./?radius=setup&session=<?= $session; ?>" class="btn bg-secondary"><i class="fa fa-cog"></i> RADIUS Setup</a>
          </div>
          <div class="card-body">
            <div class="overflow box-bordered" style="max-height: 70vh;">
              <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                <thead>
                  <tr>
                    <th class="w-12 text-center">Aksi</th>
                    <th>IP Router (NAS)</th>
                    <th>Shortname</th>
                    <th>Secret</th>
                    <th>CoA Port</th>
                    <th>Deskripsi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($nasList) === 0) { ?>
                    <tr><td colspan="6" class="text-center py-6 text-slate-400">Belum ada NAS client terdaftar.</td></tr>
                  <?php } else {
                    foreach ($nasList as $n) { ?>
                      <tr>
                        <td class="text-center">
                          <i class="fa fa-trash text-danger pointer" title="Hapus NAS"
                             onclick="mikhmonConfirmDelete('Yakin ingin menghapus NAS <b><?= htmlspecialchars($n['nasname']); ?></b>?', function(){ window.location='./?radius=nas&del_nas=<?= (int)$n['id']; ?>&session=<?= $session; ?>'; })"></i>
                        </td>
                        <td class="font-mono font-semibold"><?= htmlspecialchars($n['nasname']); ?></td>
                        <td><?= htmlspecialchars($n['shortname']); ?></td>
                        <td class="font-mono"><?= htmlspecialchars($n['secret']); ?></td>
                        <td><?= htmlspecialchars($n['ports'] ?: '3799'); ?></td>
                        <td><?= htmlspecialchars($n['description']); ?></td>
                      </tr>
                  <?php }
                  } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php } ?>
</div>

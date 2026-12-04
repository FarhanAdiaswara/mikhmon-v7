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

  // Add / Update NAS
  if (isset($_POST['save_nas']) || isset($_POST['add_nas'])) {
    $nasId     = isset($_POST['nas_id']) ? (int)$_POST['nas_id'] : 0;
    $nasname   = trim($_POST['nasname']);
    $shortname = trim($_POST['shortname']);
    $secret    = trim($_POST['secret']);
    $ports     = max(1, (int)$_POST['ports']);
    $desc      = trim($_POST['description']);

    if ($nasname !== '' && $secret !== '') {
      try {
        if ($nasId > 0) {
          $st = $pdo->prepare('UPDATE nas SET nasname = ?, shortname = ?, ports = ?, secret = ?, description = ? WHERE id = ?');
          $st->execute(array($nasname, $shortname ?: $nasname, $ports, $secret, $desc, $nasId));
          $actionLabel = 'diperbarui';
        } else {
          $st = $pdo->prepare('INSERT INTO nas (nasname, shortname, type, ports, secret, description) VALUES (?, ?, ?, ?, ?, ?)');
          $st->execute(array($nasname, $shortname ?: $nasname, 'other', $ports, $secret, $desc));
          $actionLabel = 'ditambahkan';
        }
        if (radius_is_linux()) {
          @exec('sudo -n systemctl restart freeradius 2>/dev/null');
        }
        $msg = 'NAS client <b>' . htmlspecialchars($nasname) . '</b> berhasil ' . $actionLabel . '.';
        $msgType = 'success';
      } catch (Exception $e) {
        $msg = 'Gagal menyimpan NAS: ' . htmlspecialchars($e->getMessage());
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

    <!-- NAS List (Full Width Clean Table) -->
    <div class="card mb-0">
      <div class="card-header">
        <h3><i class="fa fa-server"></i> Daftar NAS Clients (<?= count($nasList); ?>)</h3>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="openNasModal()" class="btn bg-primary">
            <i class="fa fa-plus"></i> Tambah NAS
          </button>
          <a href="./?radius=setup&session=<?= $session; ?>" class="btn bg-secondary"><i class="fa fa-cog"></i> RADIUS Setup</a>
        </div>
      </div>
      <div class="card-body space-y-3">
        <div class="max-w-xs">
          <input id="filterTable" type="text" class="form-control" placeholder="Search IP / shortname...">
        </div>
        <div class="overflow box-bordered" style="max-height: 72vh;">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th class="text-center w-20">Aksi</th>
                <th>IP Router (NAS)</th>
                <th>Shortname</th>
                <th>Secret</th>
                <th>CoA Port</th>
                <th>Deskripsi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($nasList) === 0) { ?>
                <tr><td colspan="6" class="text-center py-8 text-slate-400">Belum ada NAS client terdaftar. Klik <b>Tambah NAS</b> untuk mendaftarkan router.</td></tr>
              <?php } else {
                foreach ($nasList as $n) { ?>
                  <tr>
                    <td class="text-center space-x-2">
                      <i class="fa fa-edit text-primary pointer" title="Edit NAS"
                         onclick='fillNas(<?= json_encode($n); ?>)'></i>
                      <i class="fa fa-trash text-danger pointer" title="Hapus NAS"
                         onclick="mikhmonConfirmDelete('Yakin ingin menghapus NAS <b><?= htmlspecialchars($n['nasname']); ?></b>?', function(){ window.location='./?radius=nas&del_nas=<?= (int)$n['id']; ?>&session=<?= $session; ?>'; })"></i>
                    </td>
                    <td class="font-mono font-semibold"><?= htmlspecialchars($n['nasname']); ?></td>
                    <td><?= htmlspecialchars($n['shortname']); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($n['secret']); ?></td>
                    <td><?= htmlspecialchars($n['ports'] ?: '3799'); ?></td>
                    <td class="text-slate-500 dark:text-slate-400"><?= htmlspecialchars($n['description'] ?: '-'); ?></td>
                  </tr>
              <?php }
              } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal: Tambah / Edit NAS -->
    <div id="modalRadiusNas" class="hidden fixed inset-0 z-[9990] bg-slate-950/65 backdrop-blur-sm items-center justify-center p-4" onclick="if(event.target===this) closeNasModal()">
      <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
          <h3 id="nasModalTitle" class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <i class="fa fa-plus-circle text-indigo-500"></i> Tambah NAS / Router
          </h3>
          <button type="button" onclick="closeNasModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
            <i class="fa fa-times"></i>
          </button>
        </div>
        <form method="post" action="" class="p-5 space-y-3.5">
          <input type="hidden" name="nas_id" id="n_id" value="0">
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">IP / Subnet Router (nasname)</label>
            <input type="text" name="nasname" id="n_nasname" class="form-control" placeholder="192.168.88.1 atau 0.0.0.0/0" required>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Singkat (shortname)</label>
            <input type="text" name="shortname" id="n_shortname" class="form-control" placeholder="MikroTik-Cabang1" required>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Shared Secret</label>
              <input type="text" name="secret" id="n_secret" class="form-control" value="<?= htmlspecialchars($cfg['default_secret']); ?>" required>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">CoA Port</label>
              <input type="number" name="ports" id="n_ports" class="form-control" value="<?= (int)$cfg['coa_port']; ?>">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Deskripsi</label>
            <input type="text" name="description" id="n_desc" class="form-control" placeholder="Opsional">
          </div>
          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
            <button type="button" onclick="closeNasModal()" class="btn bg-secondary px-4 py-2"><i class="fa fa-times"></i> Batal</button>
            <button type="submit" name="save_nas" id="btnSaveNas" class="btn bg-primary px-4 py-2"><i class="fa fa-save"></i> Tambah NAS</button>
          </div>
        </form>
      </div>
    </div>
  <?php } ?>
</div>

<script>
  var defaultNasSecret = <?= json_encode($cfg['default_secret']); ?>;
  var defaultNasPort = <?= (int)$cfg['coa_port']; ?>;

  $(document).ready(function() {
    $("#filterTable").on("keyup", function() {
      var val = $(this).val().toLowerCase();
      $("#dataTable tbody tr").filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
      });
    });
  });

  function showNasModal() {
    var m = document.getElementById('modalRadiusNas');
    if (m) {
      m.classList.remove('hidden');
      m.classList.add('flex');
    }
  }

  function closeNasModal() {
    var m = document.getElementById('modalRadiusNas');
    if (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  }

  function openNasModal() {
    document.getElementById('n_id').value = 0;
    document.getElementById('n_nasname').value = '';
    document.getElementById('n_shortname').value = '';
    document.getElementById('n_secret').value = defaultNasSecret;
    document.getElementById('n_ports').value = defaultNasPort;
    document.getElementById('n_desc').value = '';
    document.getElementById('nasModalTitle').innerHTML = '<i class="fa fa-plus-circle text-indigo-500"></i> Tambah NAS / Router';
    document.getElementById('btnSaveNas').innerHTML = '<i class="fa fa-save"></i> Tambah NAS';
    showNasModal();
    setTimeout(function() { document.getElementById('n_nasname').focus(); }, 50);
  }

  function fillNas(n) {
    document.getElementById('n_id').value = n.id || 0;
    document.getElementById('n_nasname').value = n.nasname || '';
    document.getElementById('n_shortname').value = n.shortname || '';
    document.getElementById('n_secret').value = n.secret || defaultNasSecret;
    document.getElementById('n_ports').value = n.ports || defaultNasPort;
    document.getElementById('n_desc').value = n.description || '';
    document.getElementById('nasModalTitle').innerHTML = '<i class="fa fa-edit text-indigo-500"></i> Edit NAS #' + (n.id || '');
    document.getElementById('btnSaveNas').innerHTML = '<i class="fa fa-save"></i> Simpan Perubahan';
    showNasModal();
    setTimeout(function() { document.getElementById('n_nasname').focus(); }, 50);
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeNasModal();
  });
</script>

<?php
/*
 * MIKHMON V3 — FreeRADIUS Profiles (radgroupcheck, radgroupreply, mikhmon_profiles)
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

// Fetch MikroTik Hotspot User Profiles for Mikrotik-Group (Parent Queue inheritance)
$mtUserProfiles = array();
if (isset($API)) {
  $resMtProf = $API->comm('/ip/hotspot/user/profile/print');
  if (is_array($resMtProf)) {
    $mtUserProfiles = $resMtProf;
  }
}

if ($conn['ok']) {
  $pdo = $conn['pdo'];
  radius_ensure_meta_table($pdo);

  // Save / Update Profile
  if (isset($_POST['save_profile'])) {
    $gname   = preg_replace('/\s+/', '-', trim($_POST['groupname']));
    $mtGroup = trim(isset($_POST['mikrotik_group']) ? $_POST['mikrotik_group'] : '');
    $rate    = trim($_POST['rate_limit']);
    $valid   = trim($_POST['validity']);
    $expMode = (isset($_POST['expire_mode']) && $_POST['expire_mode'] === 'none') ? 'none' : 'rem';
    $shared  = max(1, (int)$_POST['shared_users']);
    $price   = (float)$_POST['price'];
    $sprice  = (float)$_POST['selling_price'];
    $desc    = trim($_POST['description']);
    $sec     = radius_validity_to_seconds($valid);

    if ($gname !== '') {
      try {
        $pdo->beginTransaction();

        // Replace group attributes cleanly
        $pdo->prepare('DELETE FROM radgroupreply WHERE groupname = ?')->execute(array($gname));
        $pdo->prepare('DELETE FROM radgroupcheck WHERE groupname = ?')->execute(array($gname));

        // Shared Users -> Simultaneous-Use
        $pdo->prepare('INSERT INTO radgroupcheck (groupname, attribute, op, value) VALUES (?, ?, ?, ?)')
            ->execute(array($gname, 'Simultaneous-Use', ':=', (string)$shared));

        // MikroTik Hotspot User Profile -> Mikrotik-Group (for Parent Queue / Queue Type / Pool)
        if ($mtGroup !== '') {
          $pdo->prepare('INSERT INTO radgroupreply (groupname, attribute, op, value) VALUES (?, ?, ?, ?)')
              ->execute(array($gname, 'Mikrotik-Group', ':=', $mtGroup));
        }

        // Rate Limit -> Mikrotik-Rate-Limit
        if ($rate !== '') {
          $pdo->prepare('INSERT INTO radgroupreply (groupname, attribute, op, value) VALUES (?, ?, ?, ?)')
              ->execute(array($gname, 'Mikrotik-Rate-Limit', ':=', $rate));
        }

        // Validity -> Session-Timeout
        if ($sec > 0) {
          $pdo->prepare('INSERT INTO radgroupreply (groupname, attribute, op, value) VALUES (?, ?, ?, ?)')
              ->execute(array($gname, 'Session-Timeout', ':=', (string)$sec));
        }

        // Interim Accounting Interval (60s) so MikroTik continuously updates radacct uptime/upload/download
        $pdo->prepare('INSERT INTO radgroupreply (groupname, attribute, op, value) VALUES (?, ?, ?, ?)')
            ->execute(array($gname, 'Acct-Interim-Interval', ':=', '60'));

        // Save metadata
        $st = $pdo->prepare('
          INSERT INTO mikhmon_profiles (groupname, mikrotik_group, rate_limit, validity, expire_mode, shared_users, price, selling_price, description)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
          ON DUPLICATE KEY UPDATE
            mikrotik_group = VALUES(mikrotik_group),
            rate_limit = VALUES(rate_limit),
            validity = VALUES(validity),
            expire_mode = VALUES(expire_mode),
            shared_users = VALUES(shared_users),
            price = VALUES(price),
            selling_price = VALUES(selling_price),
            description = VALUES(description)
        ');
        $st->execute(array($gname, $mtGroup, $rate, $valid, $expMode, $shared, $price, $sprice, $desc));

        $pdo->commit();
        $msg = 'Profile RADIUS <b>' . htmlspecialchars($gname) . '</b> berhasil disimpan.';
        $msgType = 'success';
      } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $msg = 'Gagal menyimpan profile: ' . htmlspecialchars($e->getMessage());
        $msgType = 'error';
      }
    }
  }

  // Delete Profile
  if (isset($_GET['del_profile']) && trim($_GET['del_profile']) !== '') {
    $delName = trim($_GET['del_profile']);
    try {
      $pdo->beginTransaction();
      $pdo->prepare('DELETE FROM radgroupreply WHERE groupname = ?')->execute(array($delName));
      $pdo->prepare('DELETE FROM radgroupcheck WHERE groupname = ?')->execute(array($delName));
      $pdo->prepare('DELETE FROM mikhmon_profiles WHERE groupname = ?')->execute(array($delName));
      $pdo->commit();
      echo "<script>window.location='./?radius=profiles&session=" . $session . "'</script>";
      exit;
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = 'Gagal menghapus profile: ' . htmlspecialchars($e->getMessage());
      $msgType = 'error';
    }
  }

  $profiles = $pdo->query('SELECT * FROM mikhmon_profiles ORDER BY id DESC')->fetchAll();
} else {
  $profiles = array();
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

    <!-- Profile List (Full Width Clean Table) -->
    <div class="card mb-0">
      <div class="card-header">
        <h3><i class="fa fa-pie-chart"></i> Daftar RADIUS Profiles (<?= count($profiles); ?>)</h3>
        <button type="button" onclick="openProfileModal()" class="btn bg-primary">
          <i class="fa fa-plus"></i> Tambah Profile
        </button>
      </div>
      <div class="card-body space-y-3">
        <div class="max-w-xs">
          <input id="filterTable" type="text" class="form-control" placeholder="Search profile...">
        </div>
        <div class="overflow box-bordered" style="max-height: 72vh;">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th class="text-center w-20">Aksi</th>
                <th>Profile</th>
                <th>MikroTik Group</th>
                <th>Rate Limit</th>
                <th>Validity</th>
                <th class="text-center">Expired Mode</th>
                <th class="text-center">Shared</th>
                <th class="text-right">Price</th>
                <th class="text-right">Selling Price</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($profiles) === 0) { ?>
                <tr><td colspan="10" class="text-center py-8 text-slate-400">Belum ada RADIUS profile. Klik <b>Tambah Profile</b> untuk membuat profile baru.</td></tr>
              <?php } else {
                foreach ($profiles as $p) {
                  $savedMtGroup = isset($p['mikrotik_group']) ? $p['mikrotik_group'] : '';
                  $savedExpMode = isset($p['expire_mode']) ? $p['expire_mode'] : 'rem';
                ?>
                  <tr>
                    <td class="text-center space-x-2">
                      <i class="fa fa-edit text-primary pointer" title="Edit"
                         onclick='fillProfile(<?= json_encode($p); ?>)'></i>
                      <i class="fa fa-trash text-danger pointer" title="Hapus"
                         onclick="mikhmonConfirmDelete('Yakin ingin menghapus profile RADIUS <b><?= htmlspecialchars($p['groupname']); ?></b>?', function(){ window.location='./?radius=profiles&del_profile=<?= urlencode($p['groupname']); ?>&session=<?= $session; ?>'; })"></i>
                    </td>
                    <td class="font-semibold"><?= htmlspecialchars($p['groupname']); ?></td>
                    <td>
                      <?php if ($savedMtGroup !== '') { ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/30"><?= htmlspecialchars($savedMtGroup); ?></span>
                      <?php } else { ?>
                        <span class="text-slate-400">-</span>
                      <?php } ?>
                    </td>
                    <td class="font-mono"><?= htmlspecialchars($p['rate_limit'] ?: 'Unlimited'); ?></td>
                    <td><?= htmlspecialchars($p['validity'] ?: 'No Limit'); ?></td>
                    <td class="text-center">
                      <?php if ($savedExpMode === 'rem' && !empty($p['validity'])) { ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Auto Remove</span>
                      <?php } else { ?>
                        <span class="text-xs text-slate-400">None</span>
                      <?php } ?>
                    </td>
                    <td class="text-center"><?= (int)$p['shared_users']; ?></td>
                    <td class="text-right"><?= number_format((float)$p['price'], 0, ',', '.'); ?></td>
                    <td class="text-right"><?= number_format((float)$p['selling_price'], 0, ',', '.'); ?></td>
                    <td class="text-slate-500 dark:text-slate-400"><?= htmlspecialchars($p['description'] ?: '-'); ?></td>
                  </tr>
              <?php }
              } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal: Tambah / Edit RADIUS Profile -->
    <div id="modalRadiusProfile" class="hidden fixed inset-0 z-[9990] bg-slate-950/65 backdrop-blur-sm items-center justify-center p-4" onclick="if(event.target===this) closeProfileModal()">
      <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
          <h3 id="profileModalTitle" class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <i class="fa fa-plus-square text-indigo-500"></i> Tambah RADIUS Profile
          </h3>
          <button type="button" onclick="closeProfileModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
            <i class="fa fa-times"></i>
          </button>
        </div>
        <form method="post" action="" class="p-5 space-y-3.5 max-h-[80vh] overflow-y-auto">
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Profile</label>
            <input type="text" name="groupname" id="p_name" class="form-control" placeholder="Contoh: 2Jam-2M" required>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Grup Profile MikroTik <span class="font-normal text-slate-400">(Parent Queue)</span></label>
            <select name="mikrotik_group" id="p_mtgroup" class="form-control">
              <option value="">-- Tidak dipilih (Default) --</option>
              <?php foreach ($mtUserProfiles as $mp) {
                if (empty($mp['name'])) continue;
                $mpName = $mp['name'];
                $mpParent = isset($mp['parent-queue']) && $mp['parent-queue'] !== '' && $mp['parent-queue'] !== 'none' ? $mp['parent-queue'] : '';
                $mpLabel = $mpName . ($mpParent !== '' ? '  (Parent: ' . $mpParent . ')' : '');
              ?>
                <option value="<?= htmlspecialchars($mpName); ?>"><?= htmlspecialchars($mpLabel); ?></option>
              <?php } ?>
            </select>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
              Mengirim atribut <code>Mikrotik-Group</code> ke Hotspot User Profile MikroTik agar user otomatis masuk ke Parent Queue.
            </p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Rate Limit [up/down]</label>
              <input type="text" name="rate_limit" id="p_rate" class="form-control" placeholder="1M/2M">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Validity (Masa Aktif)</label>
              <input type="text" name="validity" id="p_valid" class="form-control" placeholder="2h / 1d / 7d">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Expired Mode</label>
            <select name="expire_mode" id="p_expmode" class="form-control">
              <option value="rem">Remove (Hapus user otomatis saat masa aktif habis)</option>
              <option value="none">None (Tidak dihapus otomatis)</option>
            </select>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
              Contoh: Validity <b>2h</b> + <b>Remove</b> -> user login jam 10:00 akan otomatis expired &amp; terhapus jam 12:00.
            </p>
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Shared Users</label>
              <input type="number" name="shared_users" id="p_shared" class="form-control" value="1" min="1" required>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Price</label>
              <input type="number" name="price" id="p_price" class="form-control" value="0" min="0">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Selling Price</label>
              <input type="number" name="selling_price" id="p_sprice" class="form-control" value="0" min="0">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Keterangan</label>
            <input type="text" name="description" id="p_desc" class="form-control" placeholder="Opsional">
          </div>
          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
            <button type="button" onclick="closeProfileModal()" class="btn bg-secondary px-4 py-2"><i class="fa fa-times"></i> Batal</button>
            <button type="submit" name="save_profile" class="btn bg-primary px-4 py-2"><i class="fa fa-save"></i> Simpan Profile</button>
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

  function showProfileModal() {
    var m = document.getElementById('modalRadiusProfile');
    if (m) {
      m.classList.remove('hidden');
      m.classList.add('flex');
    }
  }

  function closeProfileModal() {
    var m = document.getElementById('modalRadiusProfile');
    if (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  }

  function openProfileModal() {
    document.getElementById('profileModalTitle').innerHTML = '<i class="fa fa-plus-square text-indigo-500"></i> Tambah RADIUS Profile';
    document.getElementById('p_name').value = '';
    document.getElementById('p_mtgroup').value = '';
    document.getElementById('p_rate').value = '';
    document.getElementById('p_valid').value = '';
    document.getElementById('p_expmode').value = 'rem';
    document.getElementById('p_shared').value = 1;
    document.getElementById('p_price').value = 0;
    document.getElementById('p_sprice').value = 0;
    document.getElementById('p_desc').value = '';
    showProfileModal();
    setTimeout(function() { document.getElementById('p_name').focus(); }, 50);
  }

  function fillProfile(p) {
    document.getElementById('profileModalTitle').innerHTML = '<i class="fa fa-edit text-indigo-500"></i> Edit RADIUS Profile';
    document.getElementById('p_name').value = p.groupname || '';
    var mtSel = document.getElementById('p_mtgroup');
    var mtVal = p.mikrotik_group || '';
    if (mtVal !== '') {
      var exists = false;
      for (var i = 0; i < mtSel.options.length; i++) {
        if (mtSel.options[i].value === mtVal) {
          exists = true;
          break;
        }
      }
      if (!exists) {
        var opt = document.createElement('option');
        opt.value = mtVal;
        opt.text = mtVal;
        mtSel.add(opt);
      }
    }
    mtSel.value = mtVal;
    document.getElementById('p_rate').value = p.rate_limit || '';
    document.getElementById('p_valid').value = p.validity || '';
    document.getElementById('p_expmode').value = (p.expire_mode === 'none') ? 'none' : 'rem';
    document.getElementById('p_shared').value = p.shared_users || 1;
    document.getElementById('p_price').value = p.price || 0;
    document.getElementById('p_sprice').value = p.selling_price || 0;
    document.getElementById('p_desc').value = p.description || '';
    showProfileModal();
    setTimeout(function() { document.getElementById('p_name').focus(); }, 50);
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeProfileModal();
  });
</script>

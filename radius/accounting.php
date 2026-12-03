<?php
/*
 * MIKHMON V3 — FreeRADIUS Active Sessions & Accounting (radacct + CoA Disconnect)
 */
session_start();
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

include_once('./lib/radius_db.php');

$conn = radius_connect();
$view = (isset($_GET['view']) && $_GET['view'] === 'history') ? 'history' : 'active';
$rows = array();
$activeCount = 0;
$todayCount = 0;
$totalTraffic = 0;

if ($conn['ok']) {
  $pdo = $conn['pdo'];
  try {
    $activeCount = (int)$pdo->query('SELECT COUNT(*) FROM radacct WHERE acctstoptime IS NULL')->fetchColumn();
    $todayCount  = (int)$pdo->query('SELECT COUNT(*) FROM radacct WHERE DATE(acctstarttime) = CURDATE()')->fetchColumn();
    $trafficRow  = $pdo->query('SELECT COALESCE(SUM(acctinputoctets + acctoutputoctets), 0) AS total_bytes FROM radacct WHERE DATE(acctstarttime) = CURDATE()')->fetch();
    $totalTraffic = isset($trafficRow['total_bytes']) ? (float)$trafficRow['total_bytes'] : 0;

    if ($view === 'active') {
      $rows = $pdo->query('
        SELECT radacctid, acctsessionid, username, nasipaddress, framedipaddress, callingstationid,
               acctstarttime, acctsessiontime, acctinputoctets, acctoutputoctets, acctterminatecause
        FROM radacct
        WHERE acctstoptime IS NULL
        ORDER BY acctstarttime DESC LIMIT 200
      ')->fetchAll();
    } else {
      $rows = $pdo->query('
        SELECT radacctid, acctsessionid, username, nasipaddress, framedipaddress, callingstationid,
               acctstarttime, acctstoptime, acctsessiontime, acctinputoctets, acctoutputoctets, acctterminatecause
        FROM radacct
        ORDER BY acctstarttime DESC LIMIT 200
      ')->fetchAll();
    }
  } catch (Exception $e) {
    $rows = array();
  }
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
    <!-- Summary Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="box bg-blue">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium">Active Sessions (Online)</div>
            <div class="text-2xl font-bold mt-1"><?= $activeCount; ?></div>
          </div>
          <i class="fa fa-wifi text-2xl text-white/70"></i>
        </div>
      </div>

      <div class="box bg-green">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium">Total Sesi Hari Ini</div>
            <div class="text-2xl font-bold mt-1"><?= $todayCount; ?></div>
          </div>
          <i class="fa fa-history text-2xl text-white/70"></i>
        </div>
      </div>

      <div class="box bg-indigo">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium">Total Traffic Hari Ini</div>
            <div class="text-2xl font-bold mt-1"><?= radius_format_bytes($totalTraffic); ?></div>
          </div>
          <i class="fa fa-exchange text-2xl text-white/70"></i>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="card mb-0">
      <div class="card-header">
        <h3><i class="fa fa-list-alt"></i> RADIUS <?= $view === 'active' ? 'Active Sessions' : 'Accounting History'; ?> (<?= count($rows); ?>)</h3>
        <div class="flex items-center gap-2">
          <a href="./?radius=accounting&view=active&session=<?= $session; ?>" class="btn <?= $view === 'active' ? 'bg-primary' : 'bg-secondary'; ?>"><i class="fa fa-circle text-emerald-400"></i> Online</a>
          <a href="./?radius=accounting&view=history&session=<?= $session; ?>" class="btn <?= $view === 'history' ? 'bg-primary' : 'bg-secondary'; ?>"><i class="fa fa-history"></i> Riwayat</a>
          <button type="button" onclick="location.reload()" class="btn bg-secondary" title="Reload"><i class="fa fa-refresh"></i></button>
        </div>
      </div>
      <div class="card-body space-y-3">
        <div class="max-w-sm">
          <input id="filterTable" type="text" class="form-control" placeholder="Search username / IP / MAC...">
        </div>

        <div class="overflow box-bordered" style="max-height: 70vh;">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <?php if ($view === 'active') { ?>
                  <th class="text-center">Aksi</th>
                <?php } ?>
                <th>Username</th>
                <th>NAS IP</th>
                <th>Client IP</th>
                <th>MAC Address</th>
                <th>Start Time</th>
                <th>Uptime</th>
                <th class="text-right">Upload</th>
                <th class="text-right">Download</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($rows) === 0) { ?>
                <tr><td colspan="<?= $view === 'active' ? 10 : 9; ?>" class="text-center py-6 text-slate-400">Belum ada data sesi RADIUS.</td></tr>
              <?php } else {
                foreach ($rows as $r) { ?>
                  <tr>
                    <?php if ($view === 'active') { ?>
                      <td class="text-center">
                        <button type="button" class="btn bg-danger px-2.5 py-1" title="CoA Disconnect"
                          onclick="disconnectRadiusUser('<?= htmlspecialchars($r['username'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['framedipaddress'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['nasipaddress'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['acctsessionid'], ENT_QUOTES); ?>')">
                          <i class="fa fa-plug"></i> Kick
                        </button>
                      </td>
                    <?php } ?>
                    <td class="font-mono font-semibold"><?= htmlspecialchars($r['username']); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['nasipaddress']); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['framedipaddress'] ?: '-'); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['callingstationid'] ?: '-'); ?></td>
                    <td><?= htmlspecialchars($r['acctstarttime']); ?></td>
                    <td><?= radius_format_duration($r['acctsessiontime']); ?></td>
                    <td class="text-right"><?= radius_format_bytes($r['acctinputoctets']); ?></td>
                    <td class="text-right"><?= radius_format_bytes($r['acctoutputoctets']); ?></td>
                    <td>
                      <?php if (empty($r['acctstoptime'])) { ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Online</span>
                      <?php } else { ?>
                        <span class="text-xs text-slate-500 dark:text-slate-400"><?= htmlspecialchars($r['acctterminatecause'] ?: 'Stopped'); ?></span>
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

  function disconnectRadiusUser(username, framedip, nasip, acctsessionid) {
    mikhmonConfirmDelete('Putuskan koneksi sesi aktif user <b>' + username + '</b> (' + framedip + ')?', function() {
      $.post('./radius/action.php', {
        action: 'coa_disconnect',
        username: username,
        framedip: framedip,
        nasip: nasip,
        acctsessionid: acctsessionid,
        session: '<?= htmlspecialchars($session); ?>'
      }, function(res) {
        mikhmonAlert(res.ok ? 'success' : 'error', 'Disconnect RADIUS', res.message, function() {
          location.reload();
        });
      }, 'json');
    });
  }
</script>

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
    $acctData     = radius_fetch_accounting($pdo, isset($API) ? $API : null, $view);
    $activeCount  = $acctData['activeCount'];
    $todayCount   = $acctData['todayCount'];
    $totalTraffic = $acctData['totalTraffic'];
    $rows         = $acctData['rows'];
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
        <h3 class="text-base font-bold text-slate-800 dark:text-white"><?= rad_t('Database FreeRADIUS Belum Terhubung', 'FreeRADIUS Database Not Connected'); ?></h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto"><?= htmlspecialchars($conn['error']); ?></p>
        <a href="./?radius=setup&session=<?= $session; ?>" class="btn bg-primary px-4 py-2"><i class="fa fa-cog"></i> <?= rad_t('Buka RADIUS Setup', 'Open RADIUS Setup'); ?></a>
      </div>
    </div>
  <?php } else { ?>
    <!-- Summary Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="box bg-blue">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium"><?= rad_t('Sesi Aktif (Online)', 'Active Sessions (Online)'); ?></div>
            <div id="statActiveCount" class="text-2xl font-bold mt-1"><?= $activeCount; ?></div>
          </div>
          <i class="fa fa-wifi text-2xl text-white/70"></i>
        </div>
      </div>

      <div class="box bg-green">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium"><?= rad_t('Total Sesi Hari Ini', 'Total Sessions Today'); ?></div>
            <div id="statTodayCount" class="text-2xl font-bold mt-1"><?= $todayCount; ?></div>
          </div>
          <i class="fa fa-history text-2xl text-white/70"></i>
        </div>
      </div>

      <div class="box bg-indigo">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-white/80 font-medium"><?= rad_t('Total Traffic Hari Ini', 'Total Traffic Today'); ?></div>
            <div id="statTotalTraffic" class="text-2xl font-bold mt-1"><?= radius_format_bytes($totalTraffic); ?></div>
          </div>
          <i class="fa fa-exchange text-2xl text-white/70"></i>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="card mb-0">
      <div class="card-header">
        <h3><i class="fa fa-list-alt"></i> <?= $view === 'active' ? rad_t('Sesi Aktif RADIUS', 'RADIUS Active Sessions') : rad_t('Riwayat Accounting RADIUS', 'RADIUS Accounting History'); ?> (<span id="acctRowCount"><?= count($rows); ?></span>)</h3>
        <div class="flex flex-wrap items-center gap-2">
          <a href="./?radius=accounting&view=active&session=<?= $session; ?>" class="btn <?= $view === 'active' ? 'bg-primary' : 'bg-secondary'; ?>"><i class="fa fa-circle text-emerald-400"></i> Online</a>
          <a href="./?radius=accounting&view=history&session=<?= $session; ?>" class="btn <?= $view === 'history' ? 'bg-primary' : 'bg-secondary'; ?>"><i class="fa fa-history"></i> <?= rad_t('Riwayat', 'History'); ?></a>
          <?php if ($view === 'active') { ?>
            <button type="button" id="btnAutoRefresh" onclick="toggleAutoRefresh()" class="btn bg-success" title="<?= rad_t('Toggle Auto Refresh 5 detik', 'Toggle 5-second Auto Refresh'); ?>">
              <i class="fa fa-bolt"></i> Auto 5s
            </button>
          <?php } else { ?>
            <button type="button" onclick="deleteAllHistory()" class="btn bg-danger" title="<?= rad_t('Hapus semua riwayat sesi selesai', 'Delete all finished session history'); ?>">
              <i class="fa fa-trash"></i> <?= rad_t('Hapus Riwayat', 'Clear History'); ?>
            </button>
          <?php } ?>
          <button type="button" onclick="refreshLiveAccounting(true)" class="btn bg-secondary" title="Reload"><i id="iconReloadAcct" class="fa fa-refresh"></i></button>
        </div>
      </div>
      <div class="card-body space-y-3">
        <div class="max-w-sm">
          <input id="filterTable" type="text" class="form-control" placeholder="<?= rad_t('Cari username / IP / MAC...', 'Search username / IP / MAC...'); ?>">
        </div>

        <div class="overflow box-bordered" style="max-height: 70vh;">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th class="text-center"><?= rad_t('Aksi', 'Action'); ?></th>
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
            <tbody id="acctTableBody">
              <?php if (count($rows) === 0) { ?>
                <tr><td colspan="10" class="text-center py-6 text-slate-400"><?= rad_t('Belum ada data sesi RADIUS.', 'No RADIUS session data yet.'); ?></td></tr>
              <?php } else {
                foreach ($rows as $r) {
                  $isOnline = empty($r['acctstoptime']);
                  $uSec     = isset($r['live_uptime']) ? (int)$r['live_uptime'] : (int)$r['acctsessiontime'];
                  $upBytes  = isset($r['live_upload']) ? (float)$r['live_upload'] : (float)$r['acctinputoctets'];
                  $dnBytes  = isset($r['live_download']) ? (float)$r['live_download'] : (float)$r['acctoutputoctets'];
                ?>
                  <tr>
                    <td class="text-center">
                      <?php if ($view === 'active') { ?>
                        <button type="button" class="btn bg-danger px-2.5 py-1" title="CoA Disconnect"
                          onclick="disconnectRadiusUser('<?= htmlspecialchars($r['username'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['framedipaddress'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['nasipaddress'], ENT_QUOTES); ?>', '<?= htmlspecialchars($r['acctsessionid'], ENT_QUOTES); ?>')">
                          <i class="fa fa-plug"></i> Kick
                        </button>
                      <?php } elseif (!$isOnline) { ?>
                        <i class="fa fa-trash text-danger pointer" title="<?= rad_t('Hapus Riwayat', 'Delete History'); ?>"
                          onclick="deleteHistoryRow(<?= (int)$r['radacctid']; ?>, '<?= htmlspecialchars($r['username'], ENT_QUOTES); ?>')"></i>
                      <?php } else { ?>
                        <span class="text-xs text-slate-400" title="<?= rad_t('Sesi masih online', 'Session is still online'); ?>">-</span>
                      <?php } ?>
                    </td>
                    <td class="font-mono font-semibold"><?= htmlspecialchars($r['username']); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['nasipaddress']); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['framedipaddress'] ?: '-'); ?></td>
                    <td class="font-mono"><?= htmlspecialchars($r['callingstationid'] ?: '-'); ?></td>
                    <td><?= htmlspecialchars($r['acctstarttime']); ?></td>
                    <td class="font-mono"<?= $isOnline ? ' data-live-uptime="' . $uSec . '"' : ''; ?>><?= radius_format_duration($uSec); ?></td>
                    <td class="text-right font-mono"><?= radius_format_bytes($upBytes); ?></td>
                    <td class="text-right font-mono"><?= radius_format_bytes($dnBytes); ?></td>
                    <td>
                      <?php if ($isOnline) { ?>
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
  var acctView = <?= json_encode($view); ?>;
  var acctSession = <?= json_encode($session); ?>;
  var acctAutoRefresh = (acctView === 'active');
  var acctLoading = false;

  function escHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatDurationJS(sec) {
    sec = parseInt(sec, 10) || 0;
    if (sec <= 0) return '0s';
    var d = Math.floor(sec / 86400);
    var h = Math.floor((sec % 86400) / 3600);
    var m = Math.floor((sec % 3600) / 60);
    var s = sec % 60;
    var parts = [];
    if (d > 0) parts.push(d + 'd');
    if (h > 0) parts.push(h + 'h');
    if (m > 0) parts.push(m + 'm');
    if (s > 0 || parts.length === 0) parts.push(s + 's');
    return parts.join(' ');
  }

  function applyAcctFilter() {
    var val = ($("#filterTable").val() || '').toLowerCase();
    $("#acctTableBody tr").each(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
    });
  }

  function renderAcctRows(rows) {
    var tbody = document.getElementById('acctTableBody');
    if (!tbody) return;
    if (!rows || rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="10" class="text-center py-6 text-slate-400">' + <?= json_encode(rad_t('Belum ada data sesi RADIUS.', 'No RADIUS session data yet.')); ?> + '</td></tr>';
      return;
    }
    var html = '';
    for (var i = 0; i < rows.length; i++) {
      var r = rows[i];
      html += '<tr>';
      if (acctView === 'active') {
        html += '<td class="text-center">'
          + '<button type="button" class="btn bg-danger px-2.5 py-1" title="CoA Disconnect" '
          + 'onclick="disconnectRadiusUser(\'' + escHtml(r.username) + '\',\'' + escHtml(r.framedipaddress) + '\',\'' + escHtml(r.nasipaddress) + '\',\'' + escHtml(r.acctsessionid) + '\')">'
          + '<i class="fa fa-plug"></i> Kick</button></td>';
      } else if (!r.online) {
        html += '<td class="text-center">'
          + '<i class="fa fa-trash text-danger pointer" title="' + <?= json_encode(rad_t('Hapus Riwayat', 'Delete History')); ?> + '" '
          + 'onclick="deleteHistoryRow(' + (parseInt(r.radacctid, 10) || 0) + ',\'' + escHtml(r.username) + '\')"></i></td>';
      } else {
        html += '<td class="text-center"><span class="text-xs text-slate-400" title="' + <?= json_encode(rad_t('Sesi masih online', 'Session is still online')); ?> + '">-</span></td>';
      }
      html += '<td class="font-mono font-semibold">' + escHtml(r.username) + '</td>';
      html += '<td class="font-mono">' + escHtml(r.nasipaddress) + '</td>';
      html += '<td class="font-mono">' + escHtml(r.framedipaddress) + '</td>';
      html += '<td class="font-mono">' + escHtml(r.callingstationid) + '</td>';
      html += '<td>' + escHtml(r.acctstarttime) + '</td>';
      html += '<td class="font-mono"' + (r.online ? ' data-live-uptime="' + r.uptime_sec + '"' : '') + '>' + escHtml(r.uptime_text) + '</td>';
      html += '<td class="text-right font-mono">' + escHtml(r.upload_text) + '</td>';
      html += '<td class="text-right font-mono">' + escHtml(r.download_text) + '</td>';
      html += '<td>';
      if (r.online) {
        html += '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Online</span>';
      } else {
        html += '<span class="text-xs text-slate-500 dark:text-slate-400">' + escHtml(r.terminate_cause) + '</span>';
      }
      html += '</td></tr>';
    }
    tbody.innerHTML = html;
    applyAcctFilter();
  }

  function refreshLiveAccounting(manual) {
    if (acctLoading) return;
    acctLoading = true;
    var icon = document.getElementById('iconReloadAcct');
    if (icon && manual) icon.classList.add('fa-spin');

    $.post('./radius/action.php', {
      action: 'live_accounting',
      view: acctView,
      session: acctSession
    }, function(res) {
      if (res && res.ok) {
        var elA = document.getElementById('statActiveCount');
        var elT = document.getElementById('statTodayCount');
        var elB = document.getElementById('statTotalTraffic');
        var elC = document.getElementById('acctRowCount');
        if (elA) elA.textContent = res.activeCount;
        if (elT) elT.textContent = res.todayCount;
        if (elB) elB.textContent = res.totalTrafficText;
        if (elC) elC.textContent = res.rowCount;
        renderAcctRows(res.rows);
      }
    }, 'json').always(function() {
      acctLoading = false;
      if (icon) icon.classList.remove('fa-spin');
    });
  }

  function toggleAutoRefresh() {
    acctAutoRefresh = !acctAutoRefresh;
    var btn = document.getElementById('btnAutoRefresh');
    if (!btn) return;
    if (acctAutoRefresh) {
      btn.className = 'btn bg-success';
      btn.innerHTML = '<i class="fa fa-bolt"></i> Auto 5s';
      refreshLiveAccounting(true);
    } else {
      btn.className = 'btn bg-secondary';
      btn.innerHTML = '<i class="fa fa-pause"></i> Auto Off';
    }
  }

  $(document).ready(function() {
    $("#filterTable").on("keyup", applyAcctFilter);

    // Live 1-second uptime ticker for online rows
    setInterval(function() {
      document.querySelectorAll('[data-live-uptime]').forEach(function(el) {
        var sec = parseInt(el.getAttribute('data-live-uptime'), 10) || 0;
        sec += 1;
        el.setAttribute('data-live-uptime', String(sec));
        el.textContent = formatDurationJS(sec);
      });
    }, 1000);

    // Live 5-second traffic & session refresh on Online view
    if (acctView === 'active') {
      setInterval(function() {
        if (acctAutoRefresh && document.visibilityState === 'visible') {
          refreshLiveAccounting(false);
        }
      }, 5000);
    }
  });

  function disconnectRadiusUser(username, framedip, nasip, acctsessionid) {
    mikhmonConfirmDelete(<?= json_encode(rad_t('Putuskan koneksi sesi aktif user ', 'Disconnect active session for user ')); ?> + '<b>' + username + '</b> (' + framedip + ')?', function() {
      $.post('./radius/action.php', {
        action: 'coa_disconnect',
        username: username,
        framedip: framedip,
        nasip: nasip,
        acctsessionid: acctsessionid,
        session: acctSession
      }, function(res) {
        mikhmonAlert(res.ok ? 'success' : 'error', 'Disconnect RADIUS', res.message, function() {
          refreshLiveAccounting(true);
        });
      }, 'json');
    });
  }

  function deleteHistoryRow(radacctId, username) {
    mikhmonConfirmDelete(<?= json_encode(rad_t('Yakin ingin menghapus riwayat sesi user ', 'Are you sure you want to delete session history for user ')); ?> + '<b>' + username + '</b>?', function() {
      $.post('./radius/action.php', {
        action: 'delete_history',
        mode: 'single',
        radacctid: radacctId
      }, function(res) {
        mikhmonAlert(res.ok ? 'success' : 'error', <?= json_encode(rad_t('Hapus Riwayat', 'Delete History')); ?>, res.message, function() {
          refreshLiveAccounting(true);
        });
      }, 'json');
    });
  }

  function deleteAllHistory() {
    mikhmonConfirmDelete(<?= json_encode(rad_t(
      'Yakin ingin menghapus <b>semua riwayat sesi yang sudah selesai</b>?<br><span class="text-xs text-slate-400">Sesi yang masih Online tidak akan dihapus.</span>',
      'Are you sure you want to delete <b>all finished session history</b>?<br><span class="text-xs text-slate-400">Currently Online sessions will not be deleted.</span>'
    )); ?>, function() {
      $.post('./radius/action.php', {
        action: 'delete_history',
        mode: 'all'
      }, function(res) {
        mikhmonAlert(res.ok ? 'success' : 'error', <?= json_encode(rad_t('Hapus Semua Riwayat', 'Clear History')); ?>, res.message, function() {
          refreshLiveAccounting(true);
        });
      }, 'json');
    });
  }
</script>

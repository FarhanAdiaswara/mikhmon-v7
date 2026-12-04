<?php
/*
 * MIKHMON V3 — FreeRADIUS Setup, 1-Click Ubuntu Installer & MikroTik Sync
 */
session_start();
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

include_once('./lib/radius_db.php');

$cfg = radius_load_config();
$svc = radius_check_service();
$dbConn = radius_connect($cfg);
$dbOk = $dbConn['ok'];

// Fetch MikroTik Hotspot Server Profiles & existing /radius entries
$hsProfiles = array();
$mtRadius = array();
if (isset($API)) {
  $hsProfiles = $API->comm('/ip/hotspot/profile/print');
  $mtRadius = $API->comm('/radius/print');
}

$appDir = $svc['is_linux'] ? dirname(__DIR__) : '/var/www/mikhmon-v7';
?>

<div class="space-y-4">
  <!-- Status Overview Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="box box-bordered">
      <div class="box-group">
        <div class="box-group-icon bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
          <i class="fa fa-linux"></i>
        </div>
        <div class="box-group-area">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Server OS</div>
          <div class="font-bold text-slate-800 dark:text-slate-100 mt-0.5"><?= htmlspecialchars($svc['os']); ?></div>
          <div class="text-xs text-slate-500 dark:text-slate-400">
            <?= $svc['is_linux'] ? ($svc['sudo_ready'] ? '<span class="text-emerald-500 font-medium">' . rad_t('1-Klik Installer Siap', '1-Click Installer Ready') . '</span>' : '<span class="text-amber-500 font-medium">' . rad_t('Perlu setup-sudoers.sh', 'Needs setup-sudoers.sh') . '</span>') : rad_t('Mode Remote DB', 'Remote DB Mode'); ?>
          </div>
        </div>
      </div>
    </div>

    <div class="box box-bordered">
      <div class="box-group">
        <div class="box-group-icon <?= $svc['active'] ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-500'; ?>">
          <i class="fa fa-shield"></i>
        </div>
        <div class="box-group-area">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">FreeRADIUS</div>
          <div class="font-bold mt-0.5 <?= $svc['active'] ? 'text-emerald-500' : 'text-slate-700 dark:text-slate-200'; ?>">
            <?= $svc['is_linux'] ? ($svc['active'] ? rad_t('Berjalan (Aktif)', 'Running (Active)') : ($svc['installed'] ? rad_t('Berhenti', 'Stopped') : rad_t('Belum Terinstall', 'Not Installed'))) : rad_t('Server Remote', 'Remote Server'); ?>
          </div>
          <div class="text-xs text-slate-500 dark:text-slate-400">Auth 1812 &middot; Acct 1813 &middot; CoA <?= (int)$cfg['coa_port']; ?></div>
        </div>
      </div>
    </div>

    <div class="box box-bordered">
      <div class="box-group">
        <div class="box-group-icon <?= $dbOk ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-500/15 text-amber-500'; ?>">
          <i class="fa fa-database"></i>
        </div>
        <div class="box-group-area">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Database RADIUS</div>
          <div class="font-bold mt-0.5 <?= $dbOk ? 'text-emerald-500' : 'text-amber-500'; ?>">
            <?= $dbOk ? rad_t('Terhubung', 'Connected') : rad_t('Belum Terhubung', 'Not Connected'); ?>
          </div>
          <div class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= htmlspecialchars($cfg['db_host'] . ' / ' . $cfg['db_name']); ?></div>
        </div>
      </div>
    </div>

    <div class="box box-bordered">
      <div class="box-group">
        <div class="box-group-icon bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400">
          <i class="fa fa-exchange"></i>
        </div>
        <div class="box-group-area">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">MikroTik RADIUS</div>
          <div class="font-bold text-slate-800 dark:text-slate-100 mt-0.5"><?= count($mtRadius); ?> Client<?= count($mtRadius) > 1 ? 's' : ''; ?></div>
          <div class="text-xs text-slate-500 dark:text-slate-400 truncate">Router: <?= htmlspecialchars($identity); ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Grid -->
  <div class="grid grid-cols-12 gap-4 items-start">
    <!-- Left: FreeRADIUS Service Status (if installed) OR 1-Click Ubuntu Installer -->
    <div class="col-span-12 lg:col-span-6 space-y-4">
      <?php if ($svc['is_linux'] && $svc['installed']) { ?>
        <div class="card mb-0">
          <div class="card-header">
            <h3><i class="fa fa-shield"></i> <?= rad_t('Status & Kontrol Service FreeRADIUS', 'FreeRADIUS Service Status & Controls'); ?></h3>
            <div class="flex items-center gap-1.5">
              <button type="button" onclick="radiusService('restart')" class="btn bg-primary"><i class="fa fa-refresh"></i> Restart</button>
              <?php if ($svc['active']) { ?>
                <button type="button" onclick="radiusService('stop')" class="btn bg-danger"><i class="fa fa-stop"></i> Stop</button>
              <?php } else { ?>
                <button type="button" onclick="radiusService('start')" class="btn bg-success"><i class="fa fa-play"></i> Start</button>
              <?php } ?>
            </div>
          </div>
          <div class="card-body space-y-4">
            <div class="rounded-xl p-4 border <?= $svc['active'] ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/70' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/70'; ?>">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg <?= $svc['active'] ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'; ?>">
                  <i class="fa <?= $svc['active'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                </div>
                <div>
                  <div class="text-sm font-bold <?= $svc['active'] ? 'text-emerald-800 dark:text-emerald-200' : 'text-amber-800 dark:text-amber-200'; ?>">
                    <?= $svc['active']
                      ? rad_t('FreeRADIUS Sudah Terinstall & Aktif', 'FreeRADIUS Installed & Running')
                      : rad_t('FreeRADIUS Terinstall (Sedang Berhenti)', 'FreeRADIUS Installed (Stopped)'); ?>
                  </div>
                  <div class="text-xs <?= $svc['active'] ? 'text-emerald-700/80 dark:text-emerald-300/80' : 'text-amber-700/80 dark:text-amber-300/80'; ?>">
                    <?= rad_t('Instalasi selesai — gunakan tombol Restart / Start / Stop di atas untuk mengelola service.', 'Installation complete — use Restart / Start / Stop buttons above to manage the service.'); ?>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div class="rounded-xl p-3 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold"><?= rad_t('Port Aktif', 'Active Ports'); ?></div>
                <div class="font-mono font-semibold text-slate-800 dark:text-slate-100 mt-1">UDP 1812 / 1813 / <?= (int)$cfg['coa_port']; ?></div>
              </div>
              <div class="rounded-xl p-3 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold"><?= rad_t('Cron Auto-Remove (1m)', 'Auto-Remove Cron (1m)'); ?></div>
                <div class="font-semibold mt-1 <?= !empty($svc['expire_cron']) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'; ?>">
                  <?= !empty($svc['expire_cron']) ? rad_t('Aktif (Tiap 1 Menit)', 'Active (Every 1 Minute)') : rad_t('Belum Aktif', 'Not Active'); ?>
                </div>
              </div>
            </div>

            <?php if (empty($svc['expire_cron'])) { ?>
              <div class="rounded-xl p-4 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                <div class="text-xs font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                  <i class="fa fa-clock-o text-amber-500"></i> <?= rad_t('Aktifkan Cron Auto-Remove & Sync Timezone', 'Enable Auto-Remove Cron & Timezone Sync'); ?>
                </div>
                <div class="flex items-center gap-2">
                  <code id="cmdExpireCron" class="flex-1 min-w-0 whitespace-nowrap px-3 py-2 rounded-lg bg-slate-950 text-amber-300 border border-slate-700/80 font-mono text-xs overflow-x-auto">sudo bash <?= htmlspecialchars(str_replace('\\', '/', $appDir)); ?>/scripts/setup-expire-cron.sh</code>
                  <button type="button" onclick="copyText('cmdExpireCron')" class="btn bg-secondary shrink-0 py-2" title="Copy"><i class="fa fa-copy"></i></button>
                </div>
              </div>
            <?php } ?>
          </div>
        </div>
      <?php } elseif (!$svc['is_linux'] && $dbOk) { ?>
        <div class="card mb-0">
          <div class="card-header">
            <h3><i class="fa fa-shield"></i> <?= rad_t('Server FreeRADIUS Remote', 'Remote FreeRADIUS Server'); ?></h3>
          </div>
          <div class="card-body space-y-3">
            <div class="rounded-xl p-4 border bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/70">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-lg">
                  <i class="fa fa-check-circle"></i>
                </div>
                <div>
                  <div class="text-sm font-bold text-emerald-800 dark:text-emerald-200"><?= rad_t('Terhubung ke Server FreeRADIUS Remote', 'Connected to Remote FreeRADIUS Server'); ?></div>
                  <div class="text-xs text-emerald-700/80 dark:text-emerald-300/80">
                    <?= htmlspecialchars($cfg['db_host'] . ':' . $cfg['db_port'] . ' / ' . $cfg['db_name']); ?>
                  </div>
                </div>
              </div>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              <?= rad_t('Database FreeRADIUS sudah terhubung. Anda dapat langsung mengelola NAS, Profil, Pengguna, dan Accounting dari menu RADIUS.', 'FreeRADIUS database is connected. You can directly manage NAS, Profiles, Users, and Accounting from the RADIUS menu.'); ?>
            </p>
          </div>
        </div>
      <?php } else { ?>
        <div class="card mb-0">
          <div class="card-header">
            <h3><i class="fa fa-download"></i> <?= rad_t('1-Klik Install FreeRADIUS (Ubuntu Server)', '1-Click FreeRADIUS Installer (Ubuntu Server)'); ?></h3>
          </div>
          <div class="card-body space-y-4">
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
              <?= rad_t(
                'Otomatis menginstall <b>FreeRADIUS 3</b>, <b>MariaDB</b>, modul <code>freeradius-mysql</code>, <code>radclient</code> (CoA), mengimport schema database, mengaktifkan modul SQL, dan membuka port UDP <code>1812/1813/3799</code> pada Ubuntu 20.04 / 22.04 / 24.04.',
                'Automatically installs <b>FreeRADIUS 3</b>, <b>MariaDB</b>, <code>freeradius-mysql</code>, <code>radclient</code> (CoA), imports database schema, enables SQL module, and opens UDP ports <code>1812/1813/3799</code> on Ubuntu 20.04 / 22.04 / 24.04.'
              ); ?>
            </p>

            <form id="formInstallRadius" class="space-y-3" onsubmit="return runInstallRadius(event)">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Nama Database', 'Database Name'); ?></label>
                  <input type="text" name="db_name" class="form-control" value="<?= htmlspecialchars($cfg['db_name']); ?>" required>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('User Database', 'Database User'); ?></label>
                  <input type="text" name="db_user" class="form-control" value="<?= htmlspecialchars($cfg['db_user']); ?>" required>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Password Database', 'Database Password'); ?></label>
                  <input type="text" name="db_pass" class="form-control" value="<?= htmlspecialchars($cfg['db_pass'] ?: 'MikhmonRad2026!'); ?>" required>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Default Secret RADIUS', 'Default RADIUS Secret'); ?></label>
                  <input type="text" name="secret" class="form-control" value="<?= htmlspecialchars($cfg['default_secret']); ?>" required>
                </div>
              </div>

              <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" name="allow_remote_db" value="1" class="rounded border-slate-400">
                <span><?= rad_t('Izinkan akses Remote MySQL (port 3306) agar bisa dikelola dari Mikhmon di PC/server lain', 'Allow Remote MySQL access (port 3306) so it can be managed from Mikhmon on another PC/server'); ?></span>
              </label>

              <div class="flex flex-wrap items-center gap-2 pt-1">
                <button type="submit" id="btnInstallRadius" class="btn bg-primary px-4 py-2" <?= !$svc['is_linux'] ? 'title="' . rad_t('Jalankan di server Ubuntu', 'Run on Ubuntu server') . '"' : ''; ?>>
                  <i class="fa fa-bolt"></i> <?= rad_t('Install FreeRADIUS Sekarang', 'Install FreeRADIUS Now'); ?>
                </button>
                <span id="installSpinner" class="hidden text-xs text-indigo-500 font-medium">
                  <i class="fa fa-circle-o-notch fa-spin mr-1"></i> <?= rad_t('Sedang menginstall (1-3 menit)...', 'Installing (1-3 minutes)...'); ?>
                </span>
              </div>
            </form>

            <!-- Terminal Output Box -->
            <div id="installLogWrap" class="hidden">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1"><?= rad_t('Log Instalasi', 'Installation Log'); ?></div>
              <pre id="installLog" class="w-full max-h-60 overflow-auto rounded-xl p-3 bg-slate-950 text-emerald-400 border border-slate-800 font-mono text-[11px] leading-relaxed whitespace-pre-wrap"></pre>
            </div>

            <!-- CLI Setup Instructions (Ubuntu) -->
            <div class="rounded-xl p-4 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2.5">
              <div class="text-xs font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                <i class="fa fa-terminal text-indigo-500 dark:text-indigo-400"></i> <?= rad_t('Perintah Persiapan di Ubuntu Server', 'Ubuntu Server Preparation Commands'); ?>
              </div>
              <p class="text-xs text-slate-600 dark:text-slate-300">
                <?= rad_t(
                  'Agar tombol <b>Install FreeRADIUS Sekarang</b> bisa jalan langsung dari web, jalankan sekali di SSH Ubuntu:',
                  'To enable the <b>Install FreeRADIUS Now</b> button from Web UI, run once in Ubuntu SSH:'
                ); ?>
              </p>
              <div class="flex items-center gap-2">
                <code id="cmdSudoers" class="flex-1 min-w-0 whitespace-nowrap px-3 py-2 rounded-lg bg-slate-950 text-sky-400 border border-slate-700/80 font-mono text-xs overflow-x-auto">sudo bash <?= htmlspecialchars(str_replace('\\', '/', $appDir)); ?>/scripts/setup-sudoers.sh</code>
                <button type="button" onclick="copyText('cmdSudoers')" class="btn bg-secondary shrink-0 py-2" title="Copy"><i class="fa fa-copy"></i></button>
              </div>
              <p class="text-xs text-slate-600 dark:text-slate-300 pt-1">
                <?= rad_t('Atau install langsung lewat terminal Ubuntu tanpa web:', 'Or install directly via Ubuntu terminal without web:'); ?>
              </p>
              <div class="flex items-center gap-2">
                <code id="cmdInstall" class="flex-1 min-w-0 whitespace-nowrap px-3 py-2 rounded-lg bg-slate-950 text-emerald-400 border border-slate-700/80 font-mono text-xs overflow-x-auto">sudo bash scripts/install-radius.sh --db-pass=MikhmonRad2026! --secret=<?= htmlspecialchars($cfg['default_secret']); ?> --allow-remote-db=1</code>
                <button type="button" onclick="copyText('cmdInstall')" class="btn bg-secondary shrink-0 py-2" title="Copy"><i class="fa fa-copy"></i></button>
              </div>
            </div>
          </div>
        </div>
      <?php } ?>
    </div>

    <!-- Right: Database Connection + Auto-Sync MikroTik -->
    <div class="col-span-12 lg:col-span-6 space-y-4">
      <!-- Database Connection Card -->
      <div class="card mb-0">
        <div class="card-header">
          <h3><i class="fa fa-database"></i> <?= rad_t('Koneksi Database FreeRADIUS (Lokal / Remote)', 'FreeRADIUS Database Connection (Local / Remote)'); ?></h3>
        </div>
        <div class="card-body">
          <form id="formRadiusDb" class="space-y-3" onsubmit="return saveRadiusConfig(event, 'save_config')">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">DB Host / IP Ubuntu</label>
                <input type="text" name="db_host" class="form-control" value="<?= htmlspecialchars($cfg['db_host']); ?>" placeholder="<?= rad_t('127.0.0.1 atau IP Ubuntu', '127.0.0.1 or Ubuntu IP'); ?>" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">DB Port</label>
                <input type="number" name="db_port" class="form-control" value="<?= (int)$cfg['db_port']; ?>" required>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">DB Name</label>
                <input type="text" name="db_name" class="form-control" value="<?= htmlspecialchars($cfg['db_name']); ?>" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">DB Username</label>
                <input type="text" name="db_user" class="form-control" value="<?= htmlspecialchars($cfg['db_user']); ?>" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">DB Password</label>
                <input type="password" name="db_pass" class="form-control" value="<?= htmlspecialchars($cfg['db_pass']); ?>">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('IP Server RADIUS', 'RADIUS Server IP'); ?></label>
                <input type="text" name="radius_ip" id="syncRadiusIp" class="form-control" value="<?= htmlspecialchars($cfg['radius_ip']); ?>" placeholder="<?= rad_t('IP Ubuntu untuk MikroTik', 'Ubuntu IP for MikroTik'); ?>" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Default Secret</label>
                <input type="text" name="default_secret" id="syncSecret" class="form-control" value="<?= htmlspecialchars($cfg['default_secret']); ?>" required>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">CoA Port</label>
                <input type="number" name="coa_port" id="syncCoaPort" class="form-control" value="<?= (int)$cfg['coa_port']; ?>" required>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
              <button type="submit" class="btn bg-primary px-4 py-2"><i class="fa fa-save"></i> <?= rad_t('Simpan & Konek', 'Save & Connect'); ?></button>
              <button type="button" onclick="saveRadiusConfig(event, 'test_db')" class="btn bg-secondary px-4 py-2"><i class="fa fa-plug"></i> <?= rad_t('Test Koneksi', 'Test Connection'); ?></button>
            </div>
          </form>
        </div>
      </div>

      <!-- Auto-Sync MikroTik Card -->
      <div class="card mb-0">
        <div class="card-header">
          <h3><i class="fa fa-magic"></i> <?= rad_t('Auto-Config RADIUS di MikroTik', 'Auto-Config RADIUS on MikroTik'); ?> (<?= htmlspecialchars($identity); ?>)</h3>
        </div>
        <div class="card-body space-y-3">
          <p class="text-xs text-slate-500 dark:text-slate-400">
            <?= rad_t(
              'Otomatis menambahkan entry <code>/radius</code> (Hotspot, port 1812/1813), mengaktifkan <code>/radius incoming</code> (CoA), mengaktifkan <code>use-radius=yes</code> + accounting 1 menit pada Hotspot Server Profile, dan mendaftarkan router ke tabel <code>nas</code> FreeRADIUS.',
              'Automatically adds <code>/radius</code> entry (Hotspot, ports 1812/1813), enables <code>/radius incoming</code> (CoA), enables <code>use-radius=yes</code> + 1m accounting on Hotspot Server Profile, and registers this router in FreeRADIUS <code>nas</code> table.'
            ); ?>
          </p>

          <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1"><?= rad_t('Pilih Hotspot Server Profile', 'Select Hotspot Server Profile'); ?></label>
            <select id="hsProfileId" class="form-control">
              <option value=""><?= rad_t('-- Hanya tambah /radius (tanpa ubah Server Profile) --', '-- Only add /radius (do not modify Server Profile) --'); ?></option>
              <?php foreach ($hsProfiles as $hp) {
                $useRad = (isset($hp['use-radius']) && $hp['use-radius'] === 'true') ? ' [RADIUS ON]' : '';
                echo '<option value="' . htmlspecialchars($hp['.id']) . '">' . htmlspecialchars($hp['name'] . $useRad) . '</option>';
              } ?>
            </select>
          </div>

          <button type="button" onclick="syncMikrotikRadius()" class="btn bg-success px-4 py-2">
            <i class="fa fa-exchange"></i> <?= rad_t('Sync RADIUS ke MikroTik Sekarang', 'Sync RADIUS to MikroTik Now'); ?>
          </button>

          <?php if (count($mtRadius) > 0) { ?>
            <div class="overflow box-bordered mt-2">
              <table class="table table-sm table-hover text-nowrap">
                <thead>
                  <tr>
                    <th>Address</th>
                    <th>Service</th>
                    <th>Auth / Acct</th>
                    <th>Comment</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($mtRadius as $r) { ?>
                    <tr>
                      <td class="font-mono"><?= htmlspecialchars($r['address']); ?></td>
                      <td><?= htmlspecialchars($r['service']); ?></td>
                      <td><?= htmlspecialchars(($r['authentication-port'] ?: '1812') . ' / ' . ($r['accounting-port'] ?: '1813')); ?></td>
                      <td><?= htmlspecialchars(isset($r['comment']) ? $r['comment'] : '-'); ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  function copyText(id) {
    var txt = document.getElementById(id).innerText;
    if (navigator.clipboard) {
      navigator.clipboard.writeText(txt).then(function() {
        mikhmonAlert('info', <?= json_encode(rad_t('Tersalin', 'Copied')); ?>, <?= json_encode(rad_t('Perintah berhasil disalin ke clipboard.', 'Command copied to clipboard.')); ?>);
      });
    }
  }

  function runInstallRadius(e) {
    e.preventDefault();
    var form = document.getElementById('formInstallRadius');
    mikhmonAlert('confirm', 'Install FreeRADIUS', <?= json_encode(rad_t('Mulai install FreeRADIUS & MariaDB di server Ubuntu sekarang? Proses memakan waktu 1-3 menit.', 'Start installing FreeRADIUS & MariaDB on Ubuntu server now? This takes 1-3 minutes.')); ?>, function(ok) {
      if (!ok) return;
      var btn = document.getElementById('btnInstallRadius');
      var spin = document.getElementById('installSpinner');
      btn.disabled = true;
      spin.classList.remove('hidden');

      var data = $(form).serialize() + '&action=install_radius';
      $.ajax({
        url: './radius/action.php',
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
          btn.disabled = false;
          spin.classList.add('hidden');
          if (res.output) {
            document.getElementById('installLogWrap').classList.remove('hidden');
            document.getElementById('installLog').textContent = res.output;
          }
          mikhmonAlert(res.ok ? 'success' : 'error', res.ok ? <?= json_encode(rad_t('Instalasi Berhasil', 'Installation Succeeded')); ?> : <?= json_encode(rad_t('Instalasi Gagal', 'Installation Failed')); ?>, res.message, function() {
            if (res.ok) location.reload();
          });
        },
        error: function(xhr) {
          btn.disabled = false;
          spin.classList.add('hidden');
          mikhmonAlert('error', 'Error', <?= json_encode(rad_t('Request gagal', 'Request failed')); ?> + ' (' + xhr.status + ').');
        }
      });
    });
    return false;
  }

  function radiusService(op) {
    $.post('./radius/action.php', { action: 'service', op: op }, function(res) {
      mikhmonAlert(res.ok ? 'success' : 'error', 'FreeRADIUS Service', res.message, function() {
        if (res.ok) location.reload();
      });
    }, 'json');
  }

  function saveRadiusConfig(e, actionName) {
    if (e) e.preventDefault();
    var data = $('#formRadiusDb').serialize() + '&action=' + actionName;
    $.post('./radius/action.php', data, function(res) {
      mikhmonAlert(res.ok ? 'success' : 'error', actionName === 'save_config' ? <?= json_encode(rad_t('Konfigurasi RADIUS', 'RADIUS Configuration')); ?> : <?= json_encode(rad_t('Test Koneksi', 'Test Connection')); ?>, res.message, function() {
        if (res.ok && actionName === 'save_config') location.reload();
      });
    }, 'json');
    return false;
  }

  function syncMikrotikRadius() {
    var payload = {
      action: 'sync_mikrotik',
      session: '<?= htmlspecialchars($session); ?>',
      hs_profile_id: document.getElementById('hsProfileId').value,
      radius_ip: document.getElementById('syncRadiusIp').value,
      secret: document.getElementById('syncSecret').value,
      coa_port: document.getElementById('syncCoaPort').value
    };
    mikhmonAlert('confirm', <?= json_encode(rad_t('Sync ke MikroTik', 'Sync to MikroTik')); ?>, <?= json_encode(rad_t('Tambahkan konfigurasi RADIUS ke MikroTik ', 'Add RADIUS configuration to MikroTik ')); ?> + '<b><?= htmlspecialchars($identity); ?></b>?', function(ok) {
      if (!ok) return;
      $.post('./radius/action.php', payload, function(res) {
        mikhmonAlert(res.ok ? 'success' : 'error', 'Sync MikroTik', res.message, function() {
          if (res.ok) location.reload();
        });
      }, 'json');
    });
  }
</script>

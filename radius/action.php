<?php
/*
 * MIKHMON V3 — FreeRADIUS AJAX Controller
 * Actions: install_radius, service, save_config, test_db, sync_mikrotik, coa_disconnect
 */
session_start();
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION["mikhmon"])) {
  http_response_code(401);
  echo json_encode(array('ok' => false, 'message' => 'Unauthorized'));
  exit;
}

include_once('../lib/radius_db.php');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

function json_out($ok, $message, $extra = array())
{
  echo json_encode(array_merge(array('ok' => (bool)$ok, 'message' => $message), $extra));
  exit;
}

if ($action === 'install_radius') {
  if (!radius_is_linux()) {
    json_out(false, rad_t(
      'Auto-installer 1-klik hanya bisa dijalankan di server Linux Ubuntu. Di Windows/Laragon, install FreeRADIUS di server Ubuntu lalu koneksikan database remote di form Koneksi Database.',
      '1-click auto-installer only runs on Ubuntu Linux server. On Windows/Laragon, install FreeRADIUS on Ubuntu and connect remotely via the Database Connection form.'
    ));
  }

  $svc = radius_check_service();
  if ($svc['installed']) {
    json_out(false, rad_t('FreeRADIUS sudah terinstall di server ini.', 'FreeRADIUS is already installed on this server.'));
  }
  if (!$svc['sudo_ready']) {
    $appDir = dirname(__DIR__);
    json_out(false, rad_t(
      'Akses sudo terbatas belum dipasang untuk user web server. Jalankan sekali di terminal Ubuntu: sudo bash ' . $appDir . '/scripts/setup-sudoers.sh',
      'Scoped sudo permission is not configured yet for the web server user. Run once in Ubuntu terminal: sudo bash ' . $appDir . '/scripts/setup-sudoers.sh'
    ));
  }

  $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', isset($_POST['db_name']) ? $_POST['db_name'] : 'radius');
  $dbUser = preg_replace('/[^a-zA-Z0-9_]/', '', isset($_POST['db_user']) ? $_POST['db_user'] : 'radius');
  $dbPass = isset($_POST['db_pass']) ? trim($_POST['db_pass']) : '';
  $secret = isset($_POST['secret']) ? trim($_POST['secret']) : 'mikhmon123';
  $remote = (!empty($_POST['allow_remote_db']) && $_POST['allow_remote_db'] === '1') ? '1' : '0';

  if ($dbName === '' || $dbUser === '' || strlen($dbPass) < 4) {
    json_out(false, rad_t('Nama database, user database, dan password (minimal 4 karakter) wajib diisi.', 'Database name, database user, and password (minimum 4 characters) are required.'));
  }

  $scriptPath = dirname(__DIR__) . '/scripts/install-radius.sh';
  if (!file_exists($scriptPath)) {
    json_out(false, rad_t('Script installer tidak ditemukan: ', 'Installer script not found: ') . $scriptPath);
  }

  @set_time_limit(300);
  $cmd = 'sudo -n /bin/bash ' . escapeshellarg($scriptPath)
    . ' ' . escapeshellarg('--db-name=' . $dbName)
    . ' ' . escapeshellarg('--db-user=' . $dbUser)
    . ' ' . escapeshellarg('--db-pass=' . $dbPass)
    . ' ' . escapeshellarg('--secret=' . $secret)
    . ' ' . escapeshellarg('--allow-remote-db=' . $remote)
    . ' 2>&1';

  $output = array();
  $exitCode = 1;
  @exec($cmd, $output, $exitCode);
  $logText = implode("\n", $output);

  if ($exitCode === 0) {
    json_out(true, rad_t('FreeRADIUS & MariaDB berhasil diinstall dan aktif!', 'FreeRADIUS & MariaDB installed and running!'), array('output' => $logText));
  } else {
    json_out(false, rad_t('Instalasi gagal (exit code ' . $exitCode . '). Lihat log output untuk detail.', 'Installation failed (exit code ' . $exitCode . '). Check log output for details.'), array('output' => $logText));
  }
}

if ($action === 'service') {
  if (!radius_is_linux()) {
    json_out(false, rad_t('Kontrol service FreeRADIUS hanya tersedia saat MIKHMON berjalan di Linux Ubuntu.', 'FreeRADIUS service control is only available when MIKHMON runs on Ubuntu Linux.'));
  }
  $op = isset($_POST['op']) ? trim($_POST['op']) : '';
  if (!in_array($op, array('start', 'stop', 'restart'), true)) {
    json_out(false, rad_t('Operasi service tidak valid.', 'Invalid service operation.'));
  }

  $out = array();
  $code = 1;
  @exec('sudo -n systemctl ' . $op . ' freeradius 2>&1', $out, $code);
  if ($code === 0) {
    json_out(true, rad_t('Service FreeRADIUS berhasil di-' . $op . '.', 'FreeRADIUS service ' . $op . ' succeeded.'), array('output' => implode("\n", $out)));
  } else {
    json_out(false, rad_t('Gagal menjalankan systemctl ' . $op . ' freeradius. Pastikan setup-sudoers.sh sudah dijalankan.', 'Failed to run systemctl ' . $op . ' freeradius. Make sure setup-sudoers.sh has been executed.'), array('output' => implode("\n", $out)));
  }
}

if ($action === 'test_db' || $action === 'save_config') {
  $cfg = array(
    'enabled'        => true,
    'db_host'        => isset($_POST['db_host']) ? trim($_POST['db_host']) : '127.0.0.1',
    'db_port'        => isset($_POST['db_port']) ? (int)$_POST['db_port'] : 3306,
    'db_name'        => isset($_POST['db_name']) ? trim($_POST['db_name']) : 'radius',
    'db_user'        => isset($_POST['db_user']) ? trim($_POST['db_user']) : 'radius',
    'db_pass'        => isset($_POST['db_pass']) ? (string)$_POST['db_pass'] : '',
    'radius_ip'      => isset($_POST['radius_ip']) ? trim($_POST['radius_ip']) : '127.0.0.1',
    'default_secret' => isset($_POST['default_secret']) ? trim($_POST['default_secret']) : 'mikhmon123',
    'coa_port'       => isset($_POST['coa_port']) ? (int)$_POST['coa_port'] : 3799,
  );

  $conn = radius_connect($cfg);
  if (!$conn['ok']) {
    json_out(false, rad_t('Koneksi database gagal: ', 'Database connection failed: ') . $conn['error']);
  }

  try {
    $pdo = $conn['pdo'];
    radius_ensure_meta_table($pdo);
    $tables = $pdo->query("SHOW TABLES LIKE 'radcheck'")->fetchAll();
    if (count($tables) === 0) {
      json_out(false, rad_t('Terhubung ke database, tetapi tabel FreeRADIUS (radcheck) belum ditemukan. Pastikan schema.sql sudah diimport.', 'Connected to database, but FreeRADIUS table (radcheck) was not found. Make sure schema.sql is imported.'));
    }
  } catch (Exception $e) {
    json_out(false, rad_t('Koneksi berhasil, namun gagal verifikasi tabel: ', 'Connected, but table verification failed: ') . $e->getMessage());
  }

  if ($action === 'save_config') {
    if (!radius_save_config($cfg)) {
      json_out(false, rad_t('Database OK, tetapi gagal menulis file include/radius_config.php (cek permission folder include/).', 'Database OK, but failed to write include/radius_config.php (check include/ folder permissions).'));
    }
    json_out(true, rad_t('Konfigurasi RADIUS disimpan dan koneksi database berhasil!', 'RADIUS configuration saved and database connected!'));
  }

  json_out(true, rad_t('Koneksi ke database FreeRADIUS (' . $cfg['db_host'] . '/' . $cfg['db_name'] . ') berhasil dan tabel siap!', 'Connected to FreeRADIUS database (' . $cfg['db_host'] . '/' . $cfg['db_name'] . ') and tables are ready!'));
}

if ($action === 'sync_mikrotik') {
  $session = isset($_POST['session']) ? trim($_POST['session']) : '';
  $hsProfileId = isset($_POST['hs_profile_id']) ? trim($_POST['hs_profile_id']) : '';
  $radiusIp = isset($_POST['radius_ip']) ? trim($_POST['radius_ip']) : '';
  $secret = isset($_POST['secret']) ? trim($_POST['secret']) : '';
  $coaPort = isset($_POST['coa_port']) ? (int)$_POST['coa_port'] : 3799;

  if ($session === '' || $radiusIp === '' || $secret === '') {
    json_out(false, rad_t('Session MikroTik, IP Server RADIUS, dan Shared Secret wajib diisi.', 'MikroTik session, RADIUS Server IP, and Shared Secret are required.'));
  }

  include('../include/config.php');
  include_once('../lib/routeros_api.class.php');

  if (!isset($data[$session])) {
    json_out(false, rad_t('Session MikroTik tidak ditemukan di config.php.', 'MikroTik session not found in config.php.'));
  }

  $iphost     = explode('!', $data[$session][1])[1];
  $userhost   = explode('@|@', $data[$session][2])[1];
  $passwdhost = explode('#|#', $data[$session][3])[1];

  $API = new RouterosAPI();
  $API->debug = false;
  if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
    json_out(false, rad_t('Gagal terhubung ke MikroTik API (', 'Failed to connect to MikroTik API (') . $iphost . ').');
  }

  // 1. Add or update /radius entry
  $existing = $API->comm('/radius/print', array('?address' => $radiusIp));
  if (count($existing) > 0) {
    $API->comm('/radius/set', array(
      '.id'                 => $existing[0]['.id'],
      'service'             => 'hotspot',
      'secret'              => $secret,
      'authentication-port' => '1812',
      'accounting-port'     => '1813',
      'timeout'             => '3000ms',
      'comment'             => 'Mikhmon-RADIUS',
    ));
  } else {
    $API->comm('/radius/add', array(
      'service'             => 'hotspot',
      'address'             => $radiusIp,
      'secret'              => $secret,
      'authentication-port' => '1812',
      'accounting-port'     => '1813',
      'timeout'             => '3000ms',
      'comment'             => 'Mikhmon-RADIUS',
    ));
  }

  // 2. Enable CoA Incoming
  $API->comm('/radius/incoming/set', array(
    'accept' => 'yes',
    'port'   => (string)$coaPort,
  ));

  // 3. Enable use-radius + accounting + 1m interim update on selected Hotspot Server Profile
  if ($hsProfileId !== '') {
    $API->comm('/ip/hotspot/profile/set', array(
      '.id'                   => $hsProfileId,
      'use-radius'            => 'yes',
      'radius-accounting'     => 'yes',
      'radius-interim-update' => '1m',
    ));
  }

  $API->disconnect();

  // 4. Register MikroTik IP in FreeRADIUS nas table if DB connected
  $nasNote = '';
  $conn = radius_connect();
  if ($conn['ok']) {
    try {
      $pdo = $conn['pdo'];
      $routerIpClean = explode(':', $iphost)[0];
      $chk = $pdo->prepare('SELECT id FROM nas WHERE nasname = ?');
      $chk->execute(array($routerIpClean));
      $row = $chk->fetch();
      if ($row) {
        $upd = $pdo->prepare('UPDATE nas SET shortname = ?, secret = ?, ports = ?, description = ? WHERE id = ?');
        $upd->execute(array($session, $secret, $coaPort, 'MikroTik ' . $session, $row['id']));
      } else {
        $ins = $pdo->prepare('INSERT INTO nas (nasname, shortname, type, ports, secret, description) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute(array($routerIpClean, $session, 'other', $coaPort, $secret, 'MikroTik ' . $session));
      }
      if (radius_is_linux()) {
        @exec('sudo -n systemctl restart freeradius 2>/dev/null');
      }
      $nasNote = rad_t(' & NAS (' . $routerIpClean . ') terdaftar di FreeRADIUS.', ' & NAS (' . $routerIpClean . ') registered in FreeRADIUS.');
    } catch (Exception $e) {
      $nasNote = ' (' . rad_t('catatan NAS', 'NAS note') . ': ' . $e->getMessage() . ')';
    }
  }

  json_out(true, rad_t('RADIUS MikroTik berhasil disinkronkan (IP: ' . $radiusIp . ', CoA: ' . $coaPort . ')', 'MikroTik RADIUS synced successfully (IP: ' . $radiusIp . ', CoA: ' . $coaPort . ')') . $nasNote);
}

if ($action === 'coa_disconnect') {
  $username  = isset($_POST['username']) ? trim($_POST['username']) : '';
  $framedIp  = isset($_POST['framedip']) ? trim($_POST['framedip']) : '';
  $nasIp     = isset($_POST['nasip']) ? trim($_POST['nasip']) : '';
  $acctSess  = isset($_POST['acctsessionid']) ? trim($_POST['acctsessionid']) : '';
  $session   = isset($_POST['session']) ? trim($_POST['session']) : '';

  if ($username === '') {
    json_out(false, 'Username tidak valid.');
  }

  $cfg = radius_load_config();
  $coaSent = false;
  $details = array();

  // Method 1: CoA radclient on Ubuntu
  if (radius_is_linux() && $nasIp !== '' && trim((string)@shell_exec('which radclient 2>/dev/null')) !== '') {
    $secret = $cfg['default_secret'];
    $coaPort = (int)$cfg['coa_port'];
    $conn = radius_connect();
    if ($conn['ok']) {
      $st = $conn['pdo']->prepare('SELECT secret, ports FROM nas WHERE nasname = ? LIMIT 1');
      $st->execute(array($nasIp));
      $nasRow = $st->fetch();
      if ($nasRow) {
        if (!empty($nasRow['secret'])) $secret = $nasRow['secret'];
        if (!empty($nasRow['ports'])) $coaPort = (int)$nasRow['ports'];
      }
    }
    $attrs = 'User-Name=' . $username;
    if ($framedIp !== '') $attrs .= ',Framed-IP-Address=' . $framedIp;
    if ($acctSess !== '') $attrs .= ',Acct-Session-Id=' . $acctSess;

    $cmd = 'echo ' . escapeshellarg($attrs) . ' | sudo -n radclient -x ' . escapeshellarg($nasIp . ':' . $coaPort) . ' disconnect ' . escapeshellarg($secret) . ' 2>&1';
    $out = array();
    $code = 1;
    @exec($cmd, $out, $code);
    if ($code === 0) {
      $coaSent = true;
      $details[] = 'CoA Disconnect-ACK diterima dari ' . $nasIp;
    }
  }

  // Method 2: Kick active session directly via MikroTik API (works on Windows/Laragon too!)
  if ($session !== '') {
    include('../include/config.php');
    include_once('../lib/routeros_api.class.php');
    if (isset($data[$session])) {
      $iphost     = explode('!', $data[$session][1])[1];
      $userhost   = explode('@|@', $data[$session][2])[1];
      $passwdhost = explode('#|#', $data[$session][3])[1];
      $API = new RouterosAPI();
      $API->debug = false;
      if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
        $act = $API->comm('/ip/hotspot/active/print', array('?user' => $username));
        foreach ($act as $item) {
          $API->comm('/ip/hotspot/active/remove', array('.id' => $item['.id']));
        }
        $API->disconnect();
        if (count($act) > 0) {
          $coaSent = true;
          $details[] = 'Sesi aktif di MikroTik berhasil diputus (' . count($act) . ')';
        }
      }
    }
  }

  // Close stale radacct entry if still open
  $conn = radius_connect();
  if ($conn['ok'] && $acctSess !== '') {
    try {
      $upd = $conn['pdo']->prepare("UPDATE radacct SET acctstoptime = NOW(), acctterminatecause = 'Admin-Reset' WHERE acctsessionid = ? AND acctstoptime IS NULL");
      $upd->execute(array($acctSess));
    } catch (Exception $e) {
    }
  }

  if ($coaSent) {
    json_out(true, rad_t('User ' . $username . ' berhasil diputus. ', 'User ' . $username . ' disconnected. ') . implode('; ', $details));
  } else {
    json_out(true, rad_t('Sesi ' . $username . ' ditandai selesai di accounting (tidak ditemukan sesi aktif di router).', 'Session ' . $username . ' marked closed in accounting (no active session found on router).'));
  }
}

if ($action === 'live_accounting') {
  $session = isset($_POST['session']) ? trim($_POST['session']) : '';
  $view    = (isset($_POST['view']) && $_POST['view'] === 'history') ? 'history' : 'active';

  $conn = radius_connect();
  if (!$conn['ok']) {
    json_out(false, $conn['error']);
  }

  $API = null;
  if ($session !== '') {
    include('../include/config.php');
    include_once('../lib/routeros_api.class.php');
    if (isset($data[$session])) {
      $iphost     = explode('!', $data[$session][1])[1];
      $userhost   = explode('@|@', $data[$session][2])[1];
      $passwdhost = explode('#|#', $data[$session][3])[1];
      $tmpApi = new RouterosAPI();
      $tmpApi->debug = false;
      if ($tmpApi->connect($iphost, $userhost, decrypt($passwdhost))) {
        $API = $tmpApi;
      }
    }
  }

  try {
    $dataAcct = radius_fetch_accounting($conn['pdo'], $API, $view);
    if ($API !== null) {
      $API->disconnect();
    }

    $outRows = array();
    foreach ($dataAcct['rows'] as $r) {
      $outRows[] = array(
        'radacctid'          => (int)$r['radacctid'],
        'acctsessionid'      => (string)$r['acctsessionid'],
        'username'           => (string)$r['username'],
        'nasipaddress'       => (string)$r['nasipaddress'],
        'framedipaddress'    => (string)($r['framedipaddress'] ?: '-'),
        'callingstationid'   => (string)($r['callingstationid'] ?: '-'),
        'acctstarttime'      => (string)$r['acctstarttime'],
        'online'             => empty($r['acctstoptime']),
        'uptime_sec'         => (int)$r['live_uptime'],
        'uptime_text'        => radius_format_duration($r['live_uptime']),
        'upload_text'        => radius_format_bytes($r['live_upload']),
        'download_text'      => radius_format_bytes($r['live_download']),
        'terminate_cause'    => (string)($r['acctterminatecause'] ?: 'Stopped'),
      );
    }

    json_out(true, 'OK', array(
      'activeCount'       => $dataAcct['activeCount'],
      'todayCount'        => $dataAcct['todayCount'],
      'totalTrafficText'  => radius_format_bytes($dataAcct['totalTraffic']),
      'rowCount'          => count($outRows),
      'rows'              => $outRows,
    ));
  } catch (Exception $e) {
    if ($API !== null) {
      $API->disconnect();
    }
    json_out(false, $e->getMessage());
  }
}

if ($action === 'delete_history') {
  $mode = isset($_POST['mode']) ? trim($_POST['mode']) : '';
  $radacctId = isset($_POST['radacctid']) ? (int)$_POST['radacctid'] : 0;

  $conn = radius_connect();
  if (!$conn['ok']) {
    json_out(false, $conn['error']);
  }

  try {
    $pdo = $conn['pdo'];
    if ($mode === 'single' && $radacctId > 0) {
      $st = $pdo->prepare('DELETE FROM radacct WHERE radacctid = ? AND acctstoptime IS NOT NULL');
      $st->execute(array($radacctId));
      if ($st->rowCount() > 0) {
        json_out(true, rad_t('Riwayat sesi berhasil dihapus.', 'Session history deleted.'));
      }
      json_out(false, rad_t('Riwayat tidak ditemukan atau sesi masih aktif (Online).', 'History not found or session is still Online.'));
    } elseif ($mode === 'all') {
      $st = $pdo->prepare('DELETE FROM radacct WHERE acctstoptime IS NOT NULL');
      $st->execute();
      $deleted = $st->rowCount();
      json_out(true, rad_t(
        'Berhasil menghapus ' . $deleted . ' riwayat sesi selesai (sesi Online tetap dipertahankan).',
        'Deleted ' . $deleted . ' finished session history records (Online sessions preserved).'
      ));
    }
    json_out(false, rad_t('Parameter hapus riwayat tidak valid.', 'Invalid delete history parameters.'));
  } catch (Exception $e) {
    json_out(false, rad_t('Gagal menghapus riwayat: ', 'Failed to delete history: ') . $e->getMessage());
  }
}

json_out(false, rad_t('Aksi tidak dikenal.', 'Unknown action.'));

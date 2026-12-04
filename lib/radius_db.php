<?php
/*
 * MIKHMON V3 — FreeRADIUS PDO Database Helper (Local Ubuntu & Remote MySQL/MariaDB)
 */
include_once(__DIR__ . '/radius_lang.php');

if (!function_exists('radius_config_path')) {
  function radius_config_path()
  {
    return dirname(__DIR__) . '/include/radius_config.php';
  }

  function radius_default_config()
  {
    return array(
      'enabled'        => false,
      'db_host'        => '127.0.0.1',
      'db_port'        => 3306,
      'db_name'        => 'radius',
      'db_user'        => 'radius',
      'db_pass'        => '',
      'radius_ip'      => '127.0.0.1',
      'default_secret' => 'mikhmon123',
      'coa_port'       => 3799,
    );
  }

  function radius_load_config()
  {
    $cfg = radius_default_config();
    $path = radius_config_path();
    if (file_exists($path)) {
      $radius_cfg = array();
      include $path;
      if (is_array($radius_cfg)) {
        $cfg = array_merge($cfg, $radius_cfg);
      }
    }
    return $cfg;
  }

  function radius_save_config($input)
  {
    $cfg = array_merge(radius_default_config(), $input);
    $cfg['enabled']        = !empty($cfg['enabled']);
    $cfg['db_host']        = trim((string)$cfg['db_host']);
    $cfg['db_port']        = max(1, (int)$cfg['db_port']);
    $cfg['db_name']        = trim((string)$cfg['db_name']);
    $cfg['db_user']        = trim((string)$cfg['db_user']);
    $cfg['db_pass']        = (string)$cfg['db_pass'];
    $cfg['radius_ip']      = trim((string)$cfg['radius_ip']);
    $cfg['default_secret'] = trim((string)$cfg['default_secret']);
    $cfg['coa_port']       = max(1, (int)$cfg['coa_port']);

    $php = "<?php\n";
    $php .= "if (substr(\$_SERVER[\"REQUEST_URI\"], -17) == \"radius_config.php\") {\n";
    $php .= "  header(\"Location:./\");\n  exit;\n}\n";
    $php .= "\$radius_cfg = " . var_export($cfg, true) . ";\n";

    return file_put_contents(radius_config_path(), $php) !== false;
  }

  /**
   * Connect to FreeRADIUS MySQL/MariaDB database via PDO.
   * Returns ['ok' => true, 'pdo' => PDO] or ['ok' => false, 'error' => string].
   */
  function radius_connect($overrideCfg = null)
  {
    if (!extension_loaded('pdo_mysql')) {
      return array('ok' => false, 'error' => rad_t('Ekstensi PHP pdo_mysql belum aktif.', 'PHP pdo_mysql extension is not enabled.'));
    }

    $cfg = is_array($overrideCfg) ? array_merge(radius_default_config(), $overrideCfg) : radius_load_config();
    if (empty($cfg['db_host']) || empty($cfg['db_name']) || empty($cfg['db_user'])) {
      return array('ok' => false, 'error' => rad_t('Konfigurasi database RADIUS belum diisi.', 'RADIUS database configuration is not set yet.'));
    }

    try {
      $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['db_host'],
        (int)$cfg['db_port'],
        $cfg['db_name']
      );
      $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 4,
      ));
      return array('ok' => true, 'pdo' => $pdo, 'config' => $cfg);
    } catch (Exception $e) {
      return array('ok' => false, 'error' => $e->getMessage());
    }
  }

  /**
   * Ensure custom metadata table mikhmon_profiles exists alongside FreeRADIUS tables.
   */
  function radius_ensure_meta_table($pdo)
  {
    $charset = 'utf8mb4';
    $collate = 'utf8mb4_unicode_ci';
    try {
      $colInfo = $pdo->query("
        SELECT CHARACTER_SET_NAME, COLLATION_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'radcheck' AND COLUMN_NAME = 'username'
        LIMIT 1
      ")->fetch();
      if ($colInfo && !empty($colInfo['CHARACTER_SET_NAME']) && !empty($colInfo['COLLATION_NAME'])) {
        $charset = preg_replace('/[^a-zA-Z0-9_]/', '', $colInfo['CHARACTER_SET_NAME']);
        $collate = preg_replace('/[^a-zA-Z0-9_]/', '', $colInfo['COLLATION_NAME']);
      }
    } catch (Exception $e) {
    }

    $pdo->exec("
      CREATE TABLE IF NOT EXISTS mikhmon_profiles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        groupname VARCHAR(64) NOT NULL UNIQUE,
        mikrotik_group VARCHAR(64) DEFAULT '',
        rate_limit VARCHAR(128) DEFAULT '',
        validity VARCHAR(32) DEFAULT '',
        expire_mode VARCHAR(16) DEFAULT 'rem',
        shared_users INT DEFAULT 1,
        price DECIMAL(12,2) DEFAULT 0,
        selling_price DECIMAL(12,2) DEFAULT 0,
        description VARCHAR(255) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collate}
    ");

    // Auto-migrate existing installations missing mikrotik_group or expire_mode columns
    $col = $pdo->query("SHOW COLUMNS FROM mikhmon_profiles LIKE 'mikrotik_group'")->fetchAll();
    if (count($col) === 0) {
      $pdo->exec("ALTER TABLE mikhmon_profiles ADD COLUMN mikrotik_group VARCHAR(64) DEFAULT '' AFTER groupname");
    }
    $colExp = $pdo->query("SHOW COLUMNS FROM mikhmon_profiles LIKE 'expire_mode'")->fetchAll();
    if (count($colExp) === 0) {
      $pdo->exec("ALTER TABLE mikhmon_profiles ADD COLUMN expire_mode VARCHAR(16) DEFAULT 'rem' AFTER validity");
    }

    // Companion table for RADIUS voucher batch comments & print mode
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS mikhmon_rad_vouchers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(64) NOT NULL UNIQUE,
        comment VARCHAR(128) DEFAULT '',
        mode VARCHAR(8) DEFAULT 'vc',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_comment (comment)
      ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collate}
    ");

    // Auto-align collations on existing tables to prevent MariaDB 1267 Illegal mix of collations
    try {
      foreach (array('mikhmon_profiles', 'mikhmon_rad_vouchers') as $tbl) {
        $tInfo = $pdo->query("SHOW TABLE STATUS LIKE '{$tbl}'")->fetch();
        if ($tInfo && !empty($tInfo['Collation']) && $tInfo['Collation'] !== $collate) {
          $pdo->exec("ALTER TABLE {$tbl} CONVERT TO CHARACTER SET {$charset} COLLATE {$collate}");
        }
      }
    } catch (Exception $e) {
    }
  }

  /**
   * Parse Mikhmon validity string (e.g. "30m", "2h", "1d", "7d", "1d12h") into seconds.
   */
  function radius_validity_to_seconds($str)
  {
    $str = strtolower(trim((string)$str));
    if ($str === '' || $str === '0') {
      return 0;
    }
    if (ctype_digit($str)) {
      return (int)$str;
    }
    // Support HH:MM:SS format
    if (preg_match('/^(\d+):(\d{1,2}):(\d{1,2})$/', $str, $hm)) {
      return ((int)$hm[1] * 3600) + ((int)$hm[2] * 60) + (int)$hm[3];
    }
    $total = 0;
    if (preg_match_all('/(\d+)\s*([wdhms])/', $str, $matches, PREG_SET_ORDER)) {
      foreach ($matches as $m) {
        $val = (int)$m[1];
        switch ($m[2]) {
          case 'w': $total += $val * 604800; break;
          case 'd': $total += $val * 86400; break;
          case 'h': $total += $val * 3600; break;
          case 'm': $total += $val * 60; break;
          case 's': $total += $val; break;
        }
      }
    }
    return $total;
  }

  function radius_format_duration($seconds)
  {
    $seconds = (int)$seconds;
    if ($seconds <= 0) return '0s';
    $d = floor($seconds / 86400);
    $h = floor(($seconds % 86400) / 3600);
    $m = floor(($seconds % 3600) / 60);
    $s = $seconds % 60;
    $out = array();
    if ($d > 0) $out[] = $d . 'd';
    if ($h > 0) $out[] = $h . 'h';
    if ($m > 0) $out[] = $m . 'm';
    if ($s > 0 || empty($out)) $out[] = $s . 's';
    return implode(' ', $out);
  }

  function radius_format_bytes($bytes)
  {
    $bytes = (float)$bytes;
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
      $bytes /= 1024;
      $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
  }

  function radius_is_linux()
  {
    return stripos(PHP_OS, 'Linux') !== false;
  }

  function radius_check_service()
  {
    if (!radius_is_linux()) {
      return array('os' => PHP_OS, 'is_linux' => false, 'installed' => false, 'active' => false, 'sudo_ready' => false, 'expire_cron' => false);
    }
    $activeOut = trim((string)@shell_exec('systemctl is-active freeradius 2>/dev/null'));
    if ($activeOut === '') {
      $activeOut = trim((string)@shell_exec('sudo -n systemctl is-active freeradius 2>/dev/null'));
    }
    $installed = file_exists('/usr/sbin/freeradius')
      || is_dir('/etc/freeradius')
      || file_exists('/etc/freeradius/3.0/radiusd.conf')
      || trim((string)@shell_exec('which freeradius 2>/dev/null')) !== ''
      || in_array($activeOut, array('active', 'inactive', 'failed'), true);
    $sudoCheck = trim((string)@shell_exec('sudo -n -l 2>/dev/null | grep -i "install-radius.sh"'));
    return array(
      'os'          => PHP_OS,
      'is_linux'    => true,
      'installed'   => $installed,
      'active'      => ($activeOut === 'active'),
      'sudo_ready'  => ($sudoCheck !== '' || (function_exists('posix_geteuid') && posix_geteuid() === 0)),
      'expire_cron' => file_exists('/etc/cron.d/mikhmon-radius-expire'),
    );
  }

  /**
   * Process FreeRADIUS wall-clock expiration & auto-remove for profiles with expire_mode = 'rem'.
   * - Sets FreeRADIUS `Expiration` check attribute on users who have logged in at least once
   *   so FreeRADIUS enforces exact wall-clock cutoff (first_login + validity) across reconnects.
   * - Removes expired users from radcheck, radreply, radusergroup, mikhmon_rad_vouchers
   *   (while preserving radacct history) and sends CoA Disconnect if still online.
   */
  function radius_process_expired_users($pdo, $runCoa = true)
  {
    $removedUsers = array();
    $markedCount  = 0;

    try {
      radius_ensure_meta_table($pdo);

      // Load profiles with expire_mode = 'rem' and non-empty validity
      $profRows = $pdo->query("SELECT groupname, validity, expire_mode FROM mikhmon_profiles WHERE expire_mode = 'rem' AND validity <> ''")->fetchAll();
      if (count($profRows) === 0) {
        return array('removed' => 0, 'marked' => 0, 'removed_users' => array());
      }

      $validSecByProf = array();
      foreach ($profRows as $pr) {
        $sec = radius_validity_to_seconds($pr['validity']);
        if ($sec > 0) {
          $validSecByProf[$pr['groupname']] = $sec;
        }
      }
      if (count($validSecByProf) === 0) {
        return array('removed' => 0, 'marked' => 0, 'removed_users' => array());
      }

      // Load current users + their group from FreeRADIUS tables (same collation)
      $userGroups = $pdo->query("
        SELECT rc.username, rug.groupname
        FROM radcheck rc
        INNER JOIN radusergroup rug ON rug.username = rc.username
        WHERE rc.attribute = 'Cleartext-Password'
      ")->fetchAll();
      if (count($userGroups) === 0) {
        return array('removed' => 0, 'marked' => 0, 'removed_users' => array());
      }

      // Load existing Expiration attributes
      $expAttrVal = array();
      foreach ($pdo->query("SELECT username, value FROM radcheck WHERE attribute = 'Expiration'")->fetchAll() as $er) {
        $expAttrVal[$er['username']] = $er['value'];
      }

      // Load voucher created_at timestamps independently (so old radacct history of reused usernames is ignored)
      $createdAtByUser = array();
      try {
        foreach ($pdo->query('SELECT username, created_at FROM mikhmon_rad_vouchers')->fetchAll() as $vr) {
          $createdAtByUser[$vr['username']] = $vr['created_at'];
        }
      } catch (Exception $e) {
      }

      // Preload NAS secrets if CoA might be needed on Linux
      $canCoa = $runCoa && radius_is_linux() && trim((string)@shell_exec('which radclient 2>/dev/null')) !== '';
      $nasMap = array();
      $cfg = null;
      if ($canCoa) {
        $cfg = radius_load_config();
        try {
          foreach ($pdo->query('SELECT nasname, secret, ports FROM nas')->fetchAll() as $nr) {
            $nasMap[$nr['nasname']] = $nr;
          }
        } catch (Exception $e) {
        }
      }

      $stAcctSince = $pdo->prepare("
        SELECT MIN(acctstarttime) AS first_login,
               TIMESTAMPDIFF(SECOND, MIN(acctstarttime), NOW()) AS elapsed_sec,
               MAX(CASE WHEN acctstoptime IS NULL THEN 1 ELSE 0 END) AS has_open
        FROM radacct
        WHERE username = ? AND acctstarttime IS NOT NULL AND acctstarttime >= TIMESTAMPADD(SECOND, -5, ?)
      ");
      $stAcctAny = $pdo->prepare("
        SELECT MIN(acctstarttime) AS first_login,
               TIMESTAMPDIFF(SECOND, MIN(acctstarttime), NOW()) AS elapsed_sec,
               MAX(CASE WHEN acctstoptime IS NULL THEN 1 ELSE 0 END) AS has_open
        FROM radacct
        WHERE username = ? AND acctstarttime IS NOT NULL
      ");
      $stExpStr = $pdo->prepare("SELECT DATE_FORMAT(TIMESTAMPADD(SECOND, ?, ?), '%d %b %Y %H:%i:%s')");
      $stInsExp = $pdo->prepare("INSERT INTO radcheck (username, attribute, op, value) VALUES (?, 'Expiration', ':=', ?)");
      $stUpdExp = $pdo->prepare("UPDATE radcheck SET value = ? WHERE username = ? AND attribute = 'Expiration'");
      $stOpen   = $pdo->prepare("SELECT acctsessionid, nasipaddress, framedipaddress FROM radacct WHERE username = ? AND acctstoptime IS NULL");
      $stClose  = $pdo->prepare("UPDATE radacct SET acctstoptime = NOW(), acctterminatecause = 'Session-Timeout' WHERE username = ? AND acctstoptime IS NULL");
      $stDelRC  = $pdo->prepare('DELETE FROM radcheck WHERE username = ?');
      $stDelRR  = $pdo->prepare('DELETE FROM radreply WHERE username = ?');
      $stDelRG  = $pdo->prepare('DELETE FROM radusergroup WHERE username = ?');
      $stDelMV  = $pdo->prepare('DELETE FROM mikhmon_rad_vouchers WHERE username = ?');

      $processed = array();
      foreach ($userGroups as $ug) {
        $uname = $ug['username'];
        $gname = $ug['groupname'];
        if (isset($processed[$uname])) continue;
        if (!isset($validSecByProf[$gname])) continue;

        $processed[$uname] = true;
        $validSec = $validSecByProf[$gname];

        if (!empty($createdAtByUser[$uname])) {
          $stAcctSince->execute(array($uname, $createdAtByUser[$uname]));
          $acct = $stAcctSince->fetch();
        } else {
          $stAcctAny->execute(array($uname));
          $acct = $stAcctAny->fetch();
        }

        if (!$acct || empty($acct['first_login'])) continue; // Belum pernah login sejak user dibuat

        $elapsed = (int)$acct['elapsed_sec'];

        if ($elapsed >= $validSec) {
          // User sudah melewati batas waktu (first_login + validity) -> CoA Disconnect + Hapus user!
          if ((int)$acct['has_open'] === 1) {
            if ($canCoa) {
              $stOpen->execute(array($uname));
              foreach ($stOpen->fetchAll() as $os) {
                $nasIp = trim((string)$os['nasipaddress']);
                if ($nasIp === '') continue;
                $secret  = isset($nasMap[$nasIp]['secret']) && $nasMap[$nasIp]['secret'] !== '' ? $nasMap[$nasIp]['secret'] : $cfg['default_secret'];
                $coaPort = isset($nasMap[$nasIp]['ports']) && (int)$nasMap[$nasIp]['ports'] > 0 ? (int)$nasMap[$nasIp]['ports'] : (int)$cfg['coa_port'];
                $attrs = 'User-Name=' . $uname;
                if (!empty($os['framedipaddress'])) $attrs .= ',Framed-IP-Address=' . $os['framedipaddress'];
                if (!empty($os['acctsessionid']))   $attrs .= ',Acct-Session-Id=' . $os['acctsessionid'];
                $isRoot = (function_exists('posix_geteuid') && posix_geteuid() === 0);
                $prefix = $isRoot ? '' : 'sudo -n ';
                @exec('echo ' . escapeshellarg($attrs) . ' | ' . $prefix . 'radclient -r 1 -t 2 ' . escapeshellarg($nasIp . ':' . $coaPort) . ' disconnect ' . escapeshellarg($secret) . ' >/dev/null 2>&1');
              }
            }
            $stClose->execute(array($uname));
          }

          $stDelRC->execute(array($uname));
          $stDelRR->execute(array($uname));
          $stDelRG->execute(array($uname));
          $stDelMV->execute(array($uname));
          $removedUsers[] = $uname;
        } else {
          // User sedang dalam masa aktif -> pasang/sinkronkan atribut Expiration di radcheck
          $stExpStr->execute(array($validSec, $acct['first_login']));
          $expStr = (string)$stExpStr->fetchColumn();
          if ($expStr !== '') {
            if (!isset($expAttrVal[$uname])) {
              $stInsExp->execute(array($uname, $expStr));
              $expAttrVal[$uname] = $expStr;
              $markedCount++;
            } elseif ($expAttrVal[$uname] !== $expStr) {
              $stUpdExp->execute(array($expStr, $uname));
              $expAttrVal[$uname] = $expStr;
              $markedCount++;
            }
          }
        }
      }
    } catch (Exception $e) {
    }

    return array(
      'removed'       => count($removedUsers),
      'marked'        => $markedCount,
      'removed_users' => $removedUsers,
    );
  }

  /**
   * Fetch RADIUS accounting summary & rows, enriched with live MikroTik /ip/hotspot/active
   * bytes-in (upload), bytes-out (download), and uptime when API is available.
   */
  function radius_fetch_accounting($pdo, $API = null, $view = 'active')
  {
    $activeCount = (int)$pdo->query('SELECT COUNT(*) FROM radacct WHERE acctstoptime IS NULL')->fetchColumn();
    $todayCount  = (int)$pdo->query('SELECT COUNT(*) FROM radacct WHERE DATE(acctstarttime) = CURDATE()')->fetchColumn();
    $trafficRow  = $pdo->query('SELECT COALESCE(SUM(COALESCE(acctinputoctets,0) + COALESCE(acctoutputoctets,0)), 0) AS total_bytes FROM radacct WHERE DATE(acctstarttime) = CURDATE()')->fetch();
    $totalTraffic = isset($trafficRow['total_bytes']) ? (float)$trafficRow['total_bytes'] : 0;

    if ($view === 'active') {
      $rows = $pdo->query('
        SELECT radacctid, acctsessionid, username, nasipaddress, framedipaddress, callingstationid,
               acctstarttime, acctstoptime, acctsessiontime,
               GREATEST(COALESCE(acctsessiontime, 0), COALESCE(TIMESTAMPDIFF(SECOND, acctstarttime, NOW()), 0)) AS calc_uptime,
               COALESCE(acctinputoctets, 0) AS acctinputoctets,
               COALESCE(acctoutputoctets, 0) AS acctoutputoctets,
               acctterminatecause
        FROM radacct
        WHERE acctstoptime IS NULL
        ORDER BY acctstarttime DESC LIMIT 200
      ')->fetchAll();
    } else {
      $rows = $pdo->query('
        SELECT radacctid, acctsessionid, username, nasipaddress, framedipaddress, callingstationid,
               acctstarttime, acctstoptime, acctsessiontime,
               CASE
                 WHEN acctstoptime IS NULL THEN GREATEST(COALESCE(acctsessiontime, 0), COALESCE(TIMESTAMPDIFF(SECOND, acctstarttime, NOW()), 0))
                 ELSE COALESCE(acctsessiontime, 0)
               END AS calc_uptime,
               COALESCE(acctinputoctets, 0) AS acctinputoctets,
               COALESCE(acctoutputoctets, 0) AS acctoutputoctets,
               acctterminatecause
        FROM radacct
        ORDER BY acctstarttime DESC LIMIT 200
      ')->fetchAll();
    }

    // Build live lookup map from MikroTik /ip/hotspot/active
    $mtByUserIp  = array();
    $mtByUserMac = array();
    $mtByUser    = array();
    if ($API !== null && is_object($API)) {
      try {
        $mtActive = $API->comm('/ip/hotspot/active/print');
        if (is_array($mtActive)) {
          foreach ($mtActive as $item) {
            if (empty($item['user'])) continue;
            $uKey   = strtolower(trim($item['user']));
            $ipKey  = isset($item['address']) ? trim($item['address']) : '';
            $macKey = isset($item['mac-address']) ? strtolower(trim($item['mac-address'])) : '';
            $entry  = array(
              'uptime_sec' => isset($item['uptime']) ? radius_validity_to_seconds($item['uptime']) : 0,
              'bytes_in'   => isset($item['bytes-in']) ? (float)$item['bytes-in'] : 0,
              'bytes_out'  => isset($item['bytes-out']) ? (float)$item['bytes-out'] : 0,
              'address'    => $ipKey,
              'mac'        => isset($item['mac-address']) ? trim($item['mac-address']) : '',
            );
            if ($ipKey !== '') $mtByUserIp[$uKey . '|' . $ipKey] = $entry;
            if ($macKey !== '') $mtByUserMac[$uKey . '|' . $macKey] = $entry;
            if (!isset($mtByUser[$uKey])) $mtByUser[$uKey] = $entry;
          }
        }
      } catch (Exception $e) {
      }
    }

    $liveTrafficDelta = 0;
    foreach ($rows as &$r) {
      $isOnline = empty($r['acctstoptime']);
      $dbUp     = (float)$r['acctinputoctets'];
      $dbDown   = (float)$r['acctoutputoctets'];
      $uptime   = (int)$r['calc_uptime'];
      $up       = $dbUp;
      $down     = $dbDown;

      if ($isOnline) {
        $uKey   = strtolower(trim($r['username']));
        $ipKey  = trim((string)$r['framedipaddress']);
        $macKey = strtolower(trim((string)$r['callingstationid']));
        $live   = null;
        if ($ipKey !== '' && isset($mtByUserIp[$uKey . '|' . $ipKey])) {
          $live = $mtByUserIp[$uKey . '|' . $ipKey];
        } elseif ($macKey !== '' && isset($mtByUserMac[$uKey . '|' . $macKey])) {
          $live = $mtByUserMac[$uKey . '|' . $macKey];
        } elseif (isset($mtByUser[$uKey])) {
          $live = $mtByUser[$uKey];
        }

        if ($live !== null) {
          if ($live['uptime_sec'] > 0) $uptime = $live['uptime_sec'];
          if ($live['bytes_in'] > $up) $up = $live['bytes_in'];
          if ($live['bytes_out'] > $down) $down = $live['bytes_out'];
          if (empty($r['framedipaddress']) && $live['address'] !== '') {
            $r['framedipaddress'] = $live['address'];
          }
          if (empty($r['callingstationid']) && $live['mac'] !== '') {
            $r['callingstationid'] = $live['mac'];
          }
          $liveTrafficDelta += max(0, $up - $dbUp) + max(0, $down - $dbDown);
        }
      }

      $r['live_uptime']   = max(0, $uptime);
      $r['live_upload']   = $up;
      $r['live_download'] = $down;
    }
    unset($r);

    return array(
      'activeCount'  => $activeCount,
      'todayCount'   => $todayCount,
      'totalTraffic' => $totalTraffic + $liveTrafficDelta,
      'rows'         => $rows,
    );
  }
}

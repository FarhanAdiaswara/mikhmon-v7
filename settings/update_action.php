<?php
/*
 * MIKHMON V3 — Web Auto-Update Checker & 1-Click Updater
 * Actions:
 *   GET/POST action=check      -> checks GitHub main vs local git HEAD (cached 5 min)
 *   POST     action=run_update -> executes scoped scripts/update-mikhmon.sh on Ubuntu
 */
session_start();
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION["mikhmon"])) {
  http_response_code(401);
  echo json_encode(array('ok' => false, 'message' => 'Unauthorized'));
  exit;
}

include_once('../lib/radius_lang.php');

$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'check';
$appDir = dirname(__DIR__);
$branch = 'main';
$ghRepo = 'FarhanAdiaswara/mikhmon-v7';

function upd_json($ok, $data = array())
{
  echo json_encode(array_merge(array('ok' => (bool)$ok), $data));
  exit;
}

function upd_is_linux()
{
  return stripos(PHP_OS, 'Linux') !== false;
}

function upd_get_local_head($appDir)
{
  $gitDir = $appDir . '/.git';
  if (!is_dir($gitDir)) {
    return '';
  }

  // Fast direct read from .git/HEAD without spawning git
  $headFile = $gitDir . '/HEAD';
  if (is_file($headFile)) {
    $head = trim((string)@file_get_contents($headFile));
    if (strpos($head, 'ref:') === 0) {
      $ref = trim(substr($head, 4));
      $refFile = $gitDir . '/' . $ref;
      if (is_file($refFile)) {
        $sha = trim((string)@file_get_contents($refFile));
        if (preg_match('/^[a-f0-9]{40}$/i', $sha)) {
          return strtolower($sha);
        }
      }
      // Fallback: packed-refs
      $packed = $gitDir . '/packed-refs';
      if (is_file($packed)) {
        foreach (@file($packed, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
          if ($line[0] === '#' || $line[0] === '^') continue;
          $parts = preg_split('/\s+/', trim($line));
          if (count($parts) >= 2 && $parts[1] === $ref && preg_match('/^[a-f0-9]{40}$/i', $parts[0])) {
            return strtolower($parts[0]);
          }
        }
      }
    } elseif (preg_match('/^[a-f0-9]{40}$/i', $head)) {
      return strtolower($head);
    }
  }

  if (upd_is_linux()) {
    $sha = trim((string)@shell_exec('git -C ' . escapeshellarg($appDir) . ' rev-parse HEAD 2>/dev/null'));
    if (preg_match('/^[a-f0-9]{40}$/i', $sha)) {
      return strtolower($sha);
    }
  }
  return '';
}

function upd_fetch_remote_head($appDir, $ghRepo, $branch)
{
  $remoteSha = '';
  $remoteMsg = '';
  $remoteDate = '';

  // Method 1: GitHub REST API (returns sha + commit message + date)
  $apiUrl = 'https://api.github.com/repos/' . $ghRepo . '/commits/' . rawurlencode($branch);
  $raw = '';
  if (function_exists('curl_init')) {
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
      'User-Agent: MIKHMON-V3-Updater',
      'Accept: application/vnd.github+json',
    ));
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && is_string($body)) {
      $raw = $body;
    }
  } elseif (ini_get('allow_url_fopen')) {
    $ctx = stream_context_create(array(
      'http' => array(
        'timeout' => 4,
        'header'  => "User-Agent: MIKHMON-V3-Updater\r\nAccept: application/vnd.github+json\r\n",
      ),
    ));
    $body = @file_get_contents($apiUrl, false, $ctx);
    if (is_string($body)) {
      $raw = $body;
    }
  }

  if ($raw !== '') {
    $j = @json_decode($raw, true);
    if (is_array($j) && !empty($j['sha']) && preg_match('/^[a-f0-9]{40}$/i', $j['sha'])) {
      $remoteSha = strtolower($j['sha']);
      if (!empty($j['commit']['message'])) {
        $lines = preg_split('/\r?\n/', trim($j['commit']['message']));
        $remoteMsg = $lines[0];
      }
      if (!empty($j['commit']['committer']['date'])) {
        $remoteDate = $j['commit']['committer']['date'];
      }
    }
  }

  // Method 2: Fallback git ls-remote (works on Linux even if API rate-limited)
  if ($remoteSha === '' && upd_is_linux() && is_dir($appDir . '/.git')) {
    $out = trim((string)@shell_exec('git -C ' . escapeshellarg($appDir) . ' ls-remote origin refs/heads/' . escapeshellarg($branch) . ' 2>/dev/null'));
    if (preg_match('/^([a-f0-9]{40})\s+/i', $out, $m)) {
      $remoteSha = strtolower($m[1]);
    }
  }

  return array(
    'sha'     => $remoteSha,
    'message' => $remoteMsg,
    'date'    => $remoteDate,
  );
}

function upd_can_web_update($appDir)
{
  if (!upd_is_linux() || !is_dir($appDir . '/.git')) {
    return false;
  }
  if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
    return true;
  }
  $sudoList = (string)@shell_exec('sudo -n -l 2>/dev/null');
  return (strpos($sudoList, 'update-mikhmon.sh') !== false || strpos($sudoList, 'mikhmon-update') !== false);
}

if ($action === 'check') {
  $force = (!empty($_REQUEST['force']) && $_REQUEST['force'] === '1');
  $cacheTtl = 300; // 5 minutes cache

  if (!$force && !empty($_SESSION['mikhmon_update_check']) && is_array($_SESSION['mikhmon_update_check'])) {
    $cached = $_SESSION['mikhmon_update_check'];
    if (isset($cached['checked_at']) && (time() - (int)$cached['checked_at']) < $cacheTtl) {
      upd_json(true, $cached);
    }
  }

  $localSha = upd_get_local_head($appDir);
  if ($localSha === '') {
    $res = array(
      'has_update'     => false,
      'checked_at'     => time(),
      'can_web_update' => false,
    );
    $_SESSION['mikhmon_update_check'] = $res;
    upd_json(true, $res);
  }

  $remote = upd_fetch_remote_head($appDir, $ghRepo, $branch);
  $remoteSha = $remote['sha'];
  $hasUpdate = false;

  if ($remoteSha !== '' && $remoteSha !== $localSha) {
    $hasUpdate = true;
    // If local branch is AHEAD of remote (e.g. dev machine before push), remoteSha is already an ancestor of HEAD -> no update
    if (upd_is_linux()) {
      $code = 1;
      @exec('git -C ' . escapeshellarg($appDir) . ' merge-base --is-ancestor ' . escapeshellarg($remoteSha) . ' HEAD 2>/dev/null', $dummy, $code);
      if ($code === 0) {
        $hasUpdate = false;
      }
    }
  }

  $res = array(
    'has_update'     => $hasUpdate,
    'local_sha'      => $localSha,
    'local_short'    => substr($localSha, 0, 7),
    'remote_sha'     => $remoteSha,
    'remote_short'   => $remoteSha !== '' ? substr($remoteSha, 0, 7) : '',
    'remote_msg'     => $remote['message'],
    'remote_date'    => $remote['date'],
    'is_linux'       => upd_is_linux(),
    'can_web_update' => upd_can_web_update($appDir),
    'setup_cmd'      => 'sudo bash ' . str_replace('\\', '/', $appDir) . '/scripts/setup-sudoers.sh',
    'checked_at'     => time(),
  );

  $_SESSION['mikhmon_update_check'] = $res;
  upd_json(true, $res);
}

if ($action === 'run_update') {
  if (!upd_is_linux()) {
    upd_json(false, array(
      'message' => rad_t(
        'Auto-update dari web hanya berjalan di server Linux Ubuntu. Di Windows/Laragon jalankan git pull dari terminal.',
        'Web auto-update only runs on Ubuntu Linux server. On Windows/Laragon, run git pull from terminal.'
      ),
    ));
  }

  if (!upd_can_web_update($appDir)) {
    $cmd = 'sudo bash ' . $appDir . '/scripts/setup-sudoers.sh';
    upd_json(false, array(
      'message' => rad_t(
        'Izin update dari web belum aktif. Jalankan sekali di SSH Ubuntu: <code>' . htmlspecialchars($cmd) . '</code>',
        'Web update permission is not active yet. Run once in Ubuntu SSH: <code>' . htmlspecialchars($cmd) . '</code>'
      ),
    ));
  }

  $updateScript = $appDir . '/scripts/update-mikhmon.sh';
  $isRoot = (function_exists('posix_geteuid') && posix_geteuid() === 0);
  $sudoPrefix = $isRoot ? '' : 'sudo -n ';

  $sudoList = (string)@shell_exec('sudo -n -l 2>/dev/null');
  if (file_exists($updateScript) && ($isRoot || strpos($sudoList, 'update-mikhmon.sh') !== false)) {
    $cmd = $sudoPrefix . '/bin/bash ' . escapeshellarg($updateScript) . ' 2>&1';
  } elseif (file_exists('/usr/local/bin/mikhmon-update') && ($isRoot || strpos($sudoList, 'mikhmon-update') !== false)) {
    $cmd = $sudoPrefix . '/usr/local/bin/mikhmon-update 2>&1';
  } else {
    upd_json(false, array(
      'message' => rad_t('Script updater tidak ditemukan.', 'Updater script not found.'),
    ));
  }

  @set_time_limit(180);
  $out = array();
  $exitCode = 1;
  @exec($cmd, $out, $exitCode);
  $logText = implode("\n", $out);

  unset($_SESSION['mikhmon_update_check']);

  if ($exitCode === 0) {
    upd_json(true, array(
      'message' => rad_t('MIKHMON berhasil diperbarui! Halaman akan dimuat ulang.', 'MIKHMON updated successfully! Reloading page.'),
      'output'  => $logText,
    ));
  } else {
    upd_json(false, array(
      'message' => rad_t('Update gagal (exit code ' . $exitCode . ').', 'Update failed (exit code ' . $exitCode . ').') . '<pre class="mt-2 p-2 rounded bg-slate-950 text-rose-300 text-left text-[11px] overflow-auto max-h-40">' . htmlspecialchars($logText) . '</pre>',
      'output'  => $logText,
    ));
  }
}

upd_json(false, array('message' => rad_t('Aksi tidak dikenal.', 'Unknown action.')));

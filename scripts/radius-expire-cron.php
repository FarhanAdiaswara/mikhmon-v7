#!/usr/bin/env php
<?php
/*
 * MIKHMON V3 — FreeRADIUS Auto-Expire & Auto-Remove Cron Worker
 * Runs every 1 minute via /etc/cron.d/mikhmon-radius-expire
 * Usage: php scripts/radius-expire-cron.php [--verbose]
 */
if (php_sapi_name() !== 'cli') {
  http_response_code(403);
  exit("CLI only.\n");
}

error_reporting(0);
require_once __DIR__ . '/../lib/radius_db.php';

$verbose = in_array('--verbose', $argv, true);
$conn = radius_connect();
if (!$conn['ok']) {
  if ($verbose) {
    fwrite(STDERR, "[ERROR] DB tidak terhubung: " . $conn['error'] . "\n");
  }
  exit(0);
}

$res = radius_process_expired_users($conn['pdo'], true);
if ($verbose) {
  echo sprintf(
    "[%s] Marked Expiration: %d | Removed Expired: %d%s\n",
    date('Y-m-d H:i:s'),
    (int)$res['marked'],
    (int)$res['removed'],
    $res['removed'] > 0 ? ' (' . implode(', ', $res['removed_users']) . ')' : ''
  );
}

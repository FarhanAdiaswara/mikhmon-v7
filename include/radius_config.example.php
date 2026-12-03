<?php
if (substr($_SERVER["REQUEST_URI"], -25) == "radius_config.example.php") {
  header("Location:./");
  exit;
}
$radius_cfg = array(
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

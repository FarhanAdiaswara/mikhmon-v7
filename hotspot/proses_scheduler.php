<?php
session_start();
// Aktifkan error reporting untuk memudahkan debug jika masih gagal
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Cek Login Mikhmon
if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.php?id=login");
}

// 2. Ambil parameter session dari AJAX
$session = isset($_POST['session']) ? $_POST['session'] : '';

if (empty($session) || $session == 'all') {
    die("Error: Nama session tidak valid (Diterima: $session).");
}

if (isset($_POST['action']) && $_POST['action'] == "setup_scheduler") {

    // 3. Load Config Mikhmon V3 & RouterOS API
    // Path ../ karena file ini di dalam folder hotspot
    if (file_exists('../include/config.php')) {
        include('../include/config.php');
    } else {
        die("Error: File config.php tidak ditemukan di path include/config.php");
    }

    if (file_exists('../lib/routeros_api.class.php')) {
        include_once('../lib/routeros_api.class.php');
    } else {
        die("Error: File routeros_api.class.php tidak ditemukan di path lib/");
    }

    // 4. Ambil Data Koneksi dari array $data (Format Mikhmon V3)
    if (!isset($data[$session])) {
        die("Error: Session [$session] tidak terdaftar di config.php");
    }

    // Parsing data koneksi (IP, User, Password)
    $iphost     = explode('!', $data[$session][1])[1];
    $userhost   = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];

    // Jika port API bukan default (8728), sesuaikan di sini
    $port = 8728;

    $API = new RouterosAPI();
    $API->debug = false;

    // 5. Eksekusi ke MikroTik
    if ($API->connect($iphost, $userhost, decrypt($passwdhost), $port)) {

        // Script Universal RouterOS v6 & v7 (auto-detect format tanggal YYYY-MM-DD dan mmm/dd/YYYY)
        $script = ':local date [/system clock get date];:local tyear [:pick $date 0 4];:if ([:pick $date 4 5]!="-") do={:set tyear [:pick $date 7 11]};:local lyear ([:tonum $tyear] - 1);:local dateint do={:if ([:pick $d 4 5]="-") do={:local ys [:pick $d 0 4];:local ms [:pick $d 5 7];:local ds [:pick $d 8 10];:return [:tonum ($ys.$ms.$ds)]} else={:local ma ("jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec");:local ms [:pick $d 0 3];:local ds [:pick $d 4 6];:local ys [:pick $d 7 11];:local mi ([:find $ma $ms] + 1);:if ($mi<10) do={:set mi ("0".$mi)};:return [:tonum ($ys.$mi.$ds)]}};:local timeint do={:local h [:tonum [:pick $t 0 2]];:local m [:tonum [:pick $t 3 5]];:return (($h*60)+$m)};:local time [/system clock get time];:local today [$dateint d=$date];:local curtime [$timeint t=$time];:foreach i in=[/ip hotspot user find where comment~"$tyear" or comment~"$lyear"] do={:local cm [/ip hotspot user get $i comment];:local nm [/ip hotspot user get $i name];:local ed 0;:local et 0;:local md "";:if ([:pick $cm 4 5]="-" and [:len $cm]>=21) do={:set ed [$dateint d=[:pick $cm 0 10]];:set et [$timeint t=[:pick $cm 11 19]];:set md [:pick $cm 20 21]};:if ([:pick $cm 3 4]="/" and [:pick $cm 6 7]="/" and [:len $cm]>=22) do={:set ed [$dateint d=[:pick $cm 0 11]];:set et [$timeint t=[:pick $cm 12 20]];:set md [:pick $cm 21 22]};:if ($ed>0 and (($ed<$today) or ($ed=$today and $et<=$curtime))) do={:if ($md="N") do={[/ip hotspot user set limit-uptime=1s $i];[/ip hotspot active remove [find where user=$nm]]} else={[/ip hotspot user remove $i];[/ip hotspot active remove [find where user=$nm]]}}}';

        // Bersihkan scheduler lama jika ada dengan nama yang sama
        $check = $API->comm("/system/scheduler/print", array("?name" => "Expire-Monitor"));
        if (count($check) > 0) {
            $API->comm("/system/scheduler/remove", array(".id" => $check[0]['.id']));
        }

        // Tambah Scheduler Baru
        $API->comm("/system/scheduler/add", array(
            "name" => "Expire-Monitor",
            "interval" => "00:01:00",
            "on-event" => $script,
            "start-time" => "startup",
            "comment" => "Mikhmon Monitor Expired (ROS6/ROS7)"
        ));

        echo "Sukses! Scheduler Expire-Monitor (ROS 6 & ROS 7) berhasil dibuat di MikroTik.";
        $API->disconnect();
    } else {
        echo "Gagal koneksi MikroTik! Cek IP: $iphost, User: $userhost. Pastikan Port API 8728 Aktif.";
    }
} else {
    echo "Aksi tidak diizinkan.";
}

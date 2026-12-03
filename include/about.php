<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {
}
?>
<style>
.changelog-list {
  padding-left: 20px;
  line-height: 1.7;
}
.changelog-version {
  margin-top: 15px;
  margin-bottom: 6px;
  padding-bottom: 4px;
  border-bottom: 1px solid rgba(128, 128, 128, 0.25);
}
.changelog-version:first-child {
  margin-top: 0;
}
</style>
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-info-circle"></i> About</h3>
      </div>
      <div class="card-body">
        <h3>MIKHMON V<?= $_SESSION['v']; ?></h3>
<p>
  MIKHMON V3 versi modifikasi khusus untuk dukungan <b>MikroTik RouterOS v7</b> (format tanggal <code>YYYY-MM-DD</code>, script <code>on-login</code>, scheduler <code>Expire-Monitor</code>, dan kompatibilitas report <code>owner="*sys"</code>).
</p>
<p>
  Aplikasi ini dipersembahkan untuk pengusaha hotspot di manapun Anda berada.
  Semoga makin sukses.
</p>
<p>
  <ul>
    <li>
      Original Author : Laksamadi Guko
    </li>
    <li>
      Edition : MIKHMON V3 — RouterOS v7 Compatibility Patch
    </li>
    <li>
      Licence : <a href="https://github.com/laksa19/mikhmonv2/blob/master/LICENSE" target="_blank">GPLv2</a>
    </li>
    <li>
      API Class : <a href="https://github.com/BenMenking/routeros-api" target="_blank">routeros-api</a>
    </li>
    <li>
      Original Website : <a href="https://laksa19.github.io" target="_blank">laksa19.github.io</a>
    </li>
    <li>
      Original Facebook : <a href="https://fb.com/laksamadi" target="_blank">fb.com/laksamadi</a>
    </li>
  </ul>
</p>
<p>
  Terima kasih untuk semua yang telah mendukung pengembangan MIKHMON.
</p>
<div>
    <i>Copyright &copy; 2018 Laksamadi Guko &mdash; RouterOS v7 Patch (2026)</i>
</div>
</div>
</div>
</div>
<div class="col-12">
<div class="card">
  <div class="card-header">
  <h3><i class="fa fa-history"></i> Changelog</h3>
  </div>
  <div class="card-body">
    <h4 class="changelog-version"><i class="fa fa-tag"></i> Update 2026-12-03 &mdash; V3.20-ROS7</h4>
    <ol class="changelog-list">
      <li><b>Perbaikan script <code>on-login</code> (Add &amp; Edit User Profile):</b> Menghapus penutup blok ganda agar pencatatan report dan lock MAC berada di dalam kondisi login pertama, sehingga tidak lagi mencatat report 2 kali saat user logout lalu login kembali.</li>
      <li><b>Kompatibilitas sintaks RouterOS v7:</b> Memperbaiki parsing tahun/bulan pada <code>on-login</code>, mengubah <code>[len ...]</code> menjadi <code>[:len ...]</code>, <code>:pic</code> menjadi <code>:pick</code>, <code>disable=no</code> menjadi <code>disabled=no</code>, serta pembersihan scheduler sementara sebelum dibuat ulang.</li>
      <li><b>Perbaikan Report &amp; Dashboard (<code>owner="*sys"</code>):</b> Mengubah filter bulanan pada Live Report (Dashboard), Selling Report, Print Report, dan User Log agar membaca berdasarkan <code>comment="mikhmon"</code> dan tanggal <code>source</code> (<code>YYYY-MM</code>), sehingga data tetap tampil meski RouterOS v7 menetapkan <code>owner="*sys"</code>.</li>
      <li><b>Perbaikan tampilan tabel Report:</b> Mengubah header kolom <code>№</code> menjadi <code>No</code> pada Selling Report dan Print Report.</li>
      <li><b>Refactor UI Modern SaaS (Tailwind CSS):</b> Seluruh tampilan antarmuka (termasuk Login, Navbar/Sidebar, Dashboard, Report, Print Report, Settings, dan Highcharts) direfaktor ke Tailwind CSS lokal (offline-ready) dengan dukungan tema <b>Dark</b> (default) dan <b>Light</b>.</li>
      <li><b>Dukungan Dinamis ROS 6 &amp; ROS 7:</b> Script <code>on-login</code>, scheduler <code>Expire-Monitor</code>, serta parsing tanggal di Dashboard, Live Report, Selling Report, Print Report, Resume Report, User Log, dan Status Voucher kini otomatis mengenali format tanggal RouterOS v6 (<code>mmm/dd/YYYY</code>) maupun RouterOS v7 (<code>YYYY-MM-DD</code>).</li>
      <li><b>Modul FreeRADIUS Lengkap (Ubuntu 1-Klik &amp; Remote DB):</b> Penambahan menu <b>RADIUS</b> (Setup &amp; 1-Klik Installer Ubuntu via <code>scripts/install-radius.sh</code>, Auto-Sync MikroTik <code>/radius</code> + CoA 3799, NAS Clients, RADIUS Profiles, Users &amp; Batch Voucher Generator, serta Active Sessions / Accounting dengan CoA Disconnect).</li>
    </ol>

    <h4 class="changelog-version"><i class="fa fa-tag"></i> Update 2026-05-08 &mdash; V3.20-ROS7 (Initial ROS7 Patch)</h4>
    <ol class="changelog-list">
      <li><b>Dukungan format tanggal RouterOS v7 (<code>YYYY-MM-DD</code>):</b> Penyesuaian filter harian, bulanan, grafik Resume Report, Live Report, dan Print Report.</li>
      <li><b>Fitur Set EXP (<code>Expire-Monitor</code>):</b> Penambahan tombol setup otomatis scheduler <code>Expire-Monitor</code> di halaman User Profile untuk memonitor masa aktif user pada RouterOS v7.</li>
      <li><b>Penyesuaian template voucher &amp; UI:</b> Pembaruan template voucher dan antarmuka modal konfirmasi.</li>
    </ol>

    <h4 class="changelog-version"><i class="fa fa-tag"></i> Base Upstream &mdash; V3.20 (2021-06-30)</h4>
    <ul class="changelog-list">
      <li>Berbasis MIKHMON V3.20 oleh Laksamadi Guko. Riwayat changelog versi sebelumnya dapat dilihat di <a href="https://laksa19.github.io/mikhmonv3" target="_blank">laksa19.github.io/mikhmonv3</a>.</li>
    </ul>
  </div>
</div>
</div>
</div>

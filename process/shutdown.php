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

    if (isset($_POST['submit'])) {
        $API = new RouterosAPI();
        $API->debug = false;
        if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
            $API->write('/system/shutdown');
            $API->read();
        }
        session_destroy();
        echo "<script>window.location='./admin.php?id=login'</script>";
    }
}
?>
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-slate-50 dark:bg-slate-950">
  <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xl dark:shadow-black/40 overflow-hidden">
    <div class="px-6 pt-7 pb-5 text-center border-b border-slate-100 dark:border-slate-800/80">
      <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200/70 dark:border-rose-500/20 flex items-center justify-center">
        <i class="fa fa-power-off text-2xl text-rose-500 dark:text-rose-400"></i>
      </div>
      <h3 class="text-lg font-bold text-slate-900 dark:text-white">Shutdown MikroTik</h3>
      <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Router akan dimatikan sepenuhnya sampai dinyalakan kembali secara manual.</p>
    </div>
    <div class="p-6 text-center">
      <form action="" method="post" enctype="multipart/form-data">
        <p class="text-sm font-medium text-slate-700 dark:text-slate-200 mb-6">
          <?= $_shutdown; ?> <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 font-semibold"><?= $session; ?></span>?
        </p>
        <div class="flex items-center justify-center gap-3">
          <a class="btn bg-secondary px-5 py-2" href="./?hotspot=dashboard&session=<?= $session; ?>" title="No">
            <i class="fa fa-arrow-left"></i> <?= $_no ?>
          </a>
          <button class="btn bg-danger px-5 py-2" type="submit" title="Yes" name="submit">
            <i class="fa fa-power-off"></i> <?= $_yes ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
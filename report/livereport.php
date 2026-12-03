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
  // load session MikroTik
  $session = $_GET['session'];
  // set  timezone
  date_default_timezone_set($_SESSION['timezone']);

  // lang
  include('../include/lang.php');
  include('../lang/' . $langid . '.php');


  // load config
  include('../include/config.php');
  include('../include/readcfg.php');

  // routeros api
  include_once('../lib/routeros_api.class.php');
  include_once('../lib/formatbytesbites.php');
  include_once('../lib/ros_helper.php');
  $API = new RouterosAPI();
  $API->debug = false;
  $API->connect($iphost, $userhost, decrypt($passwdhost));

  if ($livereport == "disable") {
    $logh = "457px";
    $lreport = "style='display:none;'";
  } else {
    $logh = "350px";
    $lreport = "style='display:block;'";
    // get selling report
    // BARU (ROS7)
    $thisD = date("d");    // "08"
    $thisM = date("m");    // "05"
    $thisY = date("Y");    // "2026"

    if (strlen($thisD) == 1) {
      $thisD = "0" . $thisD;
    } else {
      $thisD = $thisD;
    }

    $idhr = $thisY . "-" . $thisM . "-" . $thisD;  // 2026-05-08
    $idbl = $thisM . $thisY;                        // 052026
    $idym = $thisY . "-" . $thisM;                  // 2026-05

    $_SESSION[$session . 'idhr'] = $idhr;

    $getAllSR = $API->comm("/system/script/print", array(
      "?comment" => "mikhmon",
    ));
    $getSRBl = array();
    foreach ($getAllSR as $row) {
      if (ros_match_month($row, $idbl)) {
        $getSRBl[] = $row;
      }
    }
    $TotalRBl = count($getSRBl);
    $_SESSION[$session . 'totalBl'] = $TotalRBl;

    $tHr = 0;
    $tBl = 0;
    $TotalRHr = 0;
    foreach ($getSRBl as $row) {

      if (ros_match_day($row, $idhr)) {
        $tHr += explode("-|-", $row['name'])[3];
        $TotalRHr += 1;
      }
      $tBl += explode("-|-", $row['name'])[3];
    }
    $_SESSION[$session . 'totalHr'] = $TotalRHr;
  }
}
?>

<div id="r_4">
  <div <?= $lreport; ?> class="box box-bordered">
    <div class="box-group">
      <div class="box-group-icon bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
        <i class="fa fa-money"></i>
      </div>
      <div class="box-group-area">
        <div id="reloadLreport">
          <?php
          if ($currency == in_array($currency, $cekindo['indo'])) {
            $dincome = number_format((float)$tHr, 0, ",", ".");
            $mincome = number_format((float)$tBl, 0, ",", ".");
            $_SESSION[$session . 'dincome'] = $dincome;
            $_SESSION[$session . 'mincome'] = $mincome;
          } else {
            $dincome = number_format((float)$tHr, 2);
            $mincome = number_format((float)$tBl, 2);
            $_SESSION[$session . 'dincome'] = $dincome;
            $_SESSION[$session . 'mincome'] = $mincome;
          }
          ?>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1"><?= $_income ?></div>
          <div class="flex items-center justify-between text-xs py-0.5">
            <span class="text-slate-500 dark:text-slate-400"><?= $_today ?> <span class="font-semibold text-slate-700 dark:text-slate-200">(<?= $TotalRHr ?> vcr)</span></span>
            <span class="font-bold text-emerald-600 dark:text-emerald-400"><?= $currency . " " . $dincome ?></span>
          </div>
          <div class="flex items-center justify-between text-xs py-0.5">
            <span class="text-slate-500 dark:text-slate-400"><?= $_this_month ?> <span class="font-semibold text-slate-700 dark:text-slate-200">(<?= $TotalRBl ?> vcr)</span></span>
            <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= $currency . " " . $mincome ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
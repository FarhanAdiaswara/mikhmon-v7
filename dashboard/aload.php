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
  $load = $_GET['load'];

// lang
include('../include/lang.php');
include('../lang/'.$langid.'.php');

// load config
  include('../include/config.php');
  include('../include/readcfg.php');

// routeros api
  include_once('../lib/routeros_api.class.php');
  include_once('../lib/formatbytesbites.php');
  $API = new RouterosAPI();
  $API->debug = false;



  if ($load == "sysresource") {

    $API->connect($iphost, $userhost, decrypt($passwdhost));

// get MikroTik system clock
    $getclock = $API->comm("/system/clock/print");
    $clock = $getclock[0];
    $timezone = $getclock[0]['time-zone-name'];
    date_default_timezone_set($timezone);

// get system resource MikroTik
    $getresource = $API->comm("/system/resource/print");
    $resource = $getresource[0];

// get routeboard info
    $getrouterboard = $API->comm("/system/routerboard/print");
    $routerboard = $getrouterboard[0];
    ?>
    
    <div id="r_1">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="box box-bordered">
          <div class="box-group">
            <div class="box-group-icon bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
              <i class="fa fa-calendar"></i>
            </div>
            <div class="box-group-area">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"><?= $_system_date_time ?></div>
              <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5"><?= ucfirst($clock['date']) . " " . $clock['time']; ?></div>
              <div class="text-xs text-slate-500 dark:text-slate-400"><?= $_uptime ?>: <span class="font-medium text-slate-700 dark:text-slate-200"><?= formatDTM($resource['uptime']); ?></span></div>
            </div>
          </div>
        </div>

        <div class="box box-bordered">
          <div class="box-group">
            <div class="box-group-icon bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400">
              <i class="fa fa-microchip"></i>
            </div>
            <div class="box-group-area">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"><?= $_board_name ?></div>
              <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5 truncate"><?= $resource['board-name']; ?></div>
              <div class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= $routerboard['model']; ?> &middot; ROS <span class="font-medium text-indigo-600 dark:text-indigo-400"><?= $resource['version']; ?></span></div>
            </div>
          </div>
        </div>

        <div class="box box-bordered">
          <div class="box-group">
            <div class="box-group-icon bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400">
              <i class="fa fa-server"></i>
            </div>
            <div class="box-group-area">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Resources</div>
              <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5"><?= $_cpu_load ?>: <span class="text-indigo-600 dark:text-indigo-400"><?= $resource['cpu-load']; ?>%</span></div>
              <div class="text-xs text-slate-500 dark:text-slate-400">RAM: <?= formatBytes($resource['free-memory'], 2); ?> &middot; HDD: <?= formatBytes($resource['free-hdd-space'], 2); ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

<?php 
} else if ($load == "hotspot") {

  $API->connect($iphost, $userhost, decrypt($passwdhost));
// get & counting hotspot users
  $countallusers = $API->comm("/ip/hotspot/user/print", array("count-only" => ""));
  if ($countallusers < 2) {
    $uunit = "item";
  } elseif ($countallusers > 1) {
    $uunit = "items";
  }

// get & counting hotspot active
  $counthotspotactive = $API->comm("/ip/hotspot/active/print", array("count-only" => ""));
  if ($counthotspotactive < 2) {
    $hunit = "item";
  } elseif ($counthotspotactive > 1) {
    $hunit = "items";
  }

  ?>
    
    <div id="r_2">
      <div class="card mb-0">
        <div class="card-header"><h3><i class="fa fa-wifi"></i> Hotspot</h3></div>
        <div class="card-body">
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="box bg-blue">
              <a href="./?hotspot=active&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
                <div class="flex items-center justify-between">
                  <span class="text-2xl font-bold"><?= $counthotspotactive; ?></span>
                  <i class="fa fa-laptop text-white/70 text-lg"></i>
                </div>
                <div class="mt-2 text-xs text-white/90 font-medium">
                  <?= $_hotspot_active ?> <span class="opacity-75">(<?= $hunit; ?>)</span>
                </div>
              </a>
            </div>
            <div class="box bg-green">
              <a href="./?hotspot=users&profile=all&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
                <div class="flex items-center justify-between">
                  <span class="text-2xl font-bold"><?= $countallusers; ?></span>
                  <i class="fa fa-users text-white/70 text-lg"></i>
                </div>
                <div class="mt-2 text-xs text-white/90 font-medium">
                  <?= $_hotspot_users ?> <span class="opacity-75">(<?= $uunit; ?>)</span>
                </div>
              </a>
            </div>
            <div class="box bg-yellow">
              <a href="./?hotspot-user=add&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
                <div class="flex items-center justify-between">
                  <span class="text-lg font-bold"><?= $_add ?></span>
                  <i class="fa fa-user-plus text-white/70 text-lg"></i>
                </div>
                <div class="mt-2 text-xs text-white/90 font-medium">
                  <?= $_hotspot_users ?>
                </div>
              </a>
            </div>
            <div class="box bg-red">
              <a href="./?hotspot-user=generate&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
                <div class="flex items-center justify-between">
                  <span class="text-lg font-bold"><?= $_generate ?></span>
                  <i class="fa fa-magic text-white/70 text-lg"></i>
                </div>
                <div class="mt-2 text-xs text-white/90 font-medium">
                  <?= $_hotspot_users ?>
                </div>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

<?php 
} else if ($load == "logs") {

  $API->connect($iphost, $userhost, decrypt($passwdhost));

  // move hotspot log to disk
  $getlogging = $API->comm("/system/logging/print", array("?prefix" => "->", ));
  $logging = $getlogging[0];
  if ($logging['prefix'] == "->") {
  } else {
    $API->comm("/system/logging/add", array("action" => "disk", "prefix" => "->", "topics" => "hotspot,info,debug", ));
  }
  
  // get hotspot log
  $getlog = $API->comm("/log/print", array("?topics" => "hotspot,info,debug", ));
  $log = array_reverse($getlog);
  //$THotspotLog = count($getlog);

  if ($livereport == "disable") {
    $logh = "457px";
    $lreport = "style='display:none;'";
  } else {
    $logh = "350px";
    $lreport = "style='display:block;'";
  }



  ?>
  
              <div id="r_3">
              <div class="card mb-0">
                <div class="card-header">
                  <h3><a href="./?hotspot=log&session=<?= $session; ?>" title="Open Hotspot Log" class="text-slate-800 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400"><i class="fa fa-align-justify mr-1.5"></i> <?= $_hotspot_log ?></a></h3></div>
                    <div class="card-body p-2">
                      <div style="height: <?= $logh; ?>;" class="overflow">
                        <table class="table table-sm table-hover">
                          <thead>
                            <tr>
                            <th><?= $_time .$THotspotLog; ?></th>
                            <th><?= $_users ?> (IP)</th>
                            <th><?= $_messages ?></th>
                            </tr>
                          </thead>
                          <tbody>
                      
  <?php


  for ($i = 0; $i < 20; $i++) {
    $mess = explode(":", $log[$i]['message']);
    $time = $log[$i]['time'];
    echo "<tr>";
    if (substr($log[$i]['message'], 0, 2) == "->") {
      echo "<td>" . $time . "</td>";
    //echo substr($mess[1], 0,2);
      echo "<td>";
      if (count($mess) > 6) {
        echo $mess[1] . ":" . $mess[2] . ":" . $mess[3] . ":" . $mess[4] . ":" . $mess[5] . ":" . $mess[6];
      } else {
        echo $mess[1];
      }
      echo "</td>";
      echo "<td>";
      if (count($mess) > 6) {
        echo str_replace("trying to", "", $mess[7] . " " . $mess[8] . " " . $mess[9] . " " . $mess[10]);
      } else {
        echo str_replace("trying to", "", $mess[2] . " " . $mess[3] . " " . $mess[4] . " " . $mess[5]);
      }
      echo "</td>";
    } else {
    }
    echo "</tr>";
  }
  ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
                </div>

<?php 
}

}

?>

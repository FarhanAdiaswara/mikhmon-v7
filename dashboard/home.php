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


// get MikroTik system clock
  $getclock = $API->comm("/system/clock/print");
  $clock = $getclock[0];
  $timezone = $getclock[0]['time-zone-name'];
  $_SESSION['timezone'] = $timezone;
  date_default_timezone_set($timezone);

// get system resource MikroTik
  $getresource = $API->comm("/system/resource/print");
  $resource = $getresource[0];

// get routeboard info
  $getrouterboard = $API->comm("/system/routerboard/print");
  $routerboard = $getrouterboard[0];
/*
// move hotspot log to disk *
  $getlogging = $API->comm("/system/logging/print", array("?prefix" => "->", ));
  $logging = $getlogging[0];
  if ($logging['prefix'] == "->") {
  } else {
    $API->comm("/system/logging/add", array("action" => "disk", "prefix" => "->", "topics" => "hotspot,info,debug", ));
  }

// get hotspot log
  $getlog = $API->comm("/log/print", array("?topics" => "hotspot,info,debug", ));
  $log = array_reverse($getlog);
  $THotspotLog = count($getlog);
*/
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

  if ($livereport == "disable") {
    $logh = "457px";
    $lreport = "style='display:none;'";
  } else {
    $logh = "350px";
    $lreport = "style='display:block;'";
  }
/*
// get selling report
    $thisD = date("d");
    $thisM = strtolower(date("M"));
    $thisY = date("Y");

    if (strlen($thisD) == 1) {
      $thisD = "0" . $thisD;
    } else {
      $thisD = $thisD;
    }

    $idhr = $thisM . "/" . $thisD . "/" . $thisY;
    $idbl = $thisM . $thisY;

    $getSRHr = $API->comm("/system/script/print", array(
      "?source" => "$idhr",
    ));
    $TotalRHr = count($getSRHr);
    $getSRBl = $API->comm("/system/script/print", array(
      "?owner" => "$idbl",
    ));
    $TotalRBl = count($getSRBl);

    for ($i = 0; $i < $TotalRHr; $i++) {

      $tHr += explode("-|-", $getSRHr[$i]['name'])[3];

    }
    for ($i = 0; $i < $TotalRBl; $i++) {

      $tBl += explode("-|-", $getSRBl[$i]['name'])[3];
    }
  }*/
}
?>
    
<div id="reloadHome" class="space-y-4">

    <div id="r_1">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="box box-bordered">
          <div class="box-group">
            <div class="box-group-icon bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
              <i class="fa fa-calendar"></i>
            </div>
            <div class="box-group-area">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"><?= $_system_date_time ?></div>
              <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">
                <?php
                echo ucfirst($clock['date']) . " " . $clock['time'];
                $sdateIso = ros_date_to_iso($clock['date']);
                $_SESSION[$session.'sdate'] = ($sdateIso !== '') ? $sdateIso : $clock['date'];
                ?>
              </div>
              <div class="text-xs text-slate-500 dark:text-slate-400">
                <?= $_uptime ?>: <span class="font-medium text-slate-700 dark:text-slate-200"><?= formatDTM($resource['uptime']); ?></span>
              </div>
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
              <div class="text-xs text-slate-500 dark:text-slate-400 truncate">
                <?= $routerboard['model']; ?> &middot; ROS <span class="font-medium text-indigo-600 dark:text-indigo-400"><?= $resource['version']; ?></span>
              </div>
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
              <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">
                <?= $_cpu_load ?>: <span class="text-indigo-600 dark:text-indigo-400"><?= $resource['cpu-load']; ?>%</span>
              </div>
              <div class="text-xs text-slate-500 dark:text-slate-400">
                RAM: <?= formatBytes($resource['free-memory'], 2); ?> &middot; HDD: <?= formatBytes($resource['free-hdd-space'], 2); ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-12 gap-4 items-start">
      <div class="col-span-12 lg:col-span-8 space-y-4">
        <div id="r_2">
          <div class="card mb-0">
            <div class="card-header"><h3><i class="fa fa-wifi"></i> Hotspot</h3></div>
            <div class="card-body">
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="box bg-blue">
                  <a onclick="cancelPage()" href="./?hotspot=active&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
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
                  <a onclick="cancelPage()" href="./?hotspot=users&profile=all&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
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
                  <a onclick="cancelPage()" href="./?hotspot-user=add&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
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
                  <a onclick="cancelPage()" href="./?hotspot-user=generate&session=<?= $session; ?>" class="flex flex-col justify-between h-full">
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

        <div class="card mb-0">
          <div class="card-header"><h3><i class="fa fa-area-chart"></i> <?= $_traffic ?> </h3></div>
          <div class="card-body">
            <?php $getinterface = $API->comm("/interface/print");
            $interface = $getinterface[$iface - 1]['name'];
            ?>
            <script type="text/javascript">
              var chart;
              var sessiondata = "<?= $session ?>";
              var interface = "<?= $interface ?>";
              var n = 3000;
              function requestDatta(session,iface) {
                $.ajax({
                  url: './traffic/traffic.php?session='+session+'&iface='+iface,
                  datatype: "json",
                  success: function(data) {
                    var midata = JSON.parse(data);
                    if( midata.length > 0 ) {
                      var TX=parseInt(midata[0].data);
                      var RX=parseInt(midata[1].data);
                      var x = (new Date()).getTime();
                      shift=chart.series[0].data.length > 19;
                      chart.series[0].addPoint([x, TX], true, shift);
                      chart.series[1].addPoint([x, RX], true, shift);
                    }
                  },
                  error: function(XMLHttpRequest, textStatus, errorThrown) {
                    console.error("Status: " + textStatus + " request: " + XMLHttpRequest); console.error("Error: " + errorThrown);
                  }
                });
              }

              $(document).ready(function() {
                Highcharts.setOptions({
                  global: {
                    useUTC: false
                  }
                });

                Highcharts.addEvent(Highcharts.Series, 'afterInit', function () {
                  this.symbolUnicode = {
                    circle: '●',
                    diamond: '♦',
                    square: '■',
                    triangle: '▲',
                    'triangle-down': '▼'
                  }[this.symbol] || '●';
                });

                chart = new Highcharts.Chart({
                  chart: {
                    renderTo: 'trafficMonitor',
                    animation: Highcharts.svg,
                    type: 'areaspline',
                    events: {
                      load: function () {
                        setInterval(function () {
                          requestDatta(sessiondata,interface);
                        }, 8000);
                      }
                    }
                  },
                  title: {
                    text: '<?= $_interface ?> ' + interface
                  },
                  xAxis: {
                    type: 'datetime',
                    tickPixelInterval: 150,
                    maxZoom: 20 * 1000,
                  },
                  yAxis: {
                    minPadding: 0.2,
                    maxPadding: 0.2,
                    title: {
                      text: null
                    },
                    labels: {
                      formatter: function () {
                        var bytes = this.value;
                        var sizes = ['bps', 'kbps', 'Mbps', 'Gbps', 'Tbps'];
                        if (bytes == 0) return '0 bps';
                        var i = parseInt(Math.floor(Math.log(bytes) / Math.log(1024)));
                        return parseFloat((bytes / Math.pow(1024, i)).toFixed(2)) + ' ' + sizes[i];
                      },
                    },
                  },
                  series: [{
                    name: 'Tx',
                    data: [],
                    marker: { symbol: 'circle' }
                  }, {
                    name: 'Rx',
                    data: [],
                    marker: { symbol: 'circle' }
                  }],
                  tooltip: {
                    formatter: function () {
                      var _0x2f7f=["\x70\x6F\x69\x6E\x74\x73","\x79","\x62\x70\x73","\x6B\x62\x70\x73","\x4D\x62\x70\x73","\x47\x62\x70\x73","\x54\x62\x70\x73","\x3C\x73\x70\x61\x6E\x20\x73\x74\x79\x6C\x65\x3D\x22\x63\x6F\x6C\x6F\x72\x3A","\x63\x6F\x6C\x6F\x72","\x73\x65\x72\x69\x65\x73","\x3B\x20\x66\x6F\x6E\x74\x2D\x73\x69\x7A\x65\x3A\x20\x31\x2E\x35\x65\x6D\x3B\x22\x3E","\x73\x79\x6D\x62\x6F\x6C\x55\x6E\x69\x63\x6F\x64\x65","\x3C\x2F\x73\x70\x61\x6E\x3E\x3C\x62\x3E","\x6E\x61\x6D\x65","\x3A\x3C\x2F\x62\x3E\x20\x30\x20\x62\x70\x73","\x70\x75\x73\x68","\x6C\x6F\x67","\x66\x6C\x6F\x6F\x72","\x3A\x3C\x2F\x62\x3E\x20","\x74\x6F\x46\x69\x78\x65\x64","\x70\x6F\x77","\x20","\x65\x61\x63\x68","\x3C\x62\x3E\x4D\x69\x6B\x68\x6D\x6F\x6E\x20\x54\x72\x61\x66\x66\x69\x63\x20\x4D\x6F\x6E\x69\x74\x6F\x72\x3C\x2F\x62\x3E\x3C\x62\x72\x20\x2F\x3E\x3C\x62\x3E\x54\x69\x6D\x65\x3A\x20\x3C\x2F\x62\x3E","\x25\x48\x3A\x25\x4D\x3A\x25\x53","\x78","\x64\x61\x74\x65\x46\x6F\x72\x6D\x61\x74","\x3C\x62\x72\x20\x2F\x3E","\x20\x3C\x62\x72\x2F\x3E\x20","\x6A\x6F\x69\x6E"];var s=[];$[_0x2f7f[22]](this[_0x2f7f[0]],function(_0x3735x2,_0x3735x3){var _0x3735x4=_0x3735x3[_0x2f7f[1]];var _0x3735x5=[_0x2f7f[2],_0x2f7f[3],_0x2f7f[4],_0x2f7f[5],_0x2f7f[6]];if(_0x3735x4== 0){s[_0x2f7f[15]](_0x2f7f[7]+ this[_0x2f7f[9]][_0x2f7f[8]]+ _0x2f7f[10]+ this[_0x2f7f[9]][_0x2f7f[11]]+ _0x2f7f[12]+ this[_0x2f7f[9]][_0x2f7f[13]]+ _0x2f7f[14])};var _0x3735x2=parseInt(Math[_0x2f7f[17]](Math[_0x2f7f[16]](_0x3735x4)/ Math[_0x2f7f[16]](1024)));s[_0x2f7f[15]](_0x2f7f[7]+ this[_0x2f7f[9]][_0x2f7f[8]]+ _0x2f7f[10]+ this[_0x2f7f[9]][_0x2f7f[11]]+ _0x2f7f[12]+ this[_0x2f7f[9]][_0x2f7f[13]]+ _0x2f7f[18]+ parseFloat((_0x3735x4/ Math[_0x2f7f[20]](1024,_0x3735x2))[_0x2f7f[19]](2))+ _0x2f7f[21]+ _0x3735x5[_0x3735x2])});return _0x2f7f[23]+ Highcharts[_0x2f7f[26]](_0x2f7f[24], new Date(this[_0x2f7f[25]]))+ _0x2f7f[27]+ s[_0x2f7f[29]](_0x2f7f[28])
                    },
                    shared: true
                  },
                });
              });
            </script>
            <div id="trafficMonitor"></div>
          </div>
        </div>
      </div>

      <div class="col-span-12 lg:col-span-4 space-y-4">
        <div id="r_4">
          <div <?= $lreport; ?> class="box box-bordered">
            <div class="box-group">
              <div class="box-group-icon bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                <i class="fa fa-money"></i>
              </div>
              <div class="box-group-area">
                <div id="reloadLreport">
                  <?php
                  if ($_SESSION[$session.'sdate'] == $_SESSION[$session.'idhr']){
                  ?>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1"><?= $_income ?></div>
                    <div class="flex items-center justify-between text-xs py-0.5">
                      <span class="text-slate-500 dark:text-slate-400"><?= $_today ?> <span class="font-semibold text-slate-700 dark:text-slate-200">(<?= $_SESSION[$session.'totalHr'] ?> vcr)</span></span>
                      <span class="font-bold text-emerald-600 dark:text-emerald-400"><?= $currency . " " . $_SESSION[$session.'dincome'] ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs py-0.5">
                      <span class="text-slate-500 dark:text-slate-400"><?= $_this_month ?> <span class="font-semibold text-slate-700 dark:text-slate-200">(<?= $_SESSION[$session.'totalBl'] ?> vcr)</span></span>
                      <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= $currency . " " . $_SESSION[$session.'mincome'] ?></span>
                    </div>
                  <?php
                  } else {
                    echo "<div id='loader' class='text-xs text-slate-400'><i class='fa fa-circle-o-notch fa-spin mr-1 text-indigo-500'></i> " . $_processing . "</div>";
                  }
                  ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div id="r_3">
          <div class="card mb-0">
            <div class="card-header">
              <h3><a onclick="cancelPage()" href="./?hotspot=log&session=<?= $session; ?>" title="Open Hotspot Log" class="text-slate-800 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400"><i class="fa fa-align-justify mr-1.5"></i> <?= $_hotspot_log ?></a></h3>
            </div>
            <div class="card-body p-2">
              <div style="height: <?= $logh; ?>;" class="overflow">
                <table class="table table-sm table-hover">
                  <thead>
                    <tr>
                      <th><?= $_time ?></th>
                      <th><?= $_users ?> (IP)</th>
                      <th><?= $_messages ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td colspan="3" class="text-center py-8 text-slate-400">
                        <div id="loader"><i class="fa fa-circle-o-notch fa-spin mr-1 text-indigo-500"></i> <?= $_processing ?></div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
</div>

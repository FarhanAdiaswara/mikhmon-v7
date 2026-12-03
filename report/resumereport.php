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
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.php?id=login");
} else {

    $session = $_GET['session'];

    include('../include/config.php');
    include('../include/readcfg.php');
    include_once('./lib/ros_helper.php');

    $idblRaw = isset($_GET['idbl']) ? $_GET['idbl'] : '';
    $parsedBl = ros_parse_idbl($idblRaw);
    $idbl  = ($parsedBl !== null) ? $parsedBl['idbl'] : date("m") . date("Y");

    $thisM = substr($idbl, 0, 2);
    $thisY = substr($idbl, 2, 4);
    $mn    = (int)$thisM;

    $namaBulan = array(1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

    function days_in_month($month, $year)
    {
        return $month == 2 ? ($year % 4 ? 28 : ($year % 100 ? 29 : ($year % 400 ? 28 : 29))) : (($month - 1) % 7 % 2 ? 30 : 31);
    }

    if ($mn == date("n")) {
        $totD = (date('d') + 1);
    } else {
        $totD = (days_in_month($mn, $thisY) + 1);
    }

    function resume_per_day($date)
    {
        $result  = 0;
        $count   = 0;
        $entries = explode(';', $_SESSION['dataresume']);
        foreach ($entries as $entry) {
            if ($entry == '') continue;
            $parts = explode('|', $entry);
            if (isset($parts[0]) && $parts[0] === $date) {
                $result += (int)$parts[1];
                $count++;
            }
        }
        return $count . '/' . $result;
    }

    $totalvrc    = explode("/", $_SESSION['totalresume'])[0];
    $totalincome = explode("/", $_SESSION['totalresume'])[1];

    if ($currency == in_array($currency, $cekindo['indo'])) {
        $totalreport = "Total " . $totalvrc . "vcr : " . $currency . " " . number_format((float)$totalincome, 0, ",", ".");
    } else {
        $totalreport = "Total " . $totalvrc . "vcr : " . $currency . " " . number_format((float)$totalincome, 2);
    }
}
?>

<div class="card">
    <div class="card-header">
        <h3><i class="fa fa-area-chart"></i> Resume Report</h3>
    </div>
    <div class="card-body">
        <div class="row">

            <script src="./js/highcharts/highcharts.js"></script>
            <script src="./js/highcharts/themes/hc.<?= $theme; ?>.js"></script>

            <div class="col-12" id="container"></div>

            <script type="text/javascript">
                Highcharts.chart('container', {
                    chart: {
                        height: 500,
                        type: 'area',
                    },
                    title: {
                        text: 'Selling Report <?= $namaBulan[$mn] . " " . $thisY; ?>'
                    },
                    subtitle: {
                        text: '<?= $totalreport; ?>'
                    },
                    xAxis: {
                        tickInterval: 1
                    },
                    yAxis: {
                        title: {
                            text: 'Total Sales'
                        }
                    },
                    legend: {
                        layout: 'horizontal',
                        align: 'center',
                        verticalAlign: 'bottom'
                    },
                    plotOptions: {
                        series: {
                            label: {
                                connectorAllowed: false
                            },
                            pointStart: 1
                        }
                    },
                    series: [{
                        name: 'Report',
                        data: [
                            <?php
                            for ($i = 1; $i < $totD; $i++) {
                                $thisD = str_pad($i, 2, "0", STR_PAD_LEFT);

                                // ROS7: format YYYY-MM-DD
                                $idhr = $thisY . '-' . $thisM . '-' . $thisD;

                                $rpd = resume_per_day($idhr);
                                $vcr = explode("/", $rpd)[0];
                                $r   = explode("/", $rpd)[1] != "" ? explode("/", $rpd)[1] : 0;

                                echo "['<b>" . $thisD . " " . $namaBulan[$mn] . " " . $vcr . "vcr</b>'," . $r . "],";
                            }
                            ?>
                        ]
                    }],
                    tooltip: {
                        pointFormat: 'Total sales: <b>{point.y}</b>',
                    },
                    responsive: {
                        rules: [{
                            condition: {
                                maxWidth: 500
                            },
                            chartOptions: {
                                legend: {
                                    layout: 'horizontal',
                                    align: 'center',
                                    verticalAlign: 'bottom'
                                }
                            }
                        }]
                    }
                });
            </script>

        </div>
    </div>
</div>
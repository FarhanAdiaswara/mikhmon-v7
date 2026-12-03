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

	include('../include/lang.php');
	include('../lang/' . $langid . '.php');
	include('../include/config.php');
	include('../include/readcfg.php');

	include_once('../lib/routeros_api.class.php');
	include_once('../lib/formatbytesbites.php');
	include_once('../lib/ros_helper.php');
	$API = new RouterosAPI();
	$API->debug = false;

	$idhrRaw = isset($_GET['idhr']) ? $_GET['idhr'] : '';
	$idblRaw = isset($_GET['idbl']) ? $_GET['idbl'] : '';
	$idhr  = ($idhrRaw != "") ? (ros_date_to_iso($idhrRaw) ?: $idhrRaw) : "";
	$parsedBl = ($idblRaw != "") ? ros_parse_idbl($idblRaw) : null;
	$idbl  = ($parsedBl !== null) ? $parsedBl['idbl'] : $idblRaw;
	$idbl2 = ($idhr != "" && strpos($idhr, "-") !== false) ? (explode("-", $idhr)[1] . explode("-", $idhr)[0]) : date("m") . date("Y");

	if ($idhr != "") {
		$_SESSION['report'] = "&idhr=" . $idhr;
	} elseif ($idbl != "") {
		$_SESSION['report'] = "&idbl=" . $idbl;
	} else {
		$_SESSION['report'] = "";
	}
	$_SESSION['idbl'] = $idbl;

	$remdata  = $_POST['remdata'];
	$prefix   = $_GET['prefix'];
	$fcomment = $_GET['comment'];
	$rangeRaw = $_GET['range'];   // simpan di variable berbeda agar tidak tertimpa

	if (!empty($rangeRaw)) {
		$trange = "[" . $rangeRaw . "]";
	}

	$pcomment = substr($prefix, 0, 2);
	if ($pcomment == "!!") {
		$fcomment = explode("!!", $prefix)[1];
	}

	$gettimezone = $API->comm("/system/clock/print");
	$timezone    = $gettimezone[0]['time-zone-name'];
	date_default_timezone_set($timezone);

	if (isset($remdata)) {
		if (strlen($idhr) > "0") {
			if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
				$API->write('/system/script/print', false);
				$API->write('?comment=mikhmon', false);
				$API->write('=.proplist=.id,owner,source,name');
				$ARREMD = $API->read();
				for ($i = 0; $i < count($ARREMD); $i++) {
					if (ros_match_day($ARREMD[$i], $idhr)) {
						$API->write('/system/script/remove', false);
						$API->write('=.id=' . $ARREMD[$i]['.id']);
						$READ = $API->read();
					}
				}
			}
		} elseif (strlen($idbl) > "0") {
			if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
				$API->write('/system/script/print', false);
				$API->write('?comment=mikhmon', false);
				$API->write('=.proplist=.id,owner,source,name');
				$ARREMD = $API->read();
				for ($i = 0; $i < count($ARREMD); $i++) {
					if (ros_match_month($ARREMD[$i], $idbl)) {
						$API->write('/system/script/remove', false);
						$API->write('=.id=' . $ARREMD[$i]['.id']);
						$READ = $API->read();
					}
				}
			}
		}
		echo "<script>window.location='./?report=selling&session=" . $session . "'</script>";
	}

	if ($pcomment == "!!") {
		$fprefix = "-comment-[" . $fcomment . "]";
	} elseif ($prefix != "") {
		$fprefix = "-prefix-[" . $prefix . "]";
	} else {
		$fprefix = "";
	}

	if (strlen($idhr) > "0") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getAllData = $API->comm("/system/script/print", array("?comment" => "mikhmon"));
			$getData = array();
			foreach ($getAllData as $row) {
				if (ros_match_day($row, $idhr)) {
					$getData[] = $row;
				}
			}
			$TotalReg = count($getData);
		}
		$filedownload = $idhr;
		$shf = "hidden";
		$shd = "inline-block";
	} elseif (strlen($idbl) > "0") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getAllData = $API->comm("/system/script/print", array("?comment" => "mikhmon"));
			$getData = array();
			foreach ($getAllData as $row) {
				if (ros_match_month($row, $idbl)) {
					$getData[] = $row;
				}
			}
			$TotalReg = count($getData);
		}
		$filedownload = $idbl;
		$shf = "hidden";
		$shd = "inline-block";
	} elseif ($idhr == "" || $idbl == "") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getData  = $API->comm("/system/script/print", array("?comment" => "mikhmon"));
			$TotalReg = count($getData);
		}
		$filedownload = "all";
		$shf = "text";
		$shd = "none";
	}

	// label header untuk tampilan
	$namaBulanArr = array(
		"01" => "Januari",
		"02" => "Februari",
		"03" => "Maret",
		"04" => "April",
		"05" => "Mei",
		"06" => "Juni",
		"07" => "Juli",
		"08" => "Agustus",
		"09" => "September",
		"10" => "Oktober",
		"11" => "November",
		"12" => "Desember"
	);

	if ($idhr != "") {
		$p = explode("-", $idhr);
		$labelHeader = $p[2] . " " . $namaBulanArr[$p[1]] . " " . $p[0];
	} elseif ($idbl != "") {
		$labelHeader = $namaBulanArr[substr($idbl, 0, 2)] . " " . substr($idbl, 2, 4);
	} else {
		$labelHeader = $filedownload;
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<title>.:: MIKHMON <?= $hotspotname; ?> ::.</title>
	<meta charset="utf-8">
	<meta http-equiv="cache-control" content="private" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
	<link rel="stylesheet" href="../css/tailwind.min.css?v=20261203">
	<style>
		#tbody td {
			padding: 0.5rem 0.75rem;
		}
		#tbody tr:nth-child(even) {
			background-color: #f8fafc;
		}
		@page {
			size: auto;
			margin: 10mm 8mm;
		}
		@media print {
			body {
				background: #ffffff !important;
				color: #0f172a !important;
			}
			.print-sheet {
				box-shadow: none !important;
				border: none !important;
				padding: 0 !important;
				max-width: 100% !important;
			}
			table { page-break-after: auto; }
			tr, td { page-break-inside: avoid; page-break-after: auto; }
			thead { display: table-header-group; }
			tfoot { display: table-footer-group; }
		}
	</style>
</head>

<body class="bg-slate-100 text-slate-800 min-h-screen py-6 px-4">
	<div class="max-w-5xl mx-auto">
		<div class="no-print flex items-center justify-between mb-4">
			<div class="text-xs font-medium text-slate-500">Print Preview &mdash; <?= $hotspotname; ?></div>
			<div class="flex items-center gap-2">
				<button onclick="window.print()" class="btn bg-primary"><i class="fa fa-print"></i> Print</button>
				<button onclick="window.close()" class="btn bg-secondary"><i class="fa fa-times"></i> Close</button>
			</div>
		</div>

		<script>
			function number_format(number, decimals, dec_point, thousands_sep) {
				number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
				var n = !isFinite(+number) ? 0 : +number,
					prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
					sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
					dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
					s = '',
					toFixedFix = function(n, prec) {
						var k = Math.pow(10, prec);
						return '' + (Math.round(n * k) / k).toFixed(prec);
					};
				s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
				if (s[0].length > 3) {
					s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
				}
				if ((s[1] || '').length < prec) {
					s[1] = s[1] || '';
					s[1] += new Array(prec - s[1].length + 1).join('0');
				}
				return s.join(dec);
			}

			window.onload = function() {
				var sum = 0;
				var cells = document.querySelectorAll("#tbody td:nth-child(6)");
				for (var i = 0; i < cells.length; i++)
					sum += parseFloat(cells[i].firstChild.data);

				var th = document.getElementById('total');
				<?php if ($currency == in_array($currency, $cekindo['indo'])) {
					echo 'th.innerHTML = "' . $currency . ' " + number_format(sum, 0, ",", ".");';
				} else {
					echo 'th.innerHTML = "' . $currency . ' " + number_format(sum, 2, ".", ",");';
				} ?>

				var tables = document.getElementsByTagName('tbody');
				var table = tables[tables.length - 1];
				var rows = table.rows;
				for (var i = 0, td; i < rows.length; i++) {
					td = document.createElement('td');
					td.className = 'px-3 py-2 border-b border-slate-200 text-slate-500';
					td.appendChild(document.createTextNode(i + 1));
					rows[i].insertBefore(td, rows[i].firstChild);
				}

				window.print();
			}
		</script>

		<div class="print-sheet bg-white rounded-2xl border border-slate-200 shadow-card p-6 sm:p-8">
			<div class="flex flex-wrap items-start justify-between gap-4 pb-5 mb-5 border-b border-slate-200">
				<div>
					<div class="text-xs font-semibold uppercase tracking-wider text-indigo-600">MIKHMON Selling Report</div>
					<h1 class="text-xl font-bold text-slate-900 mt-1"><?= $hotspotname ?></h1>
					<p class="text-xs text-slate-500 mt-1"><?= $_selling_report ?> &middot; <span class="font-semibold text-slate-700"><?= $trange . $labelHeader . $fprefix; ?></span></p>
				</div>
				<div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-2.5 text-right">
					<div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-500"><?= $_total ?></div>
					<div id="total" class="text-lg font-bold text-indigo-700 mt-0.5">-</div>
				</div>
			</div>

			<div class="overflow-x-auto rounded-xl border border-slate-200">
				<table id="dataTable" class="w-full border-collapse text-xs text-left">
					<thead>
						<tr class="bg-slate-100 text-slate-600 uppercase text-[11px] tracking-wider">
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200">No</th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200"><?= $_date ?></th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200"><?= $_time ?></th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200"><?= $_user_name ?></th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200"><?= $_profile ?></th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200"><?= $_comment ?></th>
							<th class="px-3 py-2.5 font-semibold border-b border-slate-200 text-right"><?= $_price; ?></th>
						</tr>
					</thead>

					<tbody id="tbody" class="divide-y divide-slate-100 text-slate-700">
					<?php
					if ($fcomment != "" || $pcomment == "!!") {
						for ($i = 0; $i < $TotalReg; $i++) {
							$getname = explode("-|-", $getData[$i]['name']);
							if (strpos($getname[8], $fcomment) !== false) {
								echo "<tr>";
								echo "<td>" . $getname[0] . "</td>";
								echo "<td>" . $getname[1] . "</td>";
								echo "<td>" . $getname[2] . "</td>";
								echo "<td>" . $getname[7] . "</td>";
								echo "<td>" . $getname[8] . "</td>";
								echo "<td style='text-align:right;'>" . $getname[3] . "</td>";
								echo "</tr>";
							}
						}
					} elseif ($prefix != "") {
						for ($i = 0; $i < $TotalReg; $i++) {
							$getname = explode("-|-", $getData[$i]['name']);
							if (substr($getname[2], 0, strlen($prefix)) == $prefix) {
								echo "<tr>";
								echo "<td>" . $getname[0] . "</td>";
								echo "<td>" . $getname[1] . "</td>";
								echo "<td>" . $getname[2] . "</td>";
								echo "<td>" . $getname[7] . "</td>";
								echo "<td>" . $getname[8] . "</td>";
								echo "<td style='text-align:right;'>" . $getname[3] . "</td>";
								echo "</tr>";
							}
						}
					} elseif ($rangeRaw != "") {
						// $rangeRaw = "1-15", pisah pakai explode biasa
						$rangeParts = explode('-', $rangeRaw);
						$x = (int)$rangeParts[0];
						$y = (int)$rangeParts[1];
						$rangeArr = range($x, $y);

						for ($i = 0; $i < $TotalReg; $i++) {
							$getname   = explode("-|-", $getData[$i]['name']);
							$isoDate   = ros_row_iso_date($getData[$i]) ?: $getname[0];
							$dateParts = explode("-", $isoDate);
							$day       = isset($dateParts[2]) ? (int)$dateParts[2] : 0;

							if (in_array($day, $rangeArr)) {
								echo "<tr>";
								echo "<td>" . $getname[0] . "</td>";
								echo "<td>" . $getname[1] . "</td>";
								echo "<td>" . $getname[2] . "</td>";
								echo "<td>" . $getname[7] . "</td>";
								echo "<td>" . $getname[8] . "</td>";
								echo "<td style='text-align:right;'>" . $getname[3] . "</td>";
								echo "</tr>";
							}
						}
					} else {
						for ($i = 0; $i < $TotalReg; $i++) {
							$getname = explode("-|-", $getData[$i]['name']);
							echo "<tr>";
							echo "<td>" . $getname[0] . "</td>";
							echo "<td>" . $getname[1] . "</td>";
							echo "<td>" . $getname[2] . "</td>";
							echo "<td>" . $getname[7] . "</td>";
							echo "<td>" . $getname[8] . "</td>";
							echo "<td style='text-align:right;'>" . $getname[3] . "</td>";
							echo "</tr>";

							$isoDate = ros_row_iso_date($getData[$i]) ?: $getname[0];
							$dataresume .= $isoDate . '|' . $getname[3] . ';';
							$totalresume += $getname[3];
							$_SESSION['dataresume'] = $dataresume;
							$_SESSION['totalresume'] = $TotalReg . '/' . $totalresume;
						}
					}
					?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</body>

</html>
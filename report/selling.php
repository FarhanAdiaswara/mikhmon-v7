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

	$idhrRaw = isset($_GET['idhr']) ? $_GET['idhr'] : '';
	$idblRaw = isset($_GET['idbl']) ? $_GET['idbl'] : '';
	$idhr = ($idhrRaw != "") ? (ros_date_to_iso($idhrRaw) ?: $idhrRaw) : "";
	$parsedBl = ($idblRaw != "") ? ros_parse_idbl($idblRaw) : null;
	$idbl = ($parsedBl !== null) ? $parsedBl['idbl'] : $idblRaw;
	$idbl2 = ($idhr != "" && strpos($idhr, "-") !== false) ? (explode("-", $idhr)[1] . explode("-", $idhr)[0]) : date("m") . date("Y");
	if ($idhr != "") {
		$_SESSION['report'] = "&idhr=" . $idhr;
	} elseif ($idbl != "") {
		$_SESSION['report'] = "&idbl=" . $idbl;
	} else {
		$_SESSION['report'] = "";
	}
	$_SESSION['idbl'] = $idbl;
	$remdata = ($_POST['remdata']);
	$prefix = $_GET['prefix'];


	$gettimezone = $API->comm("/system/clock/print");
	$timezone = $gettimezone[0]['time-zone-name'];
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

	if ($prefix != "") {
		$fprefix = "-prefix-[" . $prefix . "]";
	} else {
		$fprefix = "";
	}
	if (strlen($idhr) > "0") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getAllData = $API->comm("/system/script/print", array(
				"?comment" => "mikhmon",
			));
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
			$getAllData = $API->comm("/system/script/print", array(
				"?comment" => "mikhmon",
			));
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
			$getData = $API->comm("/system/script/print", array(
				"?comment" => "mikhmon",
			));
			$TotalReg = count($getData);
		}
		$filedownload = "all";
		$shf = "text";
		$shd = "none";
	}
}
?>
<script>
	function downloadCSV(csv, filename) {
		var csvFile;
		var downloadLink;
		// CSV file
		csvFile = new Blob([csv], {
			type: "text/csv"
		});
		// Download link
		downloadLink = document.createElement("a");
		// File name
		downloadLink.download = filename;
		// Create a link to the file
		downloadLink.href = window.URL.createObjectURL(csvFile);
		// Hide download link
		downloadLink.style.display = "none";
		// Add the link to DOM
		document.body.appendChild(downloadLink);
		// Click download link
		downloadLink.click();
	}

	function exportTableToCSV(filename) {
		var csv = [];
		var rows = document.querySelectorAll("#dataTable tr");

		for (var i = 0; i < rows.length; i++) {
			var row = [],
				cols = rows[i].querySelectorAll("td, th");
			for (var j = 0; j < cols.length; j++)
				row.push(cols[j].innerText);
			csv.push(row.join(","));
		}
		// Download CSV file
		downloadCSV(csv.join("\n"), filename);
	}

	// https://stackoverflow.com/questions/33218607/use-inline-css-to-apply-usd-currency-format-within-html-table
	function number_format(number, decimals, dec_point, thousands_sep) {

		number = (number + '')
			.replace(/[^0-9+\-Ee.]/g, '');
		var n = !isFinite(+number) ? 0 : +number,
			prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
			sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
			dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
			s = '',
			toFixedFix = function(n, prec) {
				var k = Math.pow(10, prec);
				return '' + (Math.round(n * k) / k)
					.toFixed(prec);
			};
		// Fix for IE parseFloat(0.55).toFixed(0) = 0;
		s = (prec ? toFixedFix(n, prec) : '' + Math.round(n))
			.split('.');
		if (s[0].length > 3) {
			s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
		}
		if ((s[1] || '')
			.length < prec) {
			s[1] = s[1] || '';
			s[1] += new Array(prec - s[1].length + 1)
				.join('0');
		}
		return s.join(dec);
	}

	window.onload = function() {
		var sum = 0;
		var dataTable = document.getElementById("selling");

		// use querySelector to find all second table cells
		var cells = document.querySelectorAll("td + td + td + td + td + td");
		for (var i = 0; i < cells.length; i++)
			sum += parseFloat(cells[i].firstChild.data);

		var th = document.getElementById('total');
		<?php if ($currency == in_array($currency, $cekindo['indo'])) {
			echo 'th.innerHTML = "' . $currency . ' " + number_format(th.innerHTML + (sum),"","",".") ;';
		} else {
			echo 'th.innerHTML = "' . $currency . ' " + number_format(th.innerHTML + (sum),2,".",",") ;';
		} ?>

		var tables = document.getElementsByTagName('tbody');
		var table = tables[tables.length - 1];
		var rows = table.rows;
		for (var i = 0, td; i < rows.length; i++) {
			td = document.createElement('td');
			td.appendChild(document.createTextNode(i + 1));
			rows[i].insertBefore(td, rows[i].firstChild);
		}
	}
</script>

<script>
	$(document).ready(function() {
		$("#openResume").click(function() {
			notify("Calculating data");
			window.location = "./?report=resume-report&idbl=<?= $idbl; ?>&session=<?= $session; ?>"
		});
	});
</script>
<div class="row">
	<div class="col-12">
		<div class="card">
			<div class="card-header">
				<h3><i class="fa fa-money"></i> <?= $_selling_report ?>
					<?php
					if ($idhr != "") {
						// tampilkan tanggal dari idhr "2026-05-08"
						$namaBulanArr = array("01" => "Januari", "02" => "Februari", "03" => "Maret", "04" => "April", "05" => "Mei", "06" => "Juni", "07" => "Juli", "08" => "Agustus", "09" => "September", "10" => "Oktober", "11" => "November", "12" => "Desember");
						$parts = explode("-", $idhr);
						echo $parts[2] . " " . $namaBulanArr[$parts[1]] . " " . $parts[0];
					} elseif ($idbl != "") {
						// tampilkan bulan tahun dari idbl "052026"
						$namaBulanArr = array("01" => "Januari", "02" => "Februari", "03" => "Maret", "04" => "April", "05" => "Mei", "06" => "Juni", "07" => "Juli", "08" => "Agustus", "09" => "September", "10" => "Oktober", "11" => "November", "12" => "Desember");
						$blnKey = substr($idbl, 0, 2);
						$thnVal = substr($idbl, 2, 4);
						echo $namaBulanArr[$blnKey] . " " . $thnVal;
					}
					if ($prefix != "") {
						echo " prefix [" . $prefix . "]";
					}
					?>
					<small id="loader" style="display: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?> </i></small>
				</h3>
			</div>
			<div class="card-body space-y-3">
				<div class="flex flex-wrap items-center gap-2">
					<input id="filterTable" type="text" class="form-control max-w-[200px]" placeholder="<?= $_search ?>">
					<button name="help" class="btn bg-secondary" onclick="location.href='#help';" title="Help"><i class="fa fa-question-circle"></i> <?= $_help ?></button>
					<button class="btn bg-primary" onclick="exportTableToCSV('report-mikhmon-<?= $filedownload . $fprefix; ?>.csv')" title="Download selling report"><i class="fa fa-download"></i> CSV</button>
					<button class="btn bg-primary" onclick="location.href='./?report=selling&session=<?= $session; ?>';" title="Reload all data"><i class="fa fa-search"></i> <?= $_all ?></button>
					<?php
					$namaBulanArr = array("01" => "Januari", "02" => "Februari", "03" => "Maret", "04" => "April", "05" => "Mei", "06" => "Juni", "07" => "Juli", "08" => "Agustus", "09" => "September", "10" => "Oktober", "11" => "November", "12" => "Desember");

					if (!empty($idbl)) {
						echo '<button name="resume" id="openResume" class="btn bg-primary" title="Resume Report"><i class="fa fa-area-chart"></i> ' . $_resume . '</button>';
					} else {
						$blnKey  = substr($idbl2, 0, 2);   // "05"
						$thnVal  = substr($idbl2, 2, 4);   // "2026"
						$lblBulan = isset($namaBulanArr[$blnKey]) ? $namaBulanArr[$blnKey] . " " . $thnVal : $idbl2;
						echo '<a class="btn bg-primary" href="./?report=selling&idbl=' . $idbl2 . '&session=' . $session . '" title="Show ' . $lblBulan . '"><i class="fa fa-search"></i> ' . $lblBulan . '</a>';
					}
					?>
					<button name="print" class="btn bg-primary" onclick="window.open('./report/print.php?<?= explode("?report=selling&", $url)[1] ?>','_blank');" title="Print"><i class="fa fa-print"></i> <?= $_print ?></button>
					<?php
					$namaBulanArr = array("01" => "Januari", "02" => "Februari", "03" => "Maret", "04" => "April", "05" => "Mei", "06" => "Juni", "07" => "Juli", "08" => "Agustus", "09" => "September", "10" => "Oktober", "11" => "November", "12" => "Desember");

					if ($idhr != "") {
						$parts = explode("-", $idhr);
						$labelDelete = $parts[2] . " " . $namaBulanArr[$parts[1]] . " " . $parts[0];
					} elseif ($idbl != "") {
						$blnKey = substr($idbl, 0, 2);
						$thnVal = substr($idbl, 2, 4);
						$labelDelete = isset($namaBulanArr[$blnKey]) ? $namaBulanArr[$blnKey] . " " . $thnVal : $idbl;
					} else {
						$labelDelete = $filedownload;
					}
					?>
					<button style="display: <?= $shd; ?>;" name="remdata" class="btn bg-danger" onclick="location.href='#remdata';" title="Delete Data <?= $labelDelete; ?>">
						<i class="fa fa-trash"></i> <?= $_delete_data . ' ' . $labelDelete; ?>
					</button>
					<button id="remSelected" style="display: none;" class="btn bg-red" onclick="MikhmonRemoveReportSelected()"><i class="fa fa-trash"></i> <span id="selected"></span> <?= $_selected ?></button>
				</div>

				<div class="grid grid-cols-2 sm:grid-cols-4 gap-2 max-w-2xl">
					<select class="form-control" title="<?= $_days ?>" id="D">
						<?php
						$parts = ($idhr != "") ? explode("-", $idhr) : [];
						$day   = isset($parts[2]) ? $parts[2] : "";

						if ($day != "") {
							echo "<option value='" . $day . "'>" . $day . "</option>";
						}
						echo "<option value=''>Day</option>";
						for ($x = 1; $x <= 31; $x++) {
							$xp = str_pad($x, 2, "0", STR_PAD_LEFT);
							echo "<option value='" . $xp . "'>" . $xp . "</option>";
						}
						?>
					</select>

					<select class="form-control" title="Month" id="M">
						<?php
						$idbls = array(1 => "01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
						$idblf = array(1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

						$month  = isset($parts[1]) ? $parts[1] : "";
						$month1 = ($idbl != "") ? substr($idbl, 0, 2) : "";

						if ($month != "") {
							$fm = array_search($month, $idbls);
							echo "<option value='" . $month . "'>" . $idblf[$fm] . "</option>";
						} elseif ($month1 != "") {
							$fm = array_search($month1, $idbls);
							echo "<option value='" . $month1 . "'>" . $idblf[$fm] . "</option>";
						} else {
							echo "<option value='" . $idbls[date("n")] . "'>" . $idblf[date("n")] . "</option>";
						}
						for ($x = 1; $x <= 12; $x++) {
							echo "<option value='" . $idbls[$x] . "'>" . $idblf[$x] . "</option>";
						}
						?>
					</select>

					<select class="form-control" title="Year" id="Y">
						<?php
						$year  = isset($parts[0]) ? $parts[0] : "";
						$year1 = ($idbl != "") ? substr($idbl, 2, 4) : "";

						if ($year != "") {
							echo "<option value='" . $year . "'>" . $year . "</option>";
						} elseif ($year1 != "") {
							echo "<option value='" . $year1 . "'>" . $year1 . "</option>";
						} else {
							echo "<option value='" . date("Y") . "'>" . date("Y") . "</option>";
						}
						for ($Y = 2018; $Y <= date("Y"); $Y++) {
							if ($Y == date("Y") && $year == "" && $year1 == "") {
							} else {
								echo "<option value='" . $Y . "'>" . $Y . "</option>";
							}
						}
						?>
					</select>

					<button type="button" class="btn bg-primary w-full" onclick="filterR(); loader();"><i class="fa fa-filter"></i> Filter</button>
				</div>

				<script type="text/javascript">
					function filterR() {
						var D = document.getElementById('D').value;
						var M = document.getElementById('M').value;
						var Y = document.getElementById('Y').value;
						var X = document.getElementById('filterTable').value;

						if (D !== "") {
							window.location = './?report=selling&idhr=' + Y + '-' + M + '-' + D + '&prefix=' + X + '&session=<?= $session; ?>';
						} else {
							window.location = './?report=selling&idbl=' + M + Y + '&prefix=' + X + '&session=<?= $session; ?>';
						}
					}
				</script>

				<div class="overflow box-bordered" style="max-height: 70vh">
						<table id="dataTable" class="table table-bordered table-hover text-nowrap">
							<thead class="thead-light">
								<tr>
									<th colspan=5><?= $_selling_report ?> <?= $filedownload . $fprefix; ?><b style="font-size:0;">,,,,</b></th>
									<th style="text-align:right;"><?= $_total ?></th>
									<th style="text-align:right;" id="total"></th>
								</tr>
								<tr>
									<th>No</th>
									<th><?= $_date ?></th>
									<th><?= $_time ?></th>
									<th><?= $_user_name ?></th>
									<th><?= $_profile ?></th>
									<th><?= $_comment ?></th>
									<th style="text-align:right;"> <?= $_price ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								if ($prefix != "") {
									for ($i = 0; $i < $TotalReg; $i++) {
										$getname = explode("-|-", $getData[$i]['name']);
										if (substr($getname[2], 0, strlen($prefix)) == $prefix) {
											echo "<tr>";
											echo "<td>";
											$tgl = $getname[0];
											echo $tgl;
											echo "</td>";
											echo "<td>";
											$ltime = $getname[1];
											echo $ltime;
											echo "</td>";
											echo "<td>";
											$username = $getname[2];
											echo $username;
											echo "</td>";
											echo "<td>";
											$profile = $getname[7];
											echo $profile;
											echo "</td>";
											echo "<td>";
											$comment = $getname[8];
											echo $comment;
											echo "</td>";
											echo "<td style='text-align:right;'>";
											$price = $getname[3];
											echo $price;
											echo "</td>";
											echo "</tr>";
										}
									}
								} else {
									for ($i = 0; $i < $TotalReg; $i++) {
										$getname = explode("-|-", $getData[$i]['name']);
										echo "<tr>";
										echo "<td>";
										$tgl = $getname[0];
										echo $tgl;
										echo "</td>";
										echo "<td>";
										$ltime = $getname[1];
										echo $ltime;
										echo "</td>";
										echo "<td>";
										$username = $getname[2];
										echo $username;
										echo "</td>";
										echo "<td>";
										$profile = $getname[7];
										echo $profile;
										echo "</td>";
										echo "<td>";
										$comment = $getname[8];
										echo $comment;
										echo "</td>";
										echo "<td style='text-align:right;'>";
										$price = $getname[3];
										echo $price;
										echo "</td>";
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

		<!-- Modal -->
		<div class="modal-window" id="remdata" aria-hidden="true">
			<div>
				<header>
					<h1><?= $_confirm ?></h1>
				</header>
				<a href="#" title="Close" class="modal-close">&times;</a>
				<p class="text-sm text-slate-600 dark:text-slate-300 mb-5">
					<?= $_delete_report ?>
				</p>
				<form autocomplete="off" method="post" action="">
					<div class="flex items-center justify-center gap-2">
						<button type="submit" name="remdata" title="Yes" class="btn bg-danger px-5">Yes</button>
						<a class="btn bg-secondary px-5" href="#" title="Close">No</a>
					</div>
				</form>
			</div>
		</div>
		<div class="modal-window" id="help" aria-hidden="true">
			<div>
				<header>
					<h1><?= $_help ?></h1>
				</header>
				<a href="#" title="Close" class="modal-close">&times;</a>
				<p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
					<?= $_help_report ?>
				</p>
			</div>
		</div>
	</div>
</div>
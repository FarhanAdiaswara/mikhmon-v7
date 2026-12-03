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
	$remdata = ($_POST['remdata']);


	if (strlen($idhr) > "0") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$API->write('/system/script/print', false);
			$API->write('?=comment=mikhmon');
			$ALLARRAY = $API->read();
			$API->disconnect();
			$ARRAY = array();
			foreach ($ALLARRAY as $row) {
				if (ros_match_day($row, $idhr)) {
					$ARRAY[] = $row;
				}
			}
		}
		$filedownload = $idhr;
		$shf = "hidden";
		$shd = "text";
	} elseif (strlen($idbl) > "0") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$API->write('/system/script/print', false);
			$API->write('?=comment=mikhmon');
			$ALLARRAY = $API->read();
			$API->disconnect();
			$ARRAY = array();
			foreach ($ALLARRAY as $row) {
				if (ros_match_month($row, $idbl)) {
					$ARRAY[] = $row;
				}
			}
		}
		$filedownload = $idbl;
		$shf = "hidden";
		$shd = "text";
	} elseif ($idhr == "" || $idbl == "") {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$API->write('/system/script/print', false);
			$API->write('?=comment=mikhmon');
			$ARRAY = $API->read();
			$API->disconnect();
		}
		$filedownload = "all";
		$shf = "text";
		$shd = "hidden";
	}
}
?>
		<script>
			function downloadCSV(csv, filename) {
			  var csvFile;
			  var downloadLink;
			  // CSV file
			  csvFile = new Blob([csv], {type: "text/csv"});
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
			      var row = [], cols = rows[i].querySelectorAll("td, th");
			   for (var j = 0; j < cols.length; j++)
            row.push(cols[j].innerText);
        csv.push(row.join(","));
        }
        // Download CSV file
        downloadCSV(csv.join("\n"), filename);
        }

		</script>
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
	<h3><i class=" fa fa-align-justify"></i> User Log <?= $idhr . $idbl; ?></h3>
</div>
<div class="card-body space-y-4">
		<div class="flex flex-wrap items-center gap-2">
		  <input id="filterTable" type="text" class="form-control max-w-[200px]" placeholder="Search..">
		  <button class="btn bg-primary" onclick="exportTableToCSV('user-log-mikhmon-<?= $filedownload; ?>.csv')" title="Download user log"><i class="fa fa-download"></i> CSV</button>
		  <button class="btn bg-primary" onclick="location.href='./?report=userlog&session=<?= $session; ?>';" title="Reload all data"><i class="fa fa-search"></i> <?= $_all ?></button>
		</div>
		<div class="grid grid-cols-2 sm:grid-cols-4 gap-2 max-w-2xl">
			<select class="form-control" title="Day" id="D">
				<?php
				$parts = ($idhr != "") ? explode("-", $idhr) : [];
				$day = isset($parts[2]) ? $parts[2] : "";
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
				$month = isset($parts[1]) ? $parts[1] : "";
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
				$year = isset($parts[0]) ? $parts[0] : "";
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
			<button type="button" class="btn bg-primary w-full" onclick="filterR();"><i class="fa fa-filter"></i> Filter</button>
		</div>
		<script type="text/javascript">
			function filterR(){
				var D = document.getElementById('D').value;
				var M = document.getElementById('M').value;
				var Y = document.getElementById('Y').value;

				if(D !== ""){
					window.location='./?report=userlog&idhr='+Y+'-'+M+'-'+D+'&session=<?= $session; ?>';
				}else{
					window.location='./?report=userlog&idbl='+M+Y+'&session=<?= $session; ?>';
				}
			}
		</script>
		<div class="overflow box-bordered" style="max-height: 75vh;">
			<table id="dataTable" class="table table-bordered table-hover text-nowrap">
				<thead>
				<tr>
				  <th colspan=6 >User Log <?= $filedownload; ?></th>
				</tr>
				<tr>
					<th ><?= $_date ?></th>
					<th ><?= $_time ?></th>
					<th ><?= $_user_name ?></th>
					<th >address</th>
					<th >Mac Address</th>
					<th ><?= $_validity ?></th>
				</tr>
				</thead>
				<tbody>
				<?php
			$TotalReg = count($ARRAY);

			for ($i = 0; $i < $TotalReg; $i++) {
				$regtable = $ARRAY[$i];
				echo "<tr>";
				echo "<td>";
				$getname = explode("-|-", $regtable['name']);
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
				$addr = $getname[4];
				echo $addr;
				echo "</td>";
				echo "<td>";
				$mac = $getname[5];
				echo $mac;
				echo "</td>";
				echo "<td>";
				$val = $getname[6];
				echo $val;
				echo "</td>";
				echo "</tr>";
			}
			?>
				</tbody>
			</table>
		</div>
</div>
</div>
</div>
</div>

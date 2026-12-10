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

	$idhr = $_GET['idhr'];
	$idbl = $_GET['idbl'];

	$monthNames = array(1 => "January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December");
	$monthValues = array(1 => "01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
	$monthAbbr = array("jan", "feb", "mar", "apr", "may", "jun", "jul", "aug", "sep", "oct", "nov", "dec");

	// format lama MMMYYYY (nov2026) -> MMYYYY (112026)
	if (strlen($idbl) > 0) {
		$pos = array_search(strtolower(substr($idbl, 0, 3)), $monthAbbr);
		if ($pos !== false) {
			$idbl = $monthValues[$pos + 1] . substr($idbl, 3);
		}
	}

	$idhrParts = explode("-", str_replace("/", "-", $idhr));
	$idbl2 = (isset($idhrParts[1]) ? preg_replace('/\D/', '', $idhrParts[1]) : "") . (isset($idhrParts[0]) ? preg_replace('/\D/', '', $idhrParts[0]) : "");
	if ($idhr != ""){
		$_SESSION['report'] = "&idhr=".$idhr;
	} elseif ($idbl != ""){
		$_SESSION['report'] = "&idbl=".$idbl;
	} else {
		$_SESSION['report'] = "";
	}
	$_SESSION['idbl'] = $idbl;
	$remdata = ($_POST['remdata']);
	$prefix = $_GET['prefix'];

	// nilai terpilih untuk filter tanggal/bulan/tahun
	$selDay = isset($idhrParts[2]) ? preg_replace('/\D/', '', $idhrParts[2]) : "";
	$selMonth = isset($idhrParts[1]) ? preg_replace('/\D/', '', $idhrParts[1]) : "";
	$selYear = isset($idhrParts[0]) ? preg_replace('/\D/', '', $idhrParts[0]) : "";
	if ($selMonth === "" && strlen($idbl) > 0) {
		$selMonth = preg_replace('/\D/', '', substr($idbl, 0, 2));
		$selYear = preg_replace('/\D/', '', substr($idbl, 2));
	}
	if ($selMonth === "" || !isset($monthNames[(int)$selMonth])) {
		$selMonth = $monthValues[date("n")];
	}
	if (strlen($selYear) !== 4) {
		$selYear = date("Y");
	}

	$gettimezone = $API->comm("/system/clock/print");
	$timezone = $gettimezone[0]['time-zone-name'];
	date_default_timezone_set($timezone);

	if (isset($remdata)) {
		if (strlen($idhr) > 0) {
			if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
				$API->write('/system/script/print', false);
				$API->write('?source=' . $idhr . '', false);
				$API->write('=.proplist=.id');
				$ARREMD = $API->read();
				for ($i = 0; $i < count($ARREMD); $i++) {
					$API->write('/system/script/remove', false);
					$API->write('=.id=' . $ARREMD[$i]['.id']);
					$READ = $API->read();

				}
			}
		} elseif (strlen($idbl) > 0) {
			if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
				$API->write('/system/script/print', false);
				$API->write('?owner=' . $idbl . '', false);
				$API->write('=.proplist=.id');
				$ARREMD = $API->read();
				for ($i = 0; $i < count($ARREMD); $i++) {
					$API->write('/system/script/remove', false);
					$API->write('=.id=' . $ARREMD[$i]['.id']);
					$READ = $API->read();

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
	if (strlen($idhr) > 0) {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getData = $API->comm("/system/script/print", array(
				"?source" => "$idhr",
			));
			$TotalReg = count($getData);
		}
		$filedownload = $idhr;
		$shf = "hidden";
		$shd = "inline-block";
	} elseif (strlen($idbl) > 0) {
		if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
			$getData = $API->comm("/system/script/print", array(
				"?owner" => "$idbl",
			));
			$TotalReg = count($getData);
		}
		$filedownload = $idbl;
		$shf = "hidden";
		$shd = "inline-block";
	} else {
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

	// judul laporan dengan nama bulan
	$reportPeriod = "";
	if (strlen($idhr) > 0) {
		$reportPeriod = (int)$selDay . " " . $monthNames[(int)$selMonth] . " " . $selYear;
	} elseif (strlen($idbl) > 0) {
		$reportPeriod = $monthNames[(int)$selMonth] . " " . $selYear;
	}
	$reportTitle = trim($_selling_report . " " . $reportPeriod);
	if ($prefix != "") {
		$reportTitle .= " prefix [" . $prefix . "]";
	}

	// URL untuk tombol print / resume / download (aman untuk JS)
	$printUrl = './report/print.php?' . http_build_query(array_filter(array(
		'idhr' => $idhr, 'idbl' => $idbl, 'prefix' => $prefix, 'session' => $session
	), function ($v) { return $v !== ""; }));
	$resumeUrl = './?report=resume-report&idbl=' . $idbl . '&session=' . $session;
	$csvName = 'report-mikhmon-' . $filedownload . $fprefix . '.csv';
	$jsFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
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
        
		window.onload=function() {
          var table = document.getElementById("dataTable");
          if (!table) { return; }
          var tbody = table.querySelector("tbody");
          var rows = tbody ? tbody.rows : [];
          var sum = 0;

          // hitung total dari kolom harga (kolom terakhir) pada tabel laporan saja
          for (var i = 0; i < rows.length; i++) {
            var cells = rows[i].querySelectorAll("td");
            var priceCell = cells[cells.length - 1];
            if (!priceCell) { continue; }
            var price = parseFloat((priceCell.textContent || "").trim());
            if (!isNaN(price)) { sum += price; }
          }

          var th = document.getElementById('total');
          if (th) {
    <?php if (in_array($currency, $cekindo['indo'])) { ?>
            th.innerHTML = <?= json_encode($currency . " ", $jsFlags); ?> + number_format(sum, "", "", ".");
    <?php } else { ?>
            th.innerHTML = <?= json_encode($currency . " ", $jsFlags); ?> + number_format(sum, 2, ".", ",");
    <?php } ?>
          }

          // nomor urut kolom No. pada tbody tabel ini
          for (var i = 0; i < rows.length; i++) {
            var td = document.createElement('td');
            td.appendChild(document.createTextNode(i + 1));
            rows[i].insertBefore(td, rows[i].firstChild);
          }
        }
		</script>

<script>
$(document).ready(function(){
  $("#openResume").click(function(){
    notify("Calculating data");
    window.location = <?= json_encode($resumeUrl, $jsFlags); ?>
  });
});
</script>
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
	<h3><i class=" fa fa-money"></i> <?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?> <small id="loader" style="display: none;" ><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?> </i></small></h3>
</div>
<div class="card-body">
<div class="row">
	<div class="row">
	<div class="col-12">
		<div style="padding-bottom: 5px; padding-top: 5px;">
		  <input id="filterTable" type="text" class="form-control" style="float:left; margin-top: 6px; max-width: 150px;" placeholder="<?= $_search ?>">&nbsp;
		  <button name="help" class="btn bg-primary" onclick="location.href='#help';" title="Help"><i class="fa fa-question"></i> <?= $_help ?></button>
		  <button class="btn bg-primary" onclick='exportTableToCSV(<?= json_encode($csvName, $jsFlags); ?>)' title="Download selling report"><i class="fa fa-download"></i> CSV</button>
			<button class="btn bg-primary" onclick="location.href='./?report=selling&session=<?= $session; ?>';" title="Reload all data"><i class="fa fa-search"></i> <?= $_all ?></button>
			<?php if(!empty($idbl)){echo '<button name="resume" id="openResume" class="btn bg-primary" title="Resume Report"><i class="fa fa-area-chart"></i> '.$_resume.'</button>';}else{
				$mm = (int)substr($idbl2, 0, 2);
				$allLabel = (isset($monthNames[$mm]) ? $monthNames[$mm] : substr($idbl2, 0, 2)) . ' ' . substr($idbl2, 2, 4);
				echo '<a class="btn bg-primary" href="./?report=selling&idbl='.urlencode($idbl2).'&session='.urlencode($session).'" title="Show '.htmlspecialchars($allLabel, ENT_QUOTES, 'UTF-8').'"><i class="fa fa-search"></i> '.htmlspecialchars($allLabel, ENT_QUOTES, 'UTF-8').'</a>';}?>
		  <button name="print" class="btn bg-primary" onclick='window.open(<?= json_encode($printUrl, $jsFlags); ?>, "_blank");' title="Print"><i class="fa fa-print"></i> <?= $_print ?></button>
		  <button style="display: <?= $shd; ?>;" name="remdata" class="btn bg-danger" onclick="location.href='#remdata';" title="Delete Data <?= htmlspecialchars($filedownload, ENT_QUOTES, 'UTF-8'); ?>"><i class="fa fa-trash"></i> <?= $_delete_data.' '. htmlspecialchars($filedownload, ENT_QUOTES, 'UTF-8'); ?></button>
		  <button  id="remSelected" style="display: none;" class="btn bg-red" onclick="MikhmonRemoveReportSelected()"><i class="fa fa-trash"></i> <span id="selected"></span> <?= $_selected ?></button>
		</div>
	</div>
	</div>
		<div class="input-group mr-b-10">
			<div class="input-group-1 col-box-2">
			<select style="padding:5px;" class="group-item group-item-l" title="<?= $_days ?>" id="D">
        			<?php
					echo "<option value=''" . ($selDay === "" ? " selected" : "") . ">Day</option>";
					for ($x = 1; $x <= 31; $x++) {
						$d = str_pad($x, 2, "0", STR_PAD_LEFT);
						echo "<option value='" . $d . "'" . ($d === $selDay ? " selected" : "") . ">" . $d . "</option>";
					}
					?>
    		</select>
			</div>
			<div class="input-group-2 col-box-4">
			<select style="padding:5px;" class="group-item group-item-md" title="Month" id="M">
        			<?php
					for ($x = 1; $x <= 12; $x++) {
						echo "<option value='" . $monthValues[$x] . "'" . ($monthValues[$x] === $selMonth ? " selected" : "") . ">" . $monthNames[$x] . "</option>";
					}
					?>
    		</select>
			</div>
			<div class="input-group-2 col-box-3">
			<select style="padding:5px;" class="group-item group-item-md" title="Year" id="Y">
        			<?php
					$yearEnd = (int)date("Y");
					if ($selYear !== "" && ((int)$selYear < 2018 || (int)$selYear > $yearEnd)) {
						echo "<option value='" . htmlspecialchars($selYear, ENT_QUOTES, 'UTF-8') . "' selected>" . htmlspecialchars($selYear, ENT_QUOTES, 'UTF-8') . "</option>";
					}
					for ($Y = 2018; $Y <= $yearEnd; $Y++) {
						echo "<option value='" . $Y . "'" . ((string)$Y === $selYear ? " selected" : "") . ">" . $Y . "</option>";
					}
					?>
    		</select>
			</div>
            <div class="input-group-2 col-box-3">
				<div style="padding:3.5px;"  class="group-item group-item-r text-center pointer" onclick="filterR(); loader();"><i class="fa fa-search"></i> Filter</div>
			</div>
			<script type="text/javascript">
				
				function filterR(){
					var D = document.getElementById('D').value;
					var M = document.getElementById('M').value;
					var Y = document.getElementById('Y').value;
					var X = encodeURIComponent(document.getElementById('filterTable').value);
					var S = <?= json_encode($session, $jsFlags); ?>;

					if(D !== ""){
						window.location='./?report=selling&idhr='+Y+'-'+M+'-'+D+'&prefix='+X+'&session='+S;
					}else{
						window.location='./?report=selling&idbl='+M+Y+'&prefix='+X+'&session='+S;
					}
					
				}
			</script>
		</div>
		  <div class="overflow box-bordered" style="max-height: 70vh">
			<table id="dataTable" class="table table-bordered table-hover text-nowrap">
				<thead class="thead-light">
				<tr>
				  <th colspan=5 ><?= $_selling_report ?> <?= htmlspecialchars($filedownload . $fprefix, ENT_QUOTES, 'UTF-8'); ?><b style="font-size:0;">,,,,</b></th>
				  <th style="text-align:right;"><?= $_total ?></th>
				  <th style="text-align:right;" id="total"></th>
				</tr>
				<tr>
				  <th >No.</th>
					<th ><?= $_date ?></th>
					<th ><?= $_time ?></th>
					<th ><?= $_user_name ?></th>
					<th ><?= $_profile ?></th>
					<th ><?= $_comment ?></th>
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
				
				$dataresume .= $getname[0].$getname[3];
				$totalresume += $getname[3];
				$_SESSION['dataresume'] = $dataresume;
				$_SESSION['totalresume'] = $TotalReg.'/'.$totalresume;
				}
					
			}

			?>
			</tbody>
			</table>
		</div>
</div>
</div>
</div>

<!-- Modal -->
<div class="modal-window" id="remdata" aria-hidden="true">
  <div>
  	<header><h1><?= $_confirm ?></h1></header>
  	<a style="font-weight:bold;" href="#" title="Close" class="modal-close">X</a>
	<p>
			<?= $_delete_report ?>
	</p>
	<form autocomplete="off" method="post" action="">
	<center>
	<button type="submit" name="remdata" title="Yes" class="btn bg-primary">Yes</button>&nbsp;
	<a class="btn bg-secondary" href="#" title="Close" class="modal-close">No</a>
	</center>
	</form>
  </div>
</div>
<div class="modal-window" id="help" aria-hidden="true">
  <div>
  	<header><h1><?= $_help ?></h1></header>
  	<a style="font-weight:bold;" href="#" title="Close" class="modal-close">X</a>
	<p>
			<?= $_help_report ?>
	</p>
  </div>
</div>
</div>

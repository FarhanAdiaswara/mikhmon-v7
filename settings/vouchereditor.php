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
?>
<?php
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
	header("Location:../admin.php?id=login");
} else {
// load session MikroTik
	$session = $_GET['session'];

// load config
include('../include/config.php');
include('../include/readcfg.php');



$url = $_SERVER['REQUEST_URI'];
$telplate = $_GET['template'];
if ($telplate == "default" || $telplate == "rdefault") {
	$telplatet = "template";
	$popup = "javascript:window.open('./voucher/vpreview.php?usermode=up&qr=no&session=" . $session . "','_blank','width=310,height=310')";
	$popupQR = "javascript:window.open('./voucher/vpreview.php?usermode=up&qr=yes&session=" . $session . "','_blank','width=310,height=310')";
} elseif ($telplate == "thermal" || $telplate == "rthermal") {
	$telplatet = "template-thermal";
	$popup = "javascript:window.open('./voucher/vpreview.php?usermode=up&user=m&qr=no&session=" . $session . "','_blank','width=310,height=310')";
	$popupQR = "javascript:window.open('./voucher/vpreview.php?usermode=up&user=m&qr=yes&session=" . $session . "','_blank','width=310,height=310')";
} elseif ($telplate == "small" || $telplate == "rsmall") {
	$telplatet = "template-small";
	$popup = "javascript:window.open('./voucher/vpreview.php?usermode=up&small=yes&qr=no&session=" . $session . "','_blank','width=310,height=310')";
	$popupQR = "javascript:window.open('./voucher/vpreview.php?usermode=up&small=yes&qr=yes&session=" . $session . "','_blank','width=310,height=310')";
}
if (isset($_POST['save'])) {
	$template = './voucher/' . $telplatet . '.php';
	$handle = fopen($template, 'w') or die('Cannot open file:  ' . $template);

	$data = ($_POST['editor']);

	fwrite($handle, $data);
		
		//header("Location:$url");
}

}
?>
<!-- Create a simple CodeMirror instance -->
<link rel="stylesheet" href="./css/editor.min.css">
<script src="./js/editor.min.js"></script>	

<style>
/* Always-Dark Code Editor (both Light & Dark UI themes) */
.CodeMirror {
  border: 1px solid #1e293b;
  border-radius: 0.75rem;
  height: 520px;
  font-size: 13px;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  background: #0b1120 !important;
  color: #e2e8f0 !important;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
}
.CodeMirror-gutters {
  background: #0f172a !important;
  border-right: 1px solid #1e293b !important;
}
.CodeMirror-linenumber {
  color: #64748b !important;
}
.CodeMirror-cursor {
  border-left: 2px solid #818cf8 !important;
}
.CodeMirror-selected,
.CodeMirror-focused .CodeMirror-selected {
  background: rgba(99, 102, 241, 0.3) !important;
}
.CodeMirror-activeline-background {
  background: rgba(30, 41, 59, 0.55) !important;
}
.CodeMirror-matchingtag {
  background: rgba(99, 102, 241, 0.25) !important;
}
.CodeMirror .cm-keyword { color: #c084fc !important; }
.CodeMirror .cm-atom, .CodeMirror .cm-number { color: #fbbf24 !important; }
.CodeMirror .cm-def, .CodeMirror .cm-variable-2 { color: #38bdf8 !important; }
.CodeMirror .cm-variable { color: #e2e8f0 !important; }
.CodeMirror .cm-variable-3, .CodeMirror .cm-type { color: #2dd4bf !important; }
.CodeMirror .cm-string, .CodeMirror .cm-string-2 { color: #34d399 !important; }
.CodeMirror .cm-comment { color: #64748b !important; font-style: italic; }
.CodeMirror .cm-tag { color: #f472b6 !important; }
.CodeMirror .cm-attribute { color: #a5b4fc !important; }
.CodeMirror .cm-meta, .CodeMirror .cm-qualifier, .CodeMirror .cm-builtin { color: #818cf8 !important; }
.CodeMirror .cm-bracket, .CodeMirror .cm-operator { color: #94a3b8 !important; }
.CodeMirror .cm-error { color: #fb7185 !important; }
.CodeMirror-gutter-filler,
.CodeMirror-scrollbar-filler {
  background-color: #0b1120 !important;
}
</style>


		<div class="row">
	    	<div class="col-9">
	    		<div class="card">
					<div class="card-header">
						<h3><i class="fa fa-code"></i> <?= $_template_editor ?></h3>
						<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400"><?= ucfirst($telplate); ?></span>
					</div>
			<div class="card-body">
				<form autocomplete="off" method="post" action="">
					<div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-200 dark:border-slate-800">
						<div class="flex flex-wrap items-center gap-2">
							<button type="submit" title="Save template" class="btn bg-primary px-4 py-2" name="save">
								<i class="fa fa-save"></i> <span><?= $_save ?></span>
							</button>
							<a class="btn bg-success px-3.5 py-2" href="<?= $popup ?>" title="Preview voucher with Logo">
								<i class="fa fa-image"></i> <span>Preview Logo</span>
							</a>
							<a class="btn bg-info px-3.5 py-2" href="<?= $popupQR ?>" title="Preview voucher with QR">
								<i class="fa fa-qrcode"></i> <span>Preview QR</span>
							</a>
						</div>

						<div class="flex flex-wrap items-center gap-3">
							<div class="flex items-center gap-2">
								<label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">Template</label>
								<select class="form-control w-32 py-1.5" onchange="window.location.href=this.value+'&session=<?= $session; ?>';">
									<option><?= ucfirst($telplate); ?></option>
									<option value="./admin.php?id=editor&template=default">Default</option>
									<option value="./admin.php?id=editor&template=thermal">Thermal</option>
									<option value="./admin.php?id=editor&template=small">Small</option>
								</select>
							</div>
							<div class="flex items-center gap-2">
								<label class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400 whitespace-nowrap">Reset</label>
								<select class="form-control w-32 py-1.5" onchange="window.location.href=this.value+'&session=<?= $session; ?>';">
									<option><?= ucfirst($telplate); ?></option>
									<option value="./admin.php?id=editor&template=rdefault">Default</option>
									<option value="./admin.php?id=editor&template=rthermal">Thermal</option>
									<option value="./admin.php?id=editor&template=rsmall">Small</option>
								</select>
							</div>
						</div>
					</div>
	        	<textarea class="bg-dark" id="editorMikhmon" name="editor" style="width:100%" height="700">
						<?php if ($telplate == "default") {
						echo file_get_contents('./voucher/template.php');
					} elseif ($telplate == "thermal") {
						echo file_get_contents('./voucher/template-thermal.php');
					} elseif ($telplate == "small") {
						echo file_get_contents('./voucher/template-small.php');
					} elseif ($telplate == "rdefault") {
						echo file_get_contents('./voucher/default.php');
					} elseif ($telplate == "rthermal") {
						echo file_get_contents('./voucher/default-thermal.php');
					} elseif ($telplate == "rsmall") {
						echo file_get_contents('./voucher/default-small.php');
					} ?>
	        </textarea>
			</form>
			</div>
		</div>
		</div>
		<div class="col-3">
			<div class="card">
				<div class="card-header">
					<h3><i class="fa fa-tags"></i> Variable</h3>
				</div>
			<div class="card-body">
				<textarea id="var" class="w-full rounded-xl p-3 font-mono text-xs leading-relaxed bg-slate-950 text-slate-200 border border-slate-800" readonly rows="34" disabled>
	        		<?= file_get_contents('./voucher/variable.php'); ?>
	    		</textarea>
			</div>
			</div>
		</div>
</div>

<script>
var _0x5b73=["\x75\x6E\x64\x65\x66\x69\x6E\x65\x64","\x4D\x69\x6B\x68\x6D\x6F\x6E\x53\x65\x73\x73\x69\x6F\x6E","\x69\x6E\x6E\x65\x72\x48\x54\x4D\x4C","\x67\x65\x74\x45\x6C\x65\x6D\x65\x6E\x74\x42\x79\x49\x64","\x73\x65\x74\x49\x74\x65\x6D","\x50\x6C\x65\x61\x73\x65\x20\x75\x73\x65\x20\x47\x6F\x6F\x67\x6C\x65\x20\x43\x68\x72\x6F\x6D\x65","\x67\x65\x74\x49\x74\x65\x6D","\x6E\x75\x6C\x6C","","\x4D\x69\x6B\x68\x6D\x6F\x6E\x20\x62\x61\x6A\x61\x6B\x61\x6E\x21\x20\x3A\x29","\x65\x64\x69\x74\x6F\x72\x4D\x69\x6B\x68\x6D\x6F\x6E","\x61\x70\x70\x6C\x69\x63\x61\x74\x69\x6F\x6E\x2F\x78\x2D\x68\x74\x74\x70\x64\x2D\x70\x68\x70","\x74\x6F\x4D\x61\x74\x63\x68\x69\x6E\x67\x54\x61\x67","\x66\x72\x6F\x6D\x54\x65\x78\x74\x41\x72\x65\x61","\x74\x68\x65\x6D\x65","\x6D\x61\x74\x65\x72\x69\x61\x6C","\x73\x65\x74\x4F\x70\x74\x69\x6F\x6E"];if( typeof (Storage)!== _0x5b73[0]){sessionStorage[_0x5b73[4]](_0x5b73[1],document[_0x5b73[3]](_0x5b73[1])[_0x5b73[2]])}else {alert(_0x5b73[5])};var session=sessionStorage[_0x5b73[6]](_0x5b73[1]);if(session=== _0x5b73[7]|| session=== _0x5b73[8]){alert(_0x5b73[9])};var editor=CodeMirror[_0x5b73[13]](document[_0x5b73[3]](_0x5b73[10]),{lineNumbers:true,matchBrackets:true,mode:_0x5b73[11],indentUnit:4,indentWithTabs:true,lineWrapping:true,viewportMargin:Infinity,matchTags:{bothTags:true},extraKeys:{"\x43\x74\x72\x6C\x2D\x4A":_0x5b73[12]}});editor[_0x5b73[16]](_0x5b73[14],_0x5b73[15])
</script>



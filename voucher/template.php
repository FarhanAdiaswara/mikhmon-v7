																																																<?php
// Copy Paste ke template editor [Settings -> Template Editor].

// Format masa aktif
if (substr($validity, -1) == "d") {
    $validity = "MASA AKTIF : " . substr($validity, 0, -1) . " HARI";
} else if (substr($validity, -1) == "h") {
    $validity = "MASA AKTIF : " . substr($validity, 0, -1) . " Jam";
}

// Format durasi waktu
if (substr($timelimit, -1) == "d" && strlen($timelimit) > 3) {
    $timelimit = "Durasi: " . ((substr($timelimit, 0, -1) * 7) + substr($timelimit, 2, 1)) . " HARI";
} else if (substr($timelimit, -1) == "d") {
    $timelimit = "Durasi: " . substr($timelimit, 0, -1) . " HARI";
} else if (substr($timelimit, -1) == "h") {
    $timelimit = "Durasi: " . substr($timelimit, 0, -1) . " Jam";
} else if (substr($timelimit, -1) == "w") {
    $timelimit = "Durasi: " . (substr($timelimit, 0, -1) * 7) . " HARI";
}

// Warna berdasarkan harga
switch ($getsprice) {
    case "1000": $color = "#FF1493"; break;
    case "2000": $color = "#7CFC00"; break;
    case "3000": $color = "#666"; break;
    case "5000": $color = "#FF4500"; break;
    case "10000": $color = "#E65100"; break;
    case "15000": $color = "#228B22"; break;
    case "20000": $color = "#008000"; break;
    case "30000": $color = "#FF00FF"; break;
    case "50000": $color = "#E60C00"; break;
    case "70000": $color = "#FF0000"; break;
    default: $color = "#BA68C8"; break;
}
?>

<!--mks-mulai-->
<style>
.qrcode {
    height: 60px;
    width: 60px;
    margin-top: 0px;
}
.voucher-info {
    text-align: center;
    font-size: 7px;
    font-weight: bold;
    color: #111;
    padding: 2px;
}
.validity-info {
    font-size: 7px;
    font-weight: bold;
    color: #000;
    padding: 2px 2px 0 2px;
    line-height: 1.2;
    text-align: right;
}
.footer-text {
    text-align: left;
    color: #fff;
    font-size: 8px;
    font-weight: bold;
    padding: 2.5px;
}
</style>

<table style="display:inline-block; border-collapse:collapse; border:1px solid #000; margin:2px; width:190px; overflow:hidden; position:relative;">
    <tbody>
        <tr>
            <td style="color:#666;" valign="top">
                <table style="width:100%;">
                    <tr>
                        <td style="width:75px;">
                            <div style="position:relative; z-index:-1; padding:0; float:left;">
                                <div style="position:absolute; top:0; margin-top:-100px; width:0; height:0; border-top:230px solid transparent; border-left:50px solid transparent; border-right:140px solid #DCDCDC;"></div>
                            </div>
                            <img style="margin:5px 0 0 5px;" width="85" height="20" src="<?= $logo; ?>" alt="logo">
                        </td>
                        <td style="width:115px;">
                            <div style="text-align:right; font-weight:bold; font-family:Tahoma; font-size:20px; padding-left:17px; color:<?= $color; ?>">
                                <small style="font-size:10px; margin-left:-17px; position:absolute;">
                                    <?= explode(" ", $price)[0]; ?>
                                </small>
                                <?= explode(" ", $price)[1]; ?>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td style="color:#666;" valign="top">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="width:95px;" valign="top">
                            <?php if($v_opsi != 'up'){ ?>
                                <div style="padding:0; border-bottom:1px solid<?= $color ?>; text-align:center; font-weight:bold; font-size:10px;">VOUCHER</div>
                                <div style="padding:0; border-bottom:1px solid<?= $color ?>; text-align:center; font-weight:bold; font-size:14px; color:#000;">
                                    <?= $username; ?>
                                </div>
                            <?php } ?>

                            <div class="voucher-info">
                                Hubungkan ke wifi <br> HANS NETWORK <br>
                                Buka browser ketik: hansnetwork.net
                            </div>
                        </td>

                        <td style="width:100px; text-align:right; vertical-align:top;">
                            <div class="validity-info"><?= $validity; ?></div>
							<div style="text-align:right; padding-right:0px; margin-top:5px;">
								<div class="qrcode" style="display:inline-block; margin-right:8px;"><?= $qrcode; ?></div>
							</div>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="2" style="background:<?= $color ?>; color:#666; padding:0;" valign="top">
                            <div class="footer-text">
                                <b>Perhatikan angkanya</b> [<?= $num ?>]
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </tbody>
</table>
<!--mks-akhir-->
	        	        	        	        	        	        	        	        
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

// check url
$url2 = explode("&set-theme", $url)[0];

$gettheme = isset($_GET['set-theme']) ? $_GET['set-theme'] : '';
$mtheme = array(
    "dark",
    "light",
);
$theme_color = array(
    "#0f172a",
    "#f8fafc",
);

$themenum = array_search($gettheme, $mtheme);
$getthemecolor = ($themenum !== false) ? $theme_color[$themenum] : "#0f172a";

if (!empty($gettheme)) {
    if (in_array($gettheme, $mtheme)) {
        $theme = $gettheme;
        $themecolor = $getthemecolor;
        include_once('./include/headhtml.php');
        $gen = '<?php $theme="' . $gettheme . '"; $themecolor="' . $getthemecolor . '";?>';
        $stheme = './include/theme.php';
        $handle = fopen($stheme, 'w') or die('Cannot open file:  ' . $stheme);
        fwrite($handle, $gen);
        fclose($handle);
        $_SESSION['theme'] = $gettheme;
        $_SESSION['themecolor'] = $getthemecolor;
        echo '<div class="min-h-screen flex flex-col items-center justify-center gap-3 text-slate-600 dark:text-slate-300"><i class="fa fa-circle-o-notch fa-spin text-3xl text-indigo-500"></i><p class="text-sm font-medium">Loading ' . htmlspecialchars(ucfirst($gettheme)) . ' theme...</p></div>';
        echo "<script>window.location='" . $url2 . "'</script>";
    } else {
        include_once('./include/headhtml.php');
        echo '<div class="min-h-screen flex flex-col items-center justify-center gap-3 text-slate-600 dark:text-slate-300"><i class="fa fa-exclamation-circle text-3xl text-amber-500"></i><p class="text-sm font-medium">' . htmlspecialchars($gettheme) . ' theme not found...</p></div>';
        echo "<script>window.location='" . $url2 . "'</script>";
    }
}
?>

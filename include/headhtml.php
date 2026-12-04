<?php
/*
 *		Copyright (C) 2018 Laksamadi Guko.
 *
 *		This program is free software; you can redistribute it and/or modify
 *		it under the terms of the GNU General Public License as published by
 *		the Free Software Foundation; either version 2 of the License, or
 *		(at your option) any later version.
 *
 *		This program is distributed in the hope that it will be useful,
 *		but WITHOUT ANY WARRANTY; without even the implied warranty of
 *		MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.		See the
 *		GNU General Public License for more details.
 *
 *		You should have received a copy of the GNU General Public License
 *		along with this program.		If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);

// Ensure theme is always dark or light (default: dark)
if (!isset($theme) || ($theme !== 'dark' && $theme !== 'light')) {
	$theme = 'dark';
	$themecolor = '#0f172a';
}
$htmlThemeClass = ($theme === 'dark') ? 'dark' : '';
?>
<!DOCTYPE html>
<html lang="en" class="<?= $htmlThemeClass; ?>">

<head>
	<title>MIKHMON <?= $hotspotname; ?></title>
	<meta charset="utf-8">
	<meta http-equiv="cache-control" content="private" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="<?= $themecolor ?>" />
	<!-- Font Awesome -->
	<link rel="stylesheet" type="text/css" href="css/font-awesome/css/font-awesome.min.css" />
	<!-- Tailwind Compiled UI (Offline) -->
	<link rel="stylesheet" href="css/tailwind.min.css?v=20261204b">
	<!-- favicon -->
	<link rel="icon" href="./img/favicon.png" />
	<!-- jQuery -->
	<script src="js/jquery.min.js"></script>
	<!-- pace -->
	<script src="js/pace.min.js"></script>
	<script>window.MIKHMON_LANG = <?= json_encode(isset($langid) ? $langid : 'en'); ?>;</script>
	<script src="./js/exp.js?v=20261204b"></script>
</head>

<body>
	<div class="wrapper">

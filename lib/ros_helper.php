<?php
/*
 * Universal RouterOS v6 & v7 Date/Report Helper for MIKHMON
 * Supports both ROS7 ISO dates (YYYY-MM-DD, owner="*sys"/MMYYYY)
 * and ROS6 dates (mmm/dd/YYYY, owner="mmmYYYY").
 */

if (!function_exists('ros_month_map')) {
	function ros_month_map()
	{
		return array(
			'jan' => '01',
			'feb' => '02',
			'mar' => '03',
			'apr' => '04',
			'may' => '05',
			'jun' => '06',
			'jul' => '07',
			'aug' => '08',
			'sep' => '09',
			'oct' => '10',
			'nov' => '11',
			'dec' => '12',
		);
	}

	/**
	 * Normalize any MikroTik date (ROS7 "2026-12-03" or ROS6 "dec/03/2026")
	 * into ISO "YYYY-MM-DD". Returns "" if unrecognized.
	 */
	function ros_date_to_iso($raw)
	{
		$raw = trim((string)$raw);
		if ($raw === '') {
			return '';
		}
		// ROS7: YYYY-MM-DD
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
			return $m[1] . '-' . $m[2] . '-' . $m[3];
		}
		// ROS6: mmm/dd/YYYY (e.g. dec/03/2026)
		if (preg_match('/^([a-zA-Z]{3})\/(\d{2})\/(\d{4})/', $raw, $m)) {
			$map = ros_month_map();
			$monKey = strtolower($m[1]);
			if (isset($map[$monKey])) {
				return $m[3] . '-' . $map[$monKey] . '-' . $m[2];
			}
		}
		return '';
	}

	/**
	 * Convert ISO date (YYYY-MM-DD) to ROS6 date (mmm/dd/YYYY).
	 */
	function ros_iso_to_ros6($iso)
	{
		$iso = ros_date_to_iso($iso);
		if ($iso === '') {
			return '';
		}
		$parts = explode('-', $iso);
		$rev = array_flip(ros_month_map());
		$monName = isset($rev[$parts[1]]) ? $rev[$parts[1]] : '';
		return $monName . '/' . $parts[2] . '/' . $parts[0];
	}

	/**
	 * Parse month-year filter ($idbl) from either "122026" (ROS7) or "dec2026" (ROS6).
	 */
	function ros_parse_idbl($idbl)
	{
		$idbl = trim((string)$idbl);
		$map = ros_month_map();
		$rev = array_flip($map);

		// MMYYYY (e.g. 122026)
		if (preg_match('/^(\d{2})(\d{4})$/', $idbl, $m)) {
			$mon = $m[1];
			$yr = $m[2];
			$monName = isset($rev[$mon]) ? $rev[$mon] : '';
			return array(
				'm' => $mon,
				'Y' => $yr,
				'ym' => $yr . '-' . $mon,
				'idbl' => $mon . $yr,
				'idbl_ros6' => $monName . $yr,
			);
		}
		// mmmYYYY (e.g. dec2026)
		if (preg_match('/^([a-zA-Z]{3})(\d{4})$/', $idbl, $m)) {
			$monKey = strtolower($m[1]);
			if (isset($map[$monKey])) {
				$mon = $map[$monKey];
				$yr = $m[2];
				return array(
					'm' => $mon,
					'Y' => $yr,
					'ym' => $yr . '-' . $mon,
					'idbl' => $mon . $yr,
					'idbl_ros6' => $monKey . $yr,
				);
			}
		}
		return null;
	}

	/**
	 * Extract normalized ISO date (YYYY-MM-DD) from a /system/script report row.
	 */
	function ros_row_iso_date($row)
	{
		if (isset($row['source']) && $row['source'] !== '') {
			$iso = ros_date_to_iso($row['source']);
			if ($iso !== '') {
				return $iso;
			}
		}
		if (isset($row['name']) && $row['name'] !== '') {
			$first = explode('-|-', $row['name'])[0];
			$iso = ros_date_to_iso($first);
			if ($iso !== '') {
				return $iso;
			}
		}
		return '';
	}

	/**
	 * Check if a /system/script row matches a target day ($idhr in YYYY-MM-DD or mmm/dd/YYYY).
	 */
	function ros_match_day($row, $idhr)
	{
		$targetIso = ros_date_to_iso($idhr);
		if ($targetIso === '') {
			return false;
		}
		return ros_row_iso_date($row) === $targetIso;
	}

	/**
	 * Check if a /system/script row matches a target month ($idbl in MMYYYY or mmmYYYY).
	 */
	function ros_match_month($row, $idbl)
	{
		$parsed = ros_parse_idbl($idbl);
		if ($parsed === null) {
			return false;
		}
		$iso = ros_row_iso_date($row);
		if ($iso !== '' && substr($iso, 0, 7) === $parsed['ym']) {
			return true;
		}
		if (isset($row['owner'])) {
			$owner = strtolower((string)$row['owner']);
			if ($owner === $parsed['idbl'] || $owner === $parsed['idbl_ros6']) {
				return true;
			}
		}
		return false;
	}
}

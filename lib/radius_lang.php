<?php
/*
 * MIKHMON V3 — Bilingual Helper (ID / EN) synced with include/lang.php
 */

if (!function_exists('rad_lang_code')) {
  function rad_lang_code()
  {
    if (!empty($GLOBALS['langid'])) {
      return strtolower((string)$GLOBALS['langid']);
    }
    $langFile = dirname(__DIR__) . '/include/lang.php';
    if (file_exists($langFile)) {
      $langid = 'en';
      include $langFile;
      if (!empty($langid)) {
        return strtolower((string)$langid);
      }
    }
    if (!empty($_SESSION['lang'])) {
      return strtolower((string)$_SESSION['lang']);
    }
    return 'en';
  }

  function rad_is_id()
  {
    return rad_lang_code() === 'id';
  }

  function rad_t($idText, $enText)
  {
    return rad_is_id() ? $idText : $enText;
  }
}

<?php
if (substr($_SERVER["REQUEST_URI"], -10) == "config.php") {
  header("Location:./");
}
// Default admin login: mikhmon / 1234
$data['mikhmon'] = array('1' => 'mikhmon<|<mikhmon', 'mikhmon>|>aWNlbA==');

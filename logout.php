<?php
// ============================================================
//  logout.php — Process Logout
// ============================================================
session_start();
session_unset();
session_destroy();
header('Location: login.php?msg=loggedout');
exit;
?>

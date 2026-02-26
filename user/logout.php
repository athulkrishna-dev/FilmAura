<?php
session_start();
session_unset();
session_destroy();
header("Location: login-register.php"); // redirect to login page
exit;
?>

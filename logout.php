<?php
session_start();
session_destroy();
header("Location: /emba-application/auth/login.php");
exit();
?>
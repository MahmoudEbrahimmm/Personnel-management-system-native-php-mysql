<?php
session_start(); //تشفيل السيشن
session_unset(); //فضي السيشن
session_destroy(); //تدمير السيشن
header("Location:../login.php");
exit();
?>
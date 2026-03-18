<?php
session_start();
session_unset(); // ล้างตัวแปร session
session_destroy(); // ทำลาย session ใน server
header("Location: login.php");
exit();
?>
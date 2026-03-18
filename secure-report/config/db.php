<?php
// ปิดการแสดง Error สู่หน้าจอ (Security Misconfiguration Prevention)
ini_set('display_errors', 0);
error_reporting(0);

// เพิ่ม Security Headers ป้องกันการโจมตีพื้นฐาน
header("X-Frame-Options: DENY"); // ป้องกัน Clickjacking
header("X-Content-Type-Options: nosniff"); // ป้องกัน MIME Sniffing
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.tailwindcss.com; 
style-src 'self' 'unsafe-inline' fonts.googleapis.com; font-src 'self' fonts.gstatic.com;");

// การตั้งค่า CSP เพื่อควบคุม Software Supply Chain
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 
cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' fonts.googleapis.com; font-src 'self' fonts.gstatic.com;");

$host = 'db';
$db   = 'secure_platform_db';
$user = 'root'; 
$pass = 'root_password';

//คือนการเชื่อมต่อฐานข้อมูลด้วย PDO และตั้งค่าให้แสดงข้อผิดพลาดในรูปแบบ Exception เพื่อให้ง่ายต่อการจัดการข้อผิดพลาด
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
   
    die("เกิดข้อผิดพลาดในการเชื่อมต่อระบบ กรุณาแจ้งผู้ดูแลระบบ");
}

//คำฟังก์ชันสำหรับเขียน Log การกระทำที่สำคัญ เช่น การเข้าสู่ระบบล้มเหลว หรือการพยายามเข้าถึงข้อมูลที่ไม่ได้รับอนุญาต
function write_log($message) {
    $log_file = __DIR__ . '/../public/logs/security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'];
    $log_entry = "[$timestamp] [IP: $ip] $message" . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

?>

<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // 1. ป้องกัน SQL Injection ด้วย Prepared Statement
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // 2. ตรวจสอบรหัสผ่านที่ Hash ไว้ (bcrypt)
    if ($user && password_verify($password, $user['password'])) {
        // Login สำเร็จ - เก็บ Session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role']; // researcher หรือ admin
        
        header("Location: ../dashboard.php");
        exit();
    } else {
        $error = "อีเมลหรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>

<form method="POST">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>
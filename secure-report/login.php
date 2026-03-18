<?php
session_start();
require 'config/db.php';

// Rate limiting - ป้องกัน Brute-force
$max_attempts = 5;
$lockout_time = 15 * 60; // 15 minutes

$ip = $_SERVER['REMOTE_ADDR'];
$session_key = 'login_attempts_' . $ip;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if IP is locked out
    if (isset($_SESSION[$session_key])) {
        $attempts_data = $_SESSION[$session_key];
        $current_time = time();
        
        if ($attempts_data['count'] >= $max_attempts && $current_time - $attempts_data['time'] < $lockout_time) {
            $error = "Too many login attempts. Please try again later.";
        }
    }

    if (!isset($error)) {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Prevent SQL Injection with Prepared Statement
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verify password with bcrypt
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            
            // Clear login attempts
            unset($_SESSION[$session_key]);
            
            header("Location: dashboard.php");
            exit();
        } else {

            $error = "Invalid email or password";
            //เรียกใช้ฟังก์ชัน write_log เพื่อบันทึกการพยายามเข้าสู่ระบบที่ล้มเหลว
            write_log("FAILED LOGIN ATTEMPT: Email used: $email");
            
            // Track failed attempts
            if (!isset($_SESSION[$session_key])) {
                $_SESSION[$session_key] = ['count' => 1, 'time' => time()];
            } else {
                $_SESSION[$session_key]['count']++;
                $_SESSION[$session_key]['time'] = time();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Vulnerability Platform</title>
   <script src="https://cdn.tailwindcss.com/3.4.1"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md">
        <div class="bg-gray-800 p-8 rounded-lg shadow-lg">
            <h2 class="text-3xl font-bold mb-6 text-center text-white">🛡️ เข้าสู่ระบบ</h2>
            
            <?php if(isset($error)): ?>
            <div class="bg-red-900 text-red-200 p-4 rounded mb-6">
                ✗ <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <label class="block text-gray-300 font-semibold mb-2">Email</label>
                    <input type="email" name="email" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>
                <div class="mb-6">
                    <label class="block text-gray-300 font-semibold mb-2">Password</label>
                    <input type="password" name="password" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white p-3 rounded font-semibold hover:bg-blue-700 transition mb-4">
                    เข้าสู่ระบบ
                </button>
            </form>

            <p class="text-center text-gray-400">
                ยังไม่มีบัญชี? <a href="register.php" class="text-blue-400 font-bold hover:underline">สมัครสมาชิก</a>
            </p>
        </div>
    </div>
</body>
</html>
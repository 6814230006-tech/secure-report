<?php
session_start();
require_once 'config/db.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? 'researcher';

    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } elseif ($password !== $password_confirm) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'อีเมลนี้ลงทะเบียนแล้ว';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert user (ป้องกัน SQL Injection)
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password, role, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
                    $hashed_password,
                    $role
                ]);
                
                $success = true;
            } catch (Exception $e) {
                $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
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
    <title>สมัครสมาชิก - Vulnerability Platform</title>
    <script src="https://cdn.tailwindcss.com/3.4.1"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md">
        <div class="bg-gray-800 p-8 rounded-lg shadow-lg">
            <h2 class="text-3xl font-bold mb-6 text-center text-white">🛡️ สมัครสมาชิก</h2>

            <?php if ($success): ?>
            <div class="bg-green-900 text-green-200 p-4 rounded mb-6">
                ✓ สมัครสมาชิกสำเร็จ! <a href="login.php" class="font-bold underline">เข้าสู่ระบบที่นี่</a>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="bg-red-900 text-red-200 p-4 rounded mb-6">
                ✗ <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="block text-gray-300 font-semibold mb-2">ชื่อผู้ใช้</label>
                    <input type="text" name="username" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-300 font-semibold mb-2">อีเมล</label>
                    <input type="email" name="email" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-300 font-semibold mb-2">รหัสผ่าน</label>
                    <input type="password" name="password" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-300 font-semibold mb-2">ยืนยันรหัสผ่าน</label>
                    <input type="password" name="password_confirm" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none" required>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-300 font-semibold mb-2">บทบาท</label>
                    <select name="role" class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white focus:border-blue-500 focus:outline-none">
                        <option value="researcher">Researcher (ผู้ค้นพบช่องโหว่)</option>
                        <option value="admin">Admin (ผู้ดูแล)</option>
                    </select>
                </div>

                <button type="submit" class="w-full bg-blue-600 text-white p-3 rounded font-semibold hover:bg-blue-700 transition mb-4">
                    สมัครสมาชิก
                </button>
            </form>

            <p class="text-center text-gray-400">
                มีบัญชีแล้ว? <a href="login.php" class="text-blue-400 font-bold hover:underline">เข้าสู่ระบบ</a>
            </p>
        </div>
    </div>
</body>
</html>

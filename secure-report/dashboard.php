<?php
session_start();
require_once 'config/db.php';

// ตรวจสอบว่าผู้ใช้เข้าสู่ระบบแล้วหรือไม่
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ดึงข้อมูลผู้ใช้
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$role = $user['role']; // 'researcher' or 'admin'
$username = $user['username'];

// ดึงรายงาน ตามบทบาท
$severity_filter = $_GET['severity'] ?? '';
$status_filter = $_GET['status'] ?? '';

if ($role == 'admin') {
    // Admin ดูทั้งหมด ได้ filter ตาม severity และ status
    $query = "SELECT * FROM reports WHERE 1=1";
    $params = [];
    
    if (!empty($severity_filter)) {
        $query .= " AND severity = ?";
        $params[] = $severity_filter;
    }
    
    if (!empty($status_filter)) {
        $query .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
} else {
    // Researcher เห็นแค่ของตัวเอง
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
}
$reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Vulnerability Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 shadow-lg">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold">🛡️ Vulnerability Platform</h1>
            <div class="flex items-center gap-6">
                <span class="text-gray-300">สวัสดี, <?php echo htmlspecialchars($username); ?></span>
                <span class="bg-blue-600 px-3 py-1 rounded text-sm"><?php echo ucfirst($role); ?></span>
                <a href="logout.php" class="bg-red-600 px-4 py-2 rounded hover:bg-red-700 transition">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-6">
        <!-- Success Message -->
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
        <div class="bg-green-900 text-green-200 p-4 rounded mb-6 flex justify-between items-center">
            <span>✓ รายงานถูกลบเรียบร้อยแล้ว</span>
            <a href="dashboard.php" class="text-green-300 font-bold hover:underline">×</a>
        </div>
        <?php endif; ?>

        <!-- Header Section -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold mb-4">Dashboard</h2>
            <?php if ($role == 'researcher'): ?>
                <a href="submit_vulnerability.php" class="bg-green-600 px-6 py-2 rounded hover:bg-green-700 transition inline-block">
                    + ส่งรายงานใหม่
                </a>
            <?php endif; ?>
        </div>

        <!-- Filter Section (Admin Only) -->
        <?php if ($role == 'admin'): ?>
        <div class="mb-6 bg-gray-800 p-4 rounded">
            <form method="GET" class="flex gap-4 flex-wrap">
                <select name="severity" class="bg-gray-700 px-4 py-2 rounded text-white">
                    <option value="">ทั้งหมด</option>
                    <option value="critical" <?php echo $severity_filter === 'critical' ? 'selected' : ''; ?>>Critical</option>
                    <option value="high" <?php echo $severity_filter === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="medium" <?php echo $severity_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="low" <?php echo $severity_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                </select>
                <select name="status" class="bg-gray-700 px-4 py-2 rounded text-white">
                    <option value="">สถานะทั้งหมด</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>รอตรวจสอบ</option>
                    <option value="under_review" <?php echo $status_filter === 'under_review' ? 'selected' : ''; ?>>กำลังตรวจสอบ</option>
                    <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>แก้ไขแล้ว</option>
                </select>
                <button type="submit" class="bg-blue-600 px-6 py-2 rounded hover:bg-blue-700 transition">🔍 ค้นหา</button>
                <a href="dashboard.php" class="bg-gray-700 px-6 py-2 rounded hover:bg-gray-600 transition">✕ ลบตัวกรอง</a>
            </form>
        </div>
        <?php endif; ?>

        <!-- Reports Table -->
        <div class="bg-gray-800 rounded-lg overflow-hidden shadow-lg">
            <table class="w-full">
                <thead class="bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left">ID</th>
                        <th class="px-6 py-3 text-left">ชื่อรายงาน</th>
                        <th class="px-6 py-3 text-left">ประเภท</th>
                        <th class="px-6 py-3 text-left">ความรุนแรง</th>
                        <th class="px-6 py-3 text-left">สถานะ</th>
                        <th class="px-6 py-3 text-left">วันที่</th>
                        <th class="px-6 py-3 text-left">การกระทำ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                    <tr class="border-t border-gray-700 hover:bg-gray-700 transition">
                        <td class="px-6 py-3">#<?php echo $report['id']; ?></td>
                        <td class="px-6 py-3"><?php echo htmlspecialchars($report['title']); ?></td>
                        <td class="px-6 py-3"><?php echo htmlspecialchars($report['vulnerability_type']); ?></td>
                        <td class="px-6 py-3">
                            <span class="px-3 py-1 rounded text-sm font-semibold 
                                <?php 
                                    switch($report['severity']) {
                                        case 'critical': echo 'bg-red-900 text-red-200'; break;
                                        case 'high': echo 'bg-orange-900 text-orange-200'; break;
                                        case 'medium': echo 'bg-yellow-900 text-yellow-200'; break;
                                        default: echo 'bg-green-900 text-green-200';
                                    }
                                ?>
                            ">
                                <?php echo htmlspecialchars($report['severity']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-3">
                            <span class="px-3 py-1 rounded text-sm bg-blue-900 text-blue-200">
                                <?php echo htmlspecialchars($report['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-3"><?php echo date('d/m/Y', strtotime($report['created_at'])); ?></td>
                        <td class="px-6 py-3">
                            <a href="report_details.php?id=<?php echo $report['id']; ?>" class="text-blue-400 hover:text-blue-300">ดูรายละเอียด</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($reports)): ?>
            <div class="p-6 text-center text-gray-400">
                ยังไม่มีรายงาน
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
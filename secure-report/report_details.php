<?php
session_start();
require_once 'config/db.php';

// ตรวจสอบสิทธิ์
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$report_id = $_GET['id'] ?? 0;

// ดึงข้อมูลรายงาน
$stmt = $pdo->prepare("SELECT r.*, u.username FROM reports r 
                       JOIN users u ON r.user_id = u.id 
                       WHERE r.id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    die("ไม่พบรายงาน");
}

// ตรวจสอบสิทธิ์ (Admin ดูได้ทั้งหมด Researcher ดูแค่ของตัวเอง)
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] != 'admin' && $report['user_id'] != $_SESSION['user_id']) {
    write_log("🚨 ALERT: UNAUTHORIZED ACCESS: User ID " . $_SESSION['user_id'] . " tried to view Report ID " . $report_id);
    http_response_code(403);
    die("🔒 Forbidden");
}

// ประมวลผลการลบรายงาน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    // ตรวจสอบสิทธิ์การลบ (Admin หรือเจ้าของรายงาน)
    if ($user['role'] != 'admin' && $report['user_id'] != $_SESSION['user_id']) {
        http_response_code(403);
        die("You don't have permission to delete this report");
    }
    
    try {
        // ลบ comments ที่เกี่ยวข้องก่อน (Foreign Key)
        $stmt = $pdo->prepare("DELETE FROM comments WHERE report_id = ?");
        $stmt->execute([$report_id]);
        
        // แล้วลบรายงาน
        $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->execute([$report_id]);
        
        // Redirect กลับไป Dashboard
        header("Location: dashboard.php?deleted=1");
        exit();
    } catch (Exception $e) {
        $delete_error = "Error deleting report: " . $e->getMessage();
    }
}

// ดึงความเห็น
$stmt = $pdo->prepare("SELECT c.*, u.username FROM comments c 
                       JOIN users u ON c.user_id = u.id 
                       WHERE c.report_id = ? 
                       ORDER BY c.created_at DESC");
$stmt->execute([$report_id]);
$comments = $stmt->fetchAll();

// เพิ่มความเห็น
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment_text'])) {
    $comment_text = trim($_POST['comment_text']);
    $comment_text = htmlspecialchars($comment_text, ENT_QUOTES, 'UTF-8');
    
    if (!empty($comment_text)) {
        $stmt = $pdo->prepare("
            INSERT INTO comments (report_id, user_id, comment_text, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$report_id, $_SESSION['user_id'], $comment_text]);
        
        // Reload comments
        $stmt = $pdo->prepare("SELECT c.*, u.username FROM comments c 
                               JOIN users u ON c.user_id = u.id 
                               WHERE c.report_id = ? 
                               ORDER BY c.created_at DESC");
        $stmt->execute([$report_id]);
        $comments = $stmt->fetchAll();
    }
}

// อัปเดตสถานะ (Admin only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['status']) && $user['role'] == 'admin') {
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
    $stmt->execute([$status, $report_id]);
    
    // Reload
    $stmt = $pdo->prepare("SELECT r.*, u.username FROM reports r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.id = ?");
    $stmt->execute([$report_id]);
    $report = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดรายงาน - Vulnerability Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 shadow-lg">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold">🛡️ Vulnerability Platform</h1>
            <a href="dashboard.php" class="text-gray-300 hover:text-white">← กลับไป Dashboard</a>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-6">
        <?php if (isset($delete_error)): ?>
        <div class="bg-red-900 text-red-200 p-4 rounded mb-6">
            ✗ <?php echo htmlspecialchars($delete_error); ?>
        </div>
        <?php endif; ?>
        <!-- Report Header -->
        <div class="bg-gray-800 rounded-lg p-6 mb-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($report['title']); ?></h2>
                    <p class="text-gray-400">รายงานโดย: <strong><?php echo htmlspecialchars($report['username']); ?></strong></p>
                </div>
                <span class="px-4 py-2 rounded font-semibold 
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
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-gray-700 p-3 rounded">
                    <p class="text-gray-400 text-sm">ประเภท</p>
                    <p class="font-semibold"><?php echo htmlspecialchars($report['vulnerability_type']); ?></p>
                </div>
                <div class="bg-gray-700 p-3 rounded">
                    <p class="text-gray-400 text-sm">สถานะ</p>
                    <p class="font-semibold"><?php echo htmlspecialchars($report['status']); ?></p>
                </div>
                <div class="bg-gray-700 p-3 rounded">
                    <p class="text-gray-400 text-sm">วันที่ส่ง</p>
                    <p class="font-semibold"><?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?></p>
                </div>
                <div class="bg-gray-700 p-3 rounded">
                    <p class="text-gray-400 text-sm">ID รายงาน</p>
                    <p class="font-semibold">#<?php echo $report['id']; ?></p>
                </div>
            </div>

            <!-- Update Status (Admin Only) -->
            <?php if ($user['role'] == 'admin'): ?>
            <div class="bg-gray-700 p-4 rounded mb-4">
                <form method="POST" class="flex gap-3 items-center flex-wrap">
                    <label class="font-semibold">อัปเดตสถานะ:</label>
                    <select name="status" class="bg-gray-600 px-3 py-2 rounded">
                        <option value="pending" <?php echo ($report['status'] == 'pending') ? 'selected' : ''; ?>>รอตรวจสอบ</option>
                        <option value="under_review" <?php echo ($report['status'] == 'under_review') ? 'selected' : ''; ?>>กำลังตรวจสอบ</option>
                        <option value="duplicate" <?php echo ($report['status'] == 'duplicate') ? 'selected' : ''; ?>>ซ้ำซ้อน</option>
                        <option value="resolved" <?php echo ($report['status'] == 'resolved') ? 'selected' : ''; ?>>แก้ไขแล้ว</option>
                    </select>
                    <button type="submit" class="bg-blue-600 px-4 py-2 rounded hover:bg-blue-700 transition">✓ บันทึก</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Delete Section (Admin or Report Owner) -->
            <?php if ($user['role'] == 'admin' || $report['user_id'] == $_SESSION['user_id']): ?>
            <div class="bg-red-900 bg-opacity-30 border border-red-700 p-4 rounded">
                <p class="text-red-200 text-sm mb-3">⚠️ การลบรายงานนี้จะลบความเห็นทั้งหมดด้วย</p>
                <form method="POST" onsubmit="return confirm('✓ ยืนยันการลบรายงาน?\n\nการกระทำนี้ไม่สามารถยกเลิกได้');">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="bg-red-600 px-4 py-2 rounded hover:bg-red-700 transition text-white font-semibold">
                        🗑️ ลบรายงาน
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        </div>

        <!-- Report Details -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="lg:col-span-2">
                <!-- Description -->
                <div class="bg-gray-800 rounded-lg p-6 mb-6">
                    <h3 class="text-xl font-bold mb-4">📝 คำอธิบายรายละเอียด</h3>
                    <p class="text-gray-300 whitespace-pre-wrap"><?php echo htmlspecialchars($report['description']); ?></p>
                </div>

                <!-- Proof of Concept -->
                <?php if (!empty($report['proof_of_concept'])): ?>
                <div class="bg-gray-800 rounded-lg p-6 mb-6">
                    <h3 class="text-xl font-bold mb-4">💻 Proof of Concept</h3>
                    <pre class="bg-gray-900 p-4 rounded text-sm overflow-x-auto"><code><?php echo htmlspecialchars($report['proof_of_concept']); ?></code></pre>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div>
                <div class="bg-gray-800 rounded-lg p-6 sticky top-6">
                    <h3 class="text-lg font-bold mb-4">📋 ข้อมูลรายงาน</h3>
                    <div class="space-y-3 text-sm">
                        <div>
                            <p class="text-gray-400">สถานะปัจจุบัน</p>
                            <p class="font-semibold capitalize"><?php echo htmlspecialchars($report['status']); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-400">ระดับความรุนแรง</p>
                            <p class="font-semibold capitalize"><?php echo htmlspecialchars($report['severity']); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-400">ผู้ส่งรายงาน</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($report['username']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="bg-gray-800 rounded-lg p-6">
            <h3 class="text-xl font-bold mb-6">💬 ความเห็น</h3>

            <!-- Add Comment -->
            <form method="POST" class="mb-6">
                <textarea name="comment_text" rows="3" placeholder="เพิ่มความเห็น..." 
                          class="w-full bg-gray-700 border border-gray-600 px-4 py-2 rounded text-white placeholder-gray-400 focus:border-blue-500 focus:outline-none mb-3"></textarea>
                <button type="submit" class="bg-blue-600 px-6 py-2 rounded hover:bg-blue-700 transition">
                    ส่งความเห็น
                </button>
            </form>

            <!-- Comments List -->
            <div class="space-y-4">
                <?php foreach ($comments as $comment): ?>
                <div class="bg-gray-700 p-4 rounded">
                    <div class="flex justify-between items-start mb-2">
                        <p class="font-semibold text-blue-400"><?php echo htmlspecialchars($comment['username']); ?></p>
                        <p class="text-gray-400 text-sm"><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></p>
                    </div>
                    <p class="text-gray-300"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($comments)): ?>
                <p class="text-gray-400 text-center py-6">ยังไม่มีความเห็น</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

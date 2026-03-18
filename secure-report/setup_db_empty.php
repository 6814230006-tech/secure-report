<?php
require_once 'config/db.php';

$reset = isset($_GET['reset']) ? true : false;

try {
    if ($reset) {
        // Drop existing tables if reset requested
        $pdo->exec("DROP TABLE IF EXISTS comments");
        $pdo->exec("DROP TABLE IF EXISTS reports");
        $pdo->exec("DROP TABLE IF EXISTS users");
        $status = "✓ Old tables dropped successfully!<br>";
    }

    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('researcher', 'admin') DEFAULT 'researcher',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create reports table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reports (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            vulnerability_type VARCHAR(100) NOT NULL,
            severity ENUM('critical', 'high', 'medium', 'low') NOT NULL,
            description LONGTEXT NOT NULL,
            proof_of_concept LONGTEXT,
            status ENUM('pending', 'under_review', 'duplicate', 'resolved') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Create comments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS comments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            user_id INT NOT NULL,
            comment_text LONGTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    $success = true;

} catch (Exception $e) {
    $success = false;
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <div class="max-w-2xl mx-auto p-6 mt-20">
        <h1 class="text-4xl font-bold mb-8 text-center">🛡️ Database Setup</h1>

        <?php if (isset($success) && $success): ?>
        <div class="bg-green-900 text-green-200 p-6 rounded-lg mb-6 text-center">
            <h2 class="text-2xl font-bold mb-4">✅ Setup Successful!</h2>
            <p class="mb-6">Database tables have been created successfully.</p>
            <div class="space-y-3">
                <a href="register.php" class="inline-block bg-green-600 px-8 py-3 rounded font-bold hover:bg-green-700 transition">
                    → Go to Register
                </a>
                <br>
                <a href="login.php" class="inline-block bg-blue-600 px-8 py-3 rounded font-bold hover:bg-blue-700 transition">
                    → Go to Login
                </a>
            </div>
        </div>
        <?php elseif (isset($success) && !$success): ?>
        <div class="bg-red-900 text-red-200 p-6 rounded-lg mb-6">
            <h2 class="text-2xl font-bold mb-4">❌ Setup Failed!</h2>
            <p class="mb-4"><strong>Error:</strong></p>
            <p class="bg-red-800 p-4 rounded mb-4 font-mono text-sm"><?php echo htmlspecialchars($error); ?></p>
            <a href="setup_db.php" class="inline-block bg-yellow-600 px-6 py-2 rounded hover:bg-yellow-700 transition">
                Retry
            </a>
        </div>
        <?php else: ?>
        <div class="bg-gray-800 p-6 rounded-lg mb-6">
            <h2 class="text-2xl font-bold mb-4">⚠️ Initial Setup</h2>
            <p class="mb-6 text-gray-300">Choose how to proceed:</p>
            
            <div class="space-y-3">
                <a href="setup_db.php" class="block bg-blue-600 px-6 py-3 rounded font-bold hover:bg-blue-700 transition text-center">
                    ✓ Create Fresh Database
                </a>
                <a href="setup_db.php?reset=1" class="block bg-red-600 px-6 py-3 rounded font-bold hover:bg-red-700 transition text-center">
                    🔄 Reset Database (Clear All Data)
                </a>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-gray-800 p-6 rounded-lg mt-8">
            <h3 class="text-lg font-bold mb-4">📋 What This Does:</h3>
            <ul class="space-y-2 text-gray-300 text-sm">
                <li>✅ Creates <strong>users</strong> table</li>
                <li>✅ Creates <strong>reports</strong> table</li>
                <li>✅ Creates <strong>comments</strong> table</li>
                <li>✅ Sets up relationships between tables</li>
            </ul>
        </div>
    </div>
</body>
</html>

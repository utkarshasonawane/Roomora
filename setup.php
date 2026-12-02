<?php
/**
 * ROOMORA - One-Click Database Setup Script
 * Creates `roomora_db`, imports tables, and loads demo data if empty.
 */
require_once __DIR__ . '/config/config.php';

$status = null;
$error = null;
$ran = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['auto'])) {
    $ran = true;
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT),
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $sqlFile = __DIR__ . '/database.sql';
        if (!file_exists($sqlFile)) {
            throw new RuntimeException('database.sql file not found.');
        }

        $sql = file_get_contents($sqlFile);
        // Remove SQL comments starting with --
        $lines = explode("\n", $sql);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                continue;
            }
            $cleanLines[] = $line;
        }
        $cleanSql = implode("\n", $cleanLines);
        $statements = array_filter(array_map('trim', explode(";\n", $cleanSql)));

        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
        $status = 'ROOMORA database (`' . DB_NAME . '`) and demo data were successfully initialized!';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database — ROOMORA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-surface">
    <div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;">
        <div class="card" style="max-width: 580px; width: 100%; padding: 36px; border: 2px solid #171717;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px;">
                <span style="background: #171717; color: #FACC15; font-family: Poppins, sans-serif; font-weight: 800; padding: 6px 12px; border-radius: 8px; letter-spacing: 0.04em;">ROOMORA</span>
                <span class="badge badge-yellow">Installer</span>
            </div>
            <h1 style="font-size: 26px; margin-bottom: 10px;">Initialize ROOMORA MySQL Database</h1>
            <p class="text-muted" style="margin-bottom: 20px;">
                Target MySQL Host: <strong><?= htmlspecialchars(DB_HOST . ':' . DB_PORT) ?></strong> &bull;
                Database: <strong><?= htmlspecialchars(DB_NAME) ?></strong> &bull;
                User: <strong><?= htmlspecialchars(DB_USER) ?></strong>
            </p>

            <?php if ($status): ?>
                <div class="alert alert-success" style="margin-bottom: 20px;">
                    <strong>Success!</strong> <?= htmlspecialchars($status) ?>
                </div>
                <div style="background: #F8F8F8; border: 1px solid #E5E5E5; border-radius: 12px; padding: 16px; margin-bottom: 20px; font-size: 14px;">
                    <strong>Demo Login Accounts (Password: <code>password</code>)</strong>
                    <ul style="margin: 8px 0 0 18px; line-height: 1.8;">
                        <li>Student: <code>student@roomora.in</code></li>
                        <li>Property Owner: <code>owner@roomora.in</code></li>
                        <li>Admin: <code>admin@roomora.in</code></li>
                    </ul>
                </div>
                <a href="index.php" class="btn btn-primary" style="width: 100%; justify-content: center;">Launch ROOMORA Homepage &rarr;</a>
            <?php elseif ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: 20px;">
                    <strong>Setup Failed:</strong> <?= htmlspecialchars($error) ?>
                </div>
                <p class="text-muted" style="font-size: 14px; margin-bottom: 18px;">
                    Ensure MySQL / MariaDB is running (e.g. via XAMPP Control Panel) and check credentials in <code>config/config.php</code>.
                </p>
                <form method="POST">
                    <button type="submit" class="btn btn-primary">Retry Database Setup</button>
                </form>
            <?php else: ?>
                <p style="margin-bottom: 22px; line-height: 1.6;">
                    Click the button below to create <code><?= htmlspecialchars(DB_NAME) ?></code>, build all 10 tables, and insert demo student, owner, admin, and property listings.
                </p>
                <form method="POST">
                    <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Initialize Database &amp; Demo Data</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php
/**
 * ROOMORA - Database Connection (MySQL Primary + Zero-Config SQLite Fallback)
 */

require_once __DIR__ . '/config.php';

function get_sqlite_db(): PDO
{
    $dbDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'database';
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0755, true);
    }
    $dbPath = getenv('ROOMORA_SQLITE_PATH') ?: ($dbDir . DIRECTORY_SEPARATOR . 'roomora.sqlite');
    $needsInit = !file_exists($dbPath) || filesize($dbPath) === 0;

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    if ($needsInit) {
        $sqlFile = ROOT_PATH . DIRECTORY_SEPARATOR . 'database_sqlite.sql';
        if (file_exists($sqlFile)) {
            $pdo->exec(file_get_contents($sqlFile));
        }
    }
    return $pdo;
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = strtolower((string) (getenv('ROOMORA_DB_DRIVER') ?: 'auto'));
    if ($driver === 'sqlite') {
        $pdo = get_sqlite_db();
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 2,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        if ($driver === 'auto' && in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $pdo = get_sqlite_db();
            return $pdo;
        }

        http_response_code(500);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Setup Required — ROOMORA</title>
            <style>
                body { font-family: Inter, system-ui, sans-serif; background: #F8F8F8; color: #171717; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 24px; }
                .card { background: #fff; border: 2px solid #171717; border-radius: 16px; max-width: 560px; padding: 32px; box-shadow: 0 12px 30px rgba(0,0,0,0.08); }
                .badge { display: inline-block; background: #FACC15; color: #171717; font-weight: 700; padding: 4px 12px; border-radius: 999px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; }
                h1 { margin: 14px 0 10px; font-size: 24px; }
                p { color: #525252; line-height: 1.6; }
                code { background: #171717; color: #FACC15; padding: 2px 7px; border-radius: 6px; font-size: 13px; }
                .btn { display: inline-block; margin-top: 16px; background: #FACC15; color: #171717; font-weight: 700; padding: 12px 20px; border-radius: 10px; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class="card">
                <span class="badge">ROOMORA Setup</span>
                <h1>Database Connection Needed</h1>
                <p>Could not connect to MySQL database <code><?= htmlspecialchars(DB_NAME) ?></code>. Make sure MySQL is running and either import <code>database.sql</code> or run the one-click installer.</p>
                <p style="font-size: 13px; color: #737373;">Error: <?= htmlspecialchars($e->getMessage()) ?></p>
                <a href="setup.php" class="btn">Run One-Click Database Setup &rarr;</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

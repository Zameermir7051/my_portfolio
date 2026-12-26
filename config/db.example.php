<?php
// ============================================================
// INFINITYFREE MYSQL DATABASE CONFIGURATION
// Replace the 4 values below from InfinityFree Control Panel
// -> MySQL Databases (MySQL Hostname, DB Name, Username, Password)
// ============================================================
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_portfolio');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'YOUR_V_PANEL_PASSWORD');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:24px;background:#0e0e14;color:#f4f4f5;border:1px solid #ff172e;border-radius:12px;">' .
            '<h2 style="color:#ff172e;margin-top:0;">Database Connection Needed</h2>' .
            '<p style="font-size:14px;line-height:1.6;">Please edit <code>config/db.php</code> with your InfinityFree MySQL Hostname, Database Name, Username, and Password, and import <code>schema.sql</code> in phpMyAdmin.</p>' .
            '</div>'
        );
    }
}

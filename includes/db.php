<?php
/**
 * การเชื่อมต่อฐานข้อมูล MySQL ด้วย PDO
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        $detail = APP_DEBUG ? '<p class="text-xs text-red-700 mt-2 font-mono">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' : '';
        echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>ไม่สามารถเชื่อมต่อฐานข้อมูลได้</title>'
            . '<script src="https://cdn.tailwindcss.com"></script></head>'
            . '<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">'
            . '<div class="max-w-lg w-full bg-white rounded-2xl shadow-lg border border-red-200 p-6">'
            . '<h1 class="text-lg font-bold text-red-700 mb-2">ไม่สามารถเชื่อมต่อฐานข้อมูล MySQL ได้</h1>'
            . '<p class="text-sm text-slate-600 leading-relaxed">กรุณาตรวจสอบการตั้งค่าในไฟล์ <code class="bg-slate-100 px-1.5 py-0.5 rounded">config.php</code> (DB_HOST, DB_NAME, DB_USER, DB_PASS) และตรวจสอบว่าได้นำเข้าไฟล์ <code class="bg-slate-100 px-1.5 py-0.5 rounded">database.sql</code> เรียบร้อยแล้ว</p>'
            . $detail
            . '</div></body></html>';
        exit;
    }
}

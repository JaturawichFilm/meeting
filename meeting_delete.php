<?php
/**
 * ลบบันทึกผลการประชุม:
 * - โหมดปกติ (Soft Delete): ย้ายไปเก็บในหน้าประวัติ (history.php) สามารถกู้คืนได้
 * - โหมดลบถาวร (mode=permanent จากหน้า history.php): ลบออกจากฐานข้อมูลถาวร
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$redirect = (string) ($_POST['redirect'] ?? 'index.php');
if ($redirect === '' || preg_match('#^(https?:)?//#i', $redirect)) {
    $redirect = 'index.php';
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'หน้าเว็บหมดเวลา กรุณารีเฟรชแล้วลองใหม่อีกครั้ง');
    header('Location: ' . $redirect);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$mode = (string) ($_POST['mode'] ?? 'soft');

if ($id <= 0) {
    setFlash('error', 'ไม่พบรหัสรายการที่ต้องการลบ');
    header('Location: ' . $redirect);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, topic, created_by, deleted_at FROM meetings WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$meeting = $stmt->fetch();

if (!$meeting) {
    setFlash('error', 'ไม่พบรายการประชุมนี้ในระบบ');
    header('Location: ' . $redirect);
    exit;
}

if (!canEditMeeting($meeting)) {
    setFlash('error', 'คุณไม่มีสิทธิ์ลบรายการประชุมนี้');
    header('Location: ' . $redirect);
    exit;
}

$user = currentUser();

if ($mode === 'permanent' && !empty($meeting['deleted_at'])) {
    $del = $pdo->prepare('DELETE FROM meetings WHERE id = ?');
    $del->execute([$id]);
    setFlash('success', 'ลบถาวรบันทึกการประชุม "' . $meeting['topic'] . '" เรียบร้อยแล้ว');
    header('Location: history.php?tab=deleted');
    exit;
}

// Soft Delete: เก็บไว้ในประวัติเพื่อให้กู้คืนได้
$soft = $pdo->prepare('UPDATE meetings SET deleted_at = NOW(), deleted_by = ? WHERE id = ?');
$soft->execute([(int) $user['id'], $id]);

setFlash('info', 'ย้ายบันทึกการประชุม "' . $meeting['topic'] . '" ไปไว้ในหน้าประวัติแล้ว (สามารถกดกู้คืนได้ตลอด)');
header('Location: ' . $redirect);
exit;

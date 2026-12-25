<?php
/**
 * กู้คืนบันทึกผลการประชุมที่ถูกลบ (Soft Delete -> กลับมาแสดงที่หน้าหลัก)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireLogin('กรุณาเข้าสู่ระบบก่อนกู้คืนรายการประชุม');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: history.php');
    exit;
}

$redirect = (string) ($_POST['redirect'] ?? 'history.php?tab=deleted');
if ($redirect === '' || preg_match('#^(https?:)?//#i', $redirect)) {
    $redirect = 'history.php?tab=deleted';
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'หน้าเว็บหมดเวลา กรุณารีเฟรชแล้วลองใหม่อีกครั้ง');
    header('Location: ' . $redirect);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ไม่พบรหัสรายการที่ต้องการกู้คืน');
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
    setFlash('error', 'คุณไม่มีสิทธิ์กู้คืนรายการประชุมนี้');
    header('Location: ' . $redirect);
    exit;
}

$upd = $pdo->prepare('UPDATE meetings SET deleted_at = NULL, deleted_by = NULL WHERE id = ?');
$upd->execute([$id]);

setFlash('success', 'กู้คืนบันทึกการประชุม "' . $meeting['topic'] . '" กลับมาแสดงที่หน้าหลักเรียบร้อยแล้ว');
header('Location: ' . $redirect);
exit;

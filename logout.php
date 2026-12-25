<?php
/**
 * ออกจากระบบ
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logoutUser();
session_start();
session_regenerate_id(true);
setFlash('info', 'ออกจากระบบเรียบร้อยแล้ว');
header('Location: index.php');
exit;

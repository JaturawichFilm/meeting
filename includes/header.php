<?php
/**
 * ส่วนหัว HTML และแถบนำทาง (Navbar) รองรับทุกขนาดหน้าจอ (Mobile / Tablet / Desktop)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$hideNavbar = $hideNavbar ?? false;
$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#007A4D">
    <link rel="icon" type="image/png" href="assets/img/logo-msd.png">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>

    <!-- ฟอนต์ภาษาไทย Prompt (สำหรับหน้าเว็บ UI) และ Sarabun (สำหรับเอกสารราชการ 1-Page A4) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'Sarabun', 'Tahoma', 'sans-serif'],
                        doc: ['Sarabun', 'TH Sarabun New', 'Tahoma', 'sans-serif'],
                    },
                    colors: {
                        bma: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            200: '#a7f3d0',
                            500: '#10b981',
                            600: '#059669',
                            700: '#007A4D',
                            800: '#065f46',
                            900: '#064e3b',
                        }
                    },
                    boxShadow: {
                        'soft': '0 2px 12px -2px rgba(15, 23, 42, 0.06), 0 1px 4px -1px rgba(15, 23, 42, 0.04)',
                        'card': '0 10px 30px -10px rgba(15, 23, 42, 0.08)',
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased selection:bg-bma-100 selection:text-bma-900">

<?php if (!$hideNavbar): ?>
<header class="no-print bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-3">
            <!-- โลโก้และชื่อระบบ -->
            <a href="index.php" class="flex items-center gap-2.5 sm:gap-3 min-w-0 group">
                <img src="assets/img/logo-msd.png"
                     alt="สำนักการแพทย์ กรุงเทพมหานคร"
                     class="w-10 h-10 sm:w-11 sm:h-11 object-contain shrink-0 drop-shadow-sm group-hover:scale-105 transition">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-sm sm:text-base lg:text-lg leading-tight truncate group-hover:text-bma-700 transition">
                        <?= e(APP_NAME) ?>
                    </div>
                    <div class="text-[11px] sm:text-xs text-slate-500 truncate flex items-center gap-1.5">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-bma-500 shrink-0"></span>
                        <span class="truncate">สำนักการแพทย์ กทม. • <?= e(APP_SUBTITLE) ?></span>
                    </div>
                </div>
            </a>

            <!-- ส่วนผู้ใช้งาน / ปุ่มล็อกอิน -->
            <div class="flex items-center gap-2 shrink-0">
                <?php if ($user): ?>
                    <a href="profile.php"
                       class="hidden sm:flex items-center gap-2.5 pl-1.5 pr-3 py-1 rounded-xl border border-slate-200/80 bg-white hover:border-bma-300 hover:bg-bma-50/40 transition text-left">
                        <div class="w-8 h-8 rounded-full bg-bma-100 text-bma-800 font-bold text-xs flex items-center justify-center shrink-0">
                            <?= e(mb_substr($user['full_name'], 0, 2, 'UTF-8')) ?>
                        </div>
                        <div class="leading-tight max-w-[160px] xl:max-w-[200px] truncate">
                            <div class="text-xs font-bold text-slate-800 truncate"><?= e($user['full_name']) ?></div>
                            <div class="text-[11px] text-slate-500 truncate"><?= e(departmentShortName($user['department'])) ?> • <?= e(formatSubUnit($user['division'] ?? null, $user['work_group'] ?? null)) ?></div>
                        </div>
                    </a>
                    <a href="logout.php"
                       class="hidden sm:inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:text-red-700 hover:bg-red-50 border border-slate-200 transition">
                        ออกจากระบบ
                    </a>
                <?php else: ?>
                    <a href="login.php"
                       class="hidden sm:inline-flex px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-100 border border-slate-200 transition">
                        เข้าสู่ระบบ
                    </a>
                    <a href="register.php"
                       class="hidden sm:inline-flex px-3.5 py-2 rounded-xl text-sm font-semibold text-bma-800 bg-bma-50 hover:bg-bma-100 border border-bma-200 transition">
                        ลงทะเบียน
                    </a>
                <?php endif; ?>

                <!-- ปุ่มเมนูสำหรับแท็บเล็ตและมือถือ (< lg) -->
                <button type="button" id="mobileMenuBtn"
                        class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 border border-slate-200/80 transition"
                        aria-label="เปิดเมนู" aria-expanded="false">
                    <svg id="menuIconOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg id="menuIconClose" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- ลิ้นชักเมนูสำหรับแท็บเล็ตและมือถือ -->
        <div id="mobileMenu" class="hidden lg:hidden pb-4 pt-3 border-t border-slate-100 space-y-2 animate-fade-up">
            <?php if ($user): ?>
                <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-bma-50/70 border border-bma-100">
                    <a href="profile.php" class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-bma-700 text-white font-bold text-xs flex items-center justify-center shrink-0">
                            <?= e(mb_substr($user['full_name'], 0, 2, 'UTF-8')) ?>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 truncate"><?= e($user['full_name']) ?></div>
                            <div class="text-xs text-slate-600 truncate"><?= e(departmentShortName($user['department'])) ?> • <?= e(formatSubUnit($user['division'] ?? null, $user['work_group'] ?? null)) ?></div>
                        </div>
                    </a>
                    <a href="logout.php" class="px-3 py-1.5 rounded-lg bg-white text-red-600 border border-red-200 text-xs font-semibold shrink-0">
                        ออก
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 gap-2">
                    <a href="login.php" class="text-center px-3 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        เข้าสู่ระบบ
                    </a>
                    <a href="register.php" class="text-center px-3 py-2.5 rounded-xl bg-bma-50 border border-bma-200 text-sm font-semibold text-bma-800 hover:bg-bma-100">
                        ลงทะเบียน @bangkok.go.th
                    </a>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 <?= $user ? 'sm:grid-cols-3' : '' ?> gap-1.5 pt-1">
                <a href="index.php" class="px-3.5 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-2 <?= $activeNav === 'home' ? 'bg-bma-50 text-bma-800 border border-bma-200' : 'text-slate-700 hover:bg-slate-100' ?>">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>หน้าหลัก</span>
                </a>
                <?php if ($user): ?>
                    <a href="history.php" class="px-3.5 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-2 <?= $activeNav === 'history' ? 'bg-bma-50 text-bma-800 border border-bma-200' : 'text-slate-700 hover:bg-slate-100' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>ประวัติ / กู้คืน</span>
                    </a>
                    <a href="meeting_form.php" class="px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-bma-700 text-white flex items-center justify-center sm:justify-start gap-2 shadow-sm">
                        <span>＋</span> บันทึกผลประชุมใหม่
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<?php endif; ?>

<?php if ($flash): ?>
    <?php
    $flashStyles = [
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
        'error'   => 'bg-red-50 border-red-200 text-red-900',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
        'info'    => 'bg-sky-50 border-sky-200 text-sky-900',
    ];
    $style = $flashStyles[$flash['type']] ?? $flashStyles['info'];
    ?>
    <div class="no-print max-w-7xl mx-auto w-full px-3.5 sm:px-6 lg:px-8 mt-4 animate-fade-up">
        <div class="border rounded-2xl px-4 py-3 text-sm font-medium flex items-center justify-between gap-3 shadow-soft <?= $style ?>">
            <span class="leading-snug"><?= e($flash['message']) ?></span>
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-current opacity-60 hover:opacity-100 text-xl leading-none px-1">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main class="flex-1 pb-20 md:pb-4 print-reset">

<?php
/**
 * หน้าหลัก: แสดงรายการบันทึกผลการประชุม สำนักการแพทย์ กรุงเทพมหานคร
 * รองรับค้นหา, กรอง 3 ระดับ (สำนักงาน -> ส่วน/ฝ่าย/ศูนย์ -> กลุ่มงาน), กรองช่วงวันที่, และสถิติตามเงื่อนไขที่กรอง
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

enforceViewAccess();

$pdo = getDB();
$user = currentUser();

// รับค่าตัวกรอง
$q          = trim((string) ($_GET['q'] ?? ''));
$department = trim((string) ($_GET['department'] ?? ''));
$division   = trim((string) ($_GET['division'] ?? ''));
$workGroup  = trim((string) ($_GET['work_group'] ?? ''));
$dateFrom   = trim((string) ($_GET['date_from'] ?? ''));
$dateTo     = trim((string) ($_GET['date_to'] ?? ''));
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = 12;

$where = ['m.deleted_at IS NULL'];
$params = [];

if ($q !== '') {
    $where[] = '(m.topic LIKE ? OR m.attendee_names LIKE ? OR m.doc_code LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($department !== '' && isset(ORG_STRUCTURE[$department])) {
    $where[] = 'm.department = ?';
    $params[] = $department;
} else {
    $department = '';
}

if ($division !== '') {
    $where[] = 'm.division = ?';
    $params[] = $division;
}

if ($workGroup !== '') {
    $where[] = 'm.work_group = ?';
    $params[] = $workGroup;
}

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'm.meeting_date >= ?';
    $params[] = $dateFrom;
}

if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'm.meeting_date <= ?';
    $params[] = $dateTo;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// สถิติภาพรวม (คำนวณตามเงื่อนไขที่กรองอยู่จริง)
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN m.department = 'สำนักงานพัฒนาระบบบริการทางการแพทย์' THEN 1 ELSE 0 END) AS d_spb,
        SUM(CASE WHEN m.department = 'สำนักงานเลขานุการ' THEN 1 ELSE 0 END) AS d_sec
     FROM meetings m
     {$whereSql}"
);
$statsStmt->execute($params);
$stats = $statsStmt->fetch() ?: ['total' => 0, 'd_spb' => 0, 'd_sec' => 0];

$totalRows = (int) ($stats['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "SELECT m.*, u.full_name AS recorder_name
        FROM meetings m
        LEFT JOIN users u ON u.id = m.created_by
        {$whereSql}
        ORDER BY m.meeting_date DESC, m.meeting_time DESC, m.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$meetings = $listStmt->fetchAll();

$hasFilter = ($q !== '' || $department !== '' || $division !== '' || $workGroup !== '' || $dateFrom !== '' || $dateTo !== '');

// นับจำนวนรายการที่ถูกลบของผู้ใช้ปัจจุบัน (เพื่อแสดงตัวเลขแจ้งบนปุ่ม "ประวัติ / กู้คืน")
$deletedCount = 0;
if ($user) {
    if ($user['role'] === 'admin') {
        $deletedCount = (int) $pdo->query('SELECT COUNT(*) FROM meetings WHERE deleted_at IS NOT NULL')->fetchColumn();
    } else {
        $delCntStmt = $pdo->prepare('SELECT COUNT(*) FROM meetings WHERE deleted_at IS NOT NULL AND created_by = ?');
        $delCntStmt->execute([(int) $user['id']]);
        $deletedCount = (int) $delCntStmt->fetchColumn();
    }
}

$pageTitle = 'หน้าหลักผลการประชุม';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-7 space-y-5 sm:space-y-6 animate-fade-up">

    <!-- หัวข้อหน้าและปุ่มทางลัด -->
    <section class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-tight">รายการบันทึกผลการประชุม</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">สำนักการแพทย์ กรุงเทพมหานคร • สรุปการประชุมที่ไปเข้าร่วมแบบ 1-Page สำหรับเสนอผู้บริหารและเก็บ Hard Copy</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
            <?php if ($user): ?>
                <a href="history.php"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>ประวัติ / กู้คืน</span>
                    <?php if ($deletedCount > 0): ?>
                        <span class="px-1.5 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800 border border-amber-200 font-bold"><?= $deletedCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="meeting_form.php"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-sm font-semibold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>บันทึกผลการประชุมใหม่</span>
                </a>
            <?php else: ?>
                <a href="login.php"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-sm font-semibold shadow-sm transition">
                    <span>เข้าสู่ระบบเพื่อบันทึกผลประชุม</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- กล่องค้นหาและตัวกรอง 3 ระดับ (สำนักงาน -> ส่วน/ฝ่าย/ศูนย์ -> กลุ่มงาน) + ช่วงวันที่ -->
    <form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-soft space-y-3">
        <!-- แถวที่ 1: ค้นหา + ช่วงวันที่ + ปุ่มค้นหา -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="sm:col-span-2 lg:col-span-6">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">ค้นหาชื่อเรื่องที่ประชุม / ผู้เข้าประชุม</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" name="q" value="<?= e($q) ?>"
                           placeholder="พิมพ์ชื่อเรื่องที่ประชุม หรือชื่อผู้เข้าประชุม..."
                           class="w-full rounded-xl border border-slate-300 pl-10 pr-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none transition">
                </div>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">ตั้งแต่วันที่</label>
                <input type="date" name="date_from" value="<?= e($dateFrom) ?>"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">ถึงวันที่</label>
                <input type="date" name="date_to" value="<?= e($dateTo) ?>"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
            </div>

            <div class="sm:col-span-2 lg:col-span-2 flex items-end gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold shadow-sm transition">
                    ค้นหา
                </button>
                <?php if ($hasFilter): ?>
                    <a href="index.php" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-sm font-medium transition">
                        ล้าง
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- แถวที่ 2: กรองตามหมวดหมู่ สำนักงาน -> ส่วน/ฝ่าย/ศูนย์ -> กลุ่มงาน -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
            <div>
                <label for="filter_department" class="block text-xs font-semibold text-slate-600 mb-1.5">สำนักงาน</label>
                <select id="filter_department" name="department"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">ทุกสำนักงาน</option>
                    <?php foreach (DEPARTMENTS as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="filter_division" class="block text-xs font-semibold text-slate-600 mb-1.5">ส่วน / ฝ่าย / ศูนย์</label>
                <select id="filter_division" name="division"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white disabled:bg-slate-100 disabled:text-slate-400 focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">ทุกส่วน / ฝ่าย / ศูนย์</option>
                </select>
            </div>

            <div>
                <label for="filter_work_group" class="block text-xs font-semibold text-slate-600 mb-1.5">กลุ่มงาน</label>
                <select id="filter_work_group" name="work_group"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white disabled:bg-slate-100 disabled:text-slate-400 focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">ทุกกลุ่มงาน</option>
                </select>
            </div>
        </div>
    </form>

    <!-- การ์ดสรุปสถิติ (อยู่ใต้ช่องค้นหา และตัวเลขเปลี่ยนตามเงื่อนไขที่กรองจริง) -->
    <?php
    $cardLink = static function (string $targetDept) use ($q, $dateFrom, $dateTo): string {
        $qp = [];
        if ($q !== '') $qp['q'] = $q;
        if ($targetDept !== '') $qp['department'] = $targetDept;
        if ($dateFrom !== '') $qp['date_from'] = $dateFrom;
        if ($dateTo !== '') $qp['date_to'] = $dateTo;
        return 'index.php' . ($qp ? '?' . http_build_query($qp) : '');
    };
    ?>
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <a href="<?= e($cardLink('')) ?>"
           class="group bg-white rounded-2xl border <?= $department === '' ? 'border-bma-500 ring-2 ring-bma-100' : 'border-slate-200/80 hover:border-bma-300' ?> p-4 shadow-soft hover:-translate-y-0.5 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500"><?= $hasFilter ? 'ทั้งหมด (ตามที่กรอง)' : 'ทั้งหมด' ?></span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-2">
                <?= (int) ($stats['total'] ?? 0) ?> <span class="text-xs font-medium text-slate-400">ครั้ง</span>
            </div>
        </a>

        <a href="<?= e($cardLink('สำนักงานพัฒนาระบบบริการทางการแพทย์')) ?>"
           class="bg-white rounded-2xl border <?= $department === 'สำนักงานพัฒนาระบบบริการทางการแพทย์' ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-emerald-200/80 hover:border-emerald-400' ?> p-4 shadow-soft hover:-translate-y-0.5 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-emerald-700 truncate">สำนักงานพัฒนาระบบบริการทางการแพทย์</span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-900 mt-2">
                <?= (int) ($stats['d_spb'] ?? 0) ?> <span class="text-xs font-medium text-emerald-600/70">ครั้ง</span>
            </div>
        </a>

        <a href="<?= e($cardLink('สำนักงานเลขานุการ')) ?>"
           class="bg-white rounded-2xl border <?= $department === 'สำนักงานเลขานุการ' ? 'border-sky-500 ring-2 ring-sky-100' : 'border-sky-200/80 hover:border-sky-400' ?> p-4 shadow-soft hover:-translate-y-0.5 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-sky-700 truncate">สำนักงานเลขานุการ</span>
                <span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-sky-900 mt-2">
                <?= (int) ($stats['d_sec'] ?? 0) ?> <span class="text-xs font-medium text-sky-600/70">ครั้ง</span>
            </div>
        </a>
    </section>

    <!-- รายการผลการประชุม -->
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-soft overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <h2 class="font-bold text-slate-900 text-base">รายการบันทึกผลประชุม</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-bold"><?= $totalRows ?> รายการ</span>
            </div>
            <?php if (!$user): ?>
                <div class="text-xs text-slate-500">
                    ต้องการบันทึกหรือแก้ไข? <a href="login.php" class="text-bma-700 font-bold hover:underline">เข้าสู่ระบบ @<?= e(ALLOWED_EMAIL_DOMAIN) ?></a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($meetings)): ?>
            <div class="p-10 sm:p-14 text-center">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-bma-50 text-bma-600 flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="text-slate-700 font-bold text-base">ยังไม่มีรายการบันทึกผลการประชุม<?= $hasFilter ? 'ที่ตรงกับเงื่อนไขการค้นหา' : '' ?></p>
                <p class="text-slate-500 text-sm mt-1">เริ่มต้นสร้างใบสรุปการประชุมแบบ 1-Page ได้เลย</p>
                <a href="meeting_form.php" class="inline-flex items-center gap-2 mt-5 px-5 py-2.5 rounded-xl bg-bma-700 text-white text-sm font-semibold hover:bg-bma-800 shadow-sm transition">
                    + บันทึกผลการประชุมใหม่
                </a>
            </div>
        <?php else: ?>
            <!-- ตารางสำหรับหน้าจอ Desktop (>= lg) -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/90 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200/80">
                            <th class="py-3.5 px-5 font-bold w-44">วัน - เวลาที่ประชุม</th>
                            <th class="py-3.5 px-4 font-bold">ชื่อเรื่องที่ประชุม / สถานที่</th>
                            <th class="py-3.5 px-4 font-bold w-56">สำนักงาน / ส่วน / กลุ่มงาน</th>
                            <th class="py-3.5 px-4 font-bold w-48">ผู้เข้าประชุม</th>
                            <th class="py-3.5 px-5 font-bold w-56 text-right">ดู / พิมพ์ / จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php foreach ($meetings as $m): ?>
                            <?php
                            $actCount = countActions($m);
                            $editable = canEditMeeting($m, $user);
                            $subUnit = formatSubUnit($m['division'] ?? null, $m['work_group'] ?? null);
                            ?>
                            <tr class="hover:bg-bma-50/30 transition">
                                <td class="py-4 px-5 align-top whitespace-nowrap">
                                    <div class="font-bold text-slate-900"><?= e(formatThaiDate($m['meeting_date'])) ?></div>
                                    <div class="text-xs text-slate-500 mt-0.5"><?= e(formatThaiTimeRange($m['meeting_time'], $m['meeting_end_time'])) ?></div>
                                    <div class="inline-block mt-1.5 text-[11px] font-mono font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded"><?= e($m['doc_code']) ?></div>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <a href="view.php?id=<?= (int) $m['id'] ?>" class="font-bold text-slate-900 hover:text-bma-700 leading-snug block transition">
                                        <?= e($m['topic']) ?>
                                    </a>
                                    <?php if (!empty($m['location'])): ?>
                                        <div class="text-xs text-slate-500 mt-1">สถานที่: <?= e($m['location']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($actCount > 0): ?>
                                        <div class="flex flex-wrap gap-1.5 mt-2 text-[11px] font-medium">
                                            <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md">เรื่องที่ต้องดำเนินการ <?= $actCount ?> ข้อ</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4 align-top space-y-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= departmentBadgeClass($m['department'] ?? '') ?>">
                                        <?= e(departmentShortName($m['department'] ?? '')) ?>
                                    </span>
                                    <div class="text-xs font-semibold text-slate-800 leading-snug"><?= e($subUnit) ?></div>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <div class="text-slate-800 font-semibold leading-snug"><?= e($m['attendee_names']) ?></div>
                                    <div class="text-[11px] text-slate-400 mt-1">บันทึกโดย: <?= e($m['recorder_name'] ?? '-') ?></div>
                                </td>
                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="view.php?id=<?= (int) $m['id'] ?>"
                                           class="px-3 py-1.5 rounded-lg bg-bma-50 text-bma-800 hover:bg-bma-100 text-xs font-bold border border-bma-200 transition">
                                            เปิดอ่าน
                                        </a>
                                        <a href="view.php?id=<?= (int) $m['id'] ?>&print=1"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition"
                                           title="พิมพ์กระดาษ A4 ส่งเลขาฯ">
                                            พิมพ์ A4
                                        </a>
                                        <?php if ($editable): ?>
                                            <a href="meeting_form.php?id=<?= (int) $m['id'] ?>"
                                               class="px-2 py-1.5 rounded-lg text-sky-700 hover:bg-sky-50 text-xs font-semibold transition">
                                                แก้ไข
                                            </a>
                                            <form method="post" action="meeting_delete.php" class="inline"
                                                  onsubmit="return confirm('ย้ายบันทึกการประชุมนี้ไปไว้ในหน้าประวัติหรือไม่? (สามารถกดกู้คืนภายหลังได้)');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                <button type="submit" class="px-2 py-1.5 rounded-lg text-red-600 hover:bg-red-50 text-xs font-semibold transition">ลบ</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($m['edited_at'])): ?>
                                        <div class="text-[11px] text-slate-400 mt-2">
                                            แก้ไขล่าสุด: <?= e(formatThaiDateTime($m['edited_at'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- การ์ด Responsive สำหรับมือถือและแท็บเล็ต (< lg) -->
            <div class="lg:hidden grid grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-slate-50/50">
                <?php foreach ($meetings as $m): ?>
                    <?php
                    $actCount = countActions($m);
                    $editable = canEditMeeting($m, $user);
                    $subUnit = formatSubUnit($m['division'] ?? null, $m['work_group'] ?? null);
                    ?>
                    <article class="bg-white rounded-2xl border border-slate-200/90 shadow-soft p-4 flex flex-col justify-between gap-3 hover:border-bma-300 transition">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= departmentBadgeClass($m['department'] ?? '') ?>">
                                    <?= e(departmentShortName($m['department'] ?? '')) ?>
                                </span>
                                <span class="font-mono text-[11px] font-semibold text-slate-400 bg-slate-100 px-2 py-0.5 rounded">
                                    <?= e($m['doc_code']) ?>
                                </span>
                            </div>

                            <div>
                                <div class="text-xs font-semibold text-slate-500 flex items-center gap-1.5 flex-wrap">
                                    <span><?= e(formatThaiDate($m['meeting_date'])) ?></span>
                                    <span>•</span>
                                    <span><?= e(formatThaiTimeRange($m['meeting_time'], $m['meeting_end_time'])) ?></span>
                                </div>
                                <a href="view.php?id=<?= (int) $m['id'] ?>" class="block font-bold text-slate-900 hover:text-bma-700 text-[15px] leading-snug mt-1">
                                    <?= e($m['topic']) ?>
                                </a>
                            </div>

                            <div class="text-xs text-slate-600 bg-slate-50 rounded-xl px-3 py-2 space-y-1">
                                <div class="truncate"><span class="text-slate-400">สังกัด:</span> <span class="font-semibold text-slate-800"><?= e($subUnit) ?></span></div>
                                <?php if (!empty($m['location'])): ?>
                                    <div class="truncate"><span class="text-slate-400">สถานที่:</span> <span class="font-medium text-slate-700"><?= e($m['location']) ?></span></div>
                                <?php endif; ?>
                                <div class="truncate"><span class="text-slate-400">ผู้เข้าประชุม:</span> <span class="font-semibold text-slate-800"><?= e($m['attendee_names']) ?></span></div>
                                <?php if ($actCount > 0): ?>
                                    <div class="text-[11px] text-slate-500">เรื่องที่ต้องดำเนินการ <?= $actCount ?> ข้อ</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <div class="flex items-center gap-2">
                                <a href="view.php?id=<?= (int) $m['id'] ?>"
                                   class="flex-1 text-center px-3 py-2 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-xs font-bold shadow-sm transition">
                                    เปิดอ่าน (1 หน้า)
                                </a>
                                <a href="view.php?id=<?= (int) $m['id'] ?>&print=1"
                                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                    พิมพ์ A4
                                </a>
                                <?php if ($editable): ?>
                                    <a href="meeting_form.php?id=<?= (int) $m['id'] ?>"
                                       class="px-3 py-2 rounded-xl border border-sky-200 bg-sky-50 text-sky-800 text-xs font-bold">
                                        แก้ไข
                                    </a>
                                    <form method="post" action="meeting_delete.php" class="inline"
                                          onsubmit="return confirm('ย้ายบันทึกการประชุมนี้ไปไว้ในหน้าประวัติหรือไม่? (สามารถกดกู้คืนได้)');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button type="submit" class="px-2.5 py-2 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-bold">ลบ</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($m['edited_at'])): ?>
                                <div class="text-[11px] text-slate-400 text-right">
                                    แก้ไขล่าสุด: <?= e(formatThaiDateTime($m['edited_at'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- แบ่งหน้า (Pagination) -->
            <?php if ($totalPages > 1): ?>
                <div class="px-4 sm:px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <div class="text-xs font-medium text-slate-500">แสดงหน้า <?= $page ?> จากทั้งหมด <?= $totalPages ?> หน้า</div>
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        <?php
                        $queryBase = $_GET;
                        if ($page > 1):
                            $queryBase['page'] = $page - 1;
                        ?>
                            <a href="index.php?<?= e(http_build_query($queryBase)) ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200">← ก่อนหน้า</a>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++):
                            $queryBase['page'] = $p;
                        ?>
                            <a href="index.php?<?= e(http_build_query($queryBase)) ?>"
                               class="px-3 py-1.5 rounded-lg text-xs font-bold <?= $p === $page ? 'bg-bma-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages):
                            $queryBase['page'] = $page + 1;
                        ?>
                            <a href="index.php?<?= e(http_build_query($queryBase)) ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200">ถัดไป →</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<script src="assets/js/org-cascade.js"></script>
<script>
    initOrgCascade({
        structure: <?= json_encode(ORG_STRUCTURE, JSON_UNESCAPED_UNICODE) ?>,
        deptEl: document.getElementById('filter_department'),
        divWrap: null,
        divEl: document.getElementById('filter_division'),
        groupWrap: null,
        groupEl: document.getElementById('filter_work_group'),
        initialDept: <?= json_encode($department, JSON_UNESCAPED_UNICODE) ?>,
        initialDiv: <?= json_encode($division, JSON_UNESCAPED_UNICODE) ?>,
        initialGroup: <?= json_encode($workGroup, JSON_UNESCAPED_UNICODE) ?>,
        isFilter: true
    });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * หน้าประวัติการสรุปผลประชุมและกู้คืนรายการที่ลบ
 * - แสดงประวัติการบันทึกทั้งหมดของผู้ใช้ (หรือทั้งหมดหากเป็นแอดมิน)
 * - แยกรายการที่ถูกลบ (Soft Delete) พร้อมปุ่ม "กู้คืน" และ "ลบถาวร"
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

requireLogin('กรุณาเข้าสู่ระบบด้วยอีเมล @bangkok.go.th เพื่อดูประวัติและกู้คืนรายการ');

$pdo = getDB();
$user = currentUser();
$isAdmin = ($user['role'] === 'admin');

$tab = (string) ($_GET['tab'] ?? 'all'); // 'all' | 'deleted' | 'active'
if (!in_array($tab, ['all', 'deleted', 'active'], true)) {
    $tab = 'all';
}
$q = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];

if (!$isAdmin) {
    $where[] = 'm.created_by = ?';
    $params[] = (int) $user['id'];
}

if ($q !== '') {
    $where[] = '(m.topic LIKE ? OR m.location LIKE ? OR m.attendee_names LIKE ? OR m.doc_code LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// นับจำนวนแต่ละแท็บ (ตามสิทธิ์ผู้ใช้)
$countBaseWhere = $isAdmin ? '' : 'WHERE created_by = ?';
$countBaseParams = $isAdmin ? [] : [(int) $user['id']];
$cntStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS cnt_all,
        SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS cnt_active,
        SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS cnt_deleted
     FROM meetings {$countBaseWhere}"
);
$cntStmt->execute($countBaseParams);
$counts = $cntStmt->fetch() ?: ['cnt_all' => 0, 'cnt_active' => 0, 'cnt_deleted' => 0];

if ($tab === 'deleted') {
    $where[] = 'm.deleted_at IS NOT NULL';
} elseif ($tab === 'active') {
    $where[] = 'm.deleted_at IS NULL';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT m.*,
               u.full_name AS recorder_name,
               du.full_name AS deleter_name
        FROM meetings m
        LEFT JOIN users u ON u.id = m.created_by
        LEFT JOIN users du ON du.id = m.deleted_by
        {$whereSql}
        ORDER BY COALESCE(m.deleted_at, m.updated_at, m.created_at) DESC, m.id DESC
        LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'ประวัติการสรุปผลประชุม';
$activeNav = 'history';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-7 space-y-5 animate-fade-up">

    <!-- หัวข้อหน้า -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-tight">ประวัติการสรุปผลประชุม & กู้คืนรายการ</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                <?= $isAdmin ? 'แสดงประวัติการบันทึกและรายการที่ถูกลบทั้งหมดในระบบ' : 'ดูประวัติการบันทึกของคุณ และกู้คืนรายการที่เผลอลบกลับมาแสดงหน้าหลักได้ตลอดเวลา' ?>
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="index.php"
               class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                ← กลับหน้าหลัก
            </a>
            <a href="meeting_form.php"
               class="px-4 py-2.5 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-sm font-semibold shadow-sm transition">
                + บันทึกใหม่
            </a>
        </div>
    </section>

    <!-- แท็บสลับมุมมอง + ช่องค้นหา -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-soft flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="history.php?tab=all<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               class="shrink-0 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab === 'all' ? 'bg-bma-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                ประวัติทั้งหมด (<?= (int) ($counts['cnt_all'] ?? 0) ?>)
            </a>
            <a href="history.php?tab=active<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               class="shrink-0 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab === 'active' ? 'bg-bma-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                ใช้งานอยู่ (<?= (int) ($counts['cnt_active'] ?? 0) ?>)
            </a>
            <a href="history.php?tab=deleted<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab === 'deleted' ? 'bg-amber-600 text-white shadow-sm' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' ?>">
                <span>รายการที่ถูกลบ / กู้คืนได้</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold <?= $tab === 'deleted' ? 'bg-white/25 text-white' : 'bg-amber-200 text-amber-900' ?>">
                    <?= (int) ($counts['cnt_deleted'] ?? 0) ?>
                </span>
            </a>
        </div>

        <form method="get" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหาหัวข้อ / รหัสเอกสาร..."
                   class="flex-1 lg:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">ค้นหา</button>
            <?php if ($q !== ''): ?>
                <a href="history.php?tab=<?= e($tab) ?>" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-sm">ล้าง</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- รายการประวัติ -->
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-soft overflow-hidden">
        <?php if (empty($items)): ?>
            <div class="p-12 text-center space-y-2">
                <p class="text-slate-700 font-bold text-base">
                    <?= $tab === 'deleted' ? 'ไม่มีรายการที่ถูกลบในขณะนี้' : 'ยังไม่มีประวัติการบันทึกผลการประชุม' ?>
                </p>
                <p class="text-xs sm:text-sm text-slate-500">
                    <?= $tab === 'deleted' ? 'หากคุณลบรายการจากหน้าหลัก รายการจะถูกย้ายมาเก็บที่นี่เพื่อให้กู้คืนได้' : 'เริ่มบันทึกผลการประชุมใหม่ได้ที่ปุ่ม "+ บันทึกใหม่"' ?>
                </p>
            </div>
        <?php else: ?>
            <!-- ตารางสำหรับจอ Desktop (>= lg) -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200/80">
                            <th class="py-3.5 px-5 font-bold w-44">วัน - เวลาที่ประชุม</th>
                            <th class="py-3.5 px-4 font-bold">หัวข้อประชุม / สถานที่</th>
                            <th class="py-3.5 px-4 font-bold w-48">สำนักงาน / ส่วน / กลุ่มงาน</th>
                            <th class="py-3.5 px-4 font-bold w-40">สถานะ / เวลาบันทึก</th>
                            <th class="py-3.5 px-5 font-bold w-60 text-right">จัดการ / กู้คืน</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php foreach ($items as $m): ?>
                            <?php $isDeleted = !empty($m['deleted_at']); ?>
                            <tr class="<?= $isDeleted ? 'bg-amber-50/35 hover:bg-amber-50/60' : 'hover:bg-bma-50/20' ?> transition">
                                <td class="py-4 px-5 align-top whitespace-nowrap">
                                    <div class="font-bold text-slate-900"><?= e(formatThaiDate($m['meeting_date'])) ?></div>
                                    <div class="text-xs text-slate-500 mt-0.5"><?= e(formatThaiTimeRange($m['meeting_time'], $m['meeting_end_time'])) ?></div>
                                    <div class="inline-block mt-1.5 text-[11px] font-mono font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded"><?= e($m['doc_code']) ?></div>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <a href="view.php?id=<?= (int) $m['id'] ?>" class="font-bold <?= $isDeleted ? 'text-slate-600 line-through decoration-slate-400' : 'text-slate-900 hover:text-bma-700' ?> leading-snug block">
                                        <?= e($m['topic']) ?>
                                    </a>
                                    <?php if (!empty($m['location'])): ?>
                                        <div class="text-xs text-slate-500 mt-0.5">สถานที่: <?= e($m['location']) ?></div>
                                    <?php endif; ?>
                                    <div class="text-xs text-slate-500 mt-0.5">ผู้เข้าประชุม: <?= e($m['attendee_names']) ?></div>
                                </td>
                                <td class="py-4 px-4 align-top space-y-1">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= departmentBadgeClass($m['department'] ?? '') ?>">
                                        <?= e(departmentShortName($m['department'] ?? '')) ?>
                                    </span>
                                    <div class="text-xs font-semibold text-slate-700"><?= e(formatSubUnit($m['division'] ?? null, $m['work_group'] ?? null)) ?></div>
                                </td>
                                <td class="py-4 px-4 align-top text-xs">
                                    <?php if ($isDeleted): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold border border-amber-200">
                                            ถูกลบ (กู้คืนได้)
                                        </span>
                                        <div class="text-slate-500 mt-1">ลบเมื่อ <?= e(formatThaiDateTime($m['deleted_at'])) ?></div>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">
                                            แสดงที่หน้าหลัก
                                        </span>
                                        <div class="text-slate-500 mt-1">บันทึก <?= e(formatThaiDateTime($m['created_at'])) ?></div>
                                        <?php if (!empty($m['edited_at'])): ?>
                                            <div class="text-slate-400 mt-0.5">แก้ไขล่าสุด <?= e(formatThaiDateTime($m['edited_at'])) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="view.php?id=<?= (int) $m['id'] ?>"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition">
                                            ดูข้อมูล
                                        </a>
                                        <?php if ($isDeleted): ?>
                                            <form method="post" action="meeting_restore.php" class="inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                <input type="hidden" name="redirect" value="history.php?tab=<?= e($tab) ?>">
                                                <button type="submit"
                                                        class="px-3 py-1.5 rounded-lg bg-bma-700 hover:bg-bma-800 text-white text-xs font-bold shadow-sm transition">
                                                    ↺ กู้คืน
                                                </button>
                                            </form>
                                            <form method="post" action="meeting_delete.php" class="inline"
                                                  onsubmit="return confirm('ยืนยันการลบถาวร? รายการนี้จะหายออกจากระบบและไม่สามารถกู้คืนได้อีก');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                <input type="hidden" name="mode" value="permanent">
                                                <input type="hidden" name="redirect" value="history.php?tab=deleted">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-red-600 hover:bg-red-50 text-xs font-semibold transition">
                                                    ลบถาวร
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="meeting_form.php?id=<?= (int) $m['id'] ?>"
                                               class="px-2.5 py-1.5 rounded-lg text-sky-700 hover:bg-sky-50 text-xs font-semibold transition">
                                                แก้ไข
                                            </a>
                                            <form method="post" action="meeting_delete.php" class="inline"
                                                  onsubmit="return confirm('ย้ายบันทึกนี้ไปไว้ในรายการที่ถูกลบหรือไม่? (สามารถกู้คืนได้ภายหลัง)');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                <input type="hidden" name="redirect" value="history.php?tab=<?= e($tab) ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-red-600 hover:bg-red-50 text-xs font-semibold transition">
                                                    ลบ
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- การ์ดสำหรับมือถือ / แท็บเล็ต (< lg) -->
            <div class="lg:hidden grid grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-slate-50/50">
                <?php foreach ($items as $m): ?>
                    <?php $isDeleted = !empty($m['deleted_at']); ?>
                    <article class="bg-white rounded-2xl border <?= $isDeleted ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200/90' ?> shadow-soft p-4 flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= departmentBadgeClass($m['department'] ?? '') ?>">
                                    <?= e(departmentShortName($m['department'] ?? '')) ?> • <?= e(formatSubUnit($m['division'] ?? null, $m['work_group'] ?? null)) ?>
                                </span>
                                <?php if ($isDeleted): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200">ถูกลบ (กู้คืนได้)</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">แสดงที่หน้าหลัก</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs text-slate-500">
                                <?= e(formatThaiDate($m['meeting_date'])) ?> • <span class="font-mono"><?= e($m['doc_code']) ?></span>
                            </div>
                            <a href="view.php?id=<?= (int) $m['id'] ?>" class="block font-bold <?= $isDeleted ? 'text-slate-600 line-through' : 'text-slate-900' ?> leading-snug">
                                <?= e($m['topic']) ?>
                            </a>
                            <div class="text-xs text-slate-500">
                                <?= $isDeleted ? 'ลบเมื่อ: ' . e(formatThaiDateTime($m['deleted_at'])) : 'บันทึกเมื่อ: ' . e(formatThaiDateTime($m['created_at'])) ?>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <a href="view.php?id=<?= (int) $m['id'] ?>"
                               class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                                ดูข้อมูล
                            </a>
                            <?php if ($isDeleted): ?>
                                <form method="post" action="meeting_restore.php" class="flex-1">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="redirect" value="history.php?tab=<?= e($tab) ?>">
                                    <button type="submit" class="w-full px-3 py-2 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-xs font-bold shadow-sm">
                                        ↺ กู้คืนรายการ
                                    </button>
                                </form>
                                <form method="post" action="meeting_delete.php"
                                      onsubmit="return confirm('ยืนยันการลบถาวร? จะไม่สามารถกู้คืนได้อีก');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="mode" value="permanent">
                                    <input type="hidden" name="redirect" value="history.php?tab=deleted">
                                    <button type="submit" class="px-2.5 py-2 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-bold">ลบถาวร</button>
                                </form>
                            <?php else: ?>
                                <a href="meeting_form.php?id=<?= (int) $m['id'] ?>" class="flex-1 text-center px-3 py-2 rounded-xl border border-sky-200 bg-sky-50 text-sky-800 text-xs font-bold">
                                    แก้ไข
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

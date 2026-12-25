<?php
/**
 * หน้า 1-Page สรุปการประชุมที่ไปเข้าร่วม
 * - บนมือถือ/แท็บเล็ต: จัดเรียงสวยงาม อ่านง่าย ไม่ล้นจอ ไม่บีบตาราง
 * - บนคอมพิวเตอร์: พรีวิวกระดาษ A4 สมจริง
 * - เมื่อสั่งพิมพ์ (Print Out): จัดหน้า A4 แนวตั้ง 1 แผ่นพอดีสำหรับเก็บ Hard Copy ส่งเลขาฯ
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

enforceViewAccess();

$id = (int) ($_GET['id'] ?? 0);
$autoPrint = isset($_GET['print']) && $_GET['print'] === '1';

if ($id <= 0) {
    setFlash('error', 'ไม่พบรหัสรายการประชุม');
    header('Location: index.php');
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'SELECT m.*,
            u.full_name AS recorder_name,
            u.work_group AS recorder_group,
            u.department AS recorder_dept
     FROM meetings m
     LEFT JOIN users u ON u.id = m.created_by
     WHERE m.id = ?
     LIMIT 1'
);
$stmt->execute([$id]);
$meeting = $stmt->fetch();

if (!$meeting) {
    setFlash('error', 'ไม่พบข้อมูลการประชุมรายการนี้');
    header('Location: index.php');
    exit;
}

$user = currentUser();
$editable = canEditMeeting($meeting, $user);
$isDeleted = !empty($meeting['deleted_at']);

if ($isDeleted && !$editable) {
    setFlash('error', 'ไม่พบข้อมูลการประชุมรายการนี้');
    header('Location: index.php');
    exit;
}

$summaries = extractSummaries($meeting);
$actions   = extractActions($meeting);

$deptDisplay = !empty($meeting['department']) ? $meeting['department'] : ($meeting['recorder_dept'] ?? 'สำนักงานพัฒนาระบบบริการทางการแพทย์');
$subUnitDisplay = formatSubUnit($meeting['division'] ?? null, $meeting['work_group'] ?? null);

$pageTitle = '1-Page สรุปการประชุม: ' . mb_strimwidth($meeting['topic'], 0, 50, '...', 'UTF-8');
$activeNav = '';
require __DIR__ . '/includes/header.php';
?>

<!-- แถบเครื่องมือด้านบน (ซ่อนตอนพิมพ์) -->
<div class="no-print max-w-[210mm] mx-auto px-3.5 sm:px-4 md:px-0 pt-5 pb-4 space-y-3 animate-fade-up">
    <?php if ($isDeleted): ?>
        <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-soft">
            <div class="text-xs sm:text-sm">
                <div class="font-bold">รายการนี้ถูกย้ายไปอยู่ในประวัติการลบแล้ว</div>
                <div class="text-amber-800/90 mt-0.5">ลบเมื่อ <?= e(formatThaiDateTime($meeting['deleted_at'])) ?> — สามารถกดกู้คืนกลับมาแสดงหน้าหลักได้ทันที</div>
            </div>
            <form method="post" action="meeting_restore.php" class="shrink-0">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $meeting['id'] ?>">
                <input type="hidden" name="redirect" value="view.php?id=<?= (int) $meeting['id'] ?>">
                <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    ↺ กู้คืนรายการนี้
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="flex items-center gap-2">
            <a href="<?= $isDeleted ? 'history.php?tab=deleted' : 'index.php' ?>" class="text-center px-3.5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition">
                <?= $isDeleted ? '← กลับหน้าประวัติ' : '← กลับหน้าหลัก' ?>
            </a>
        </div>

        <div class="grid <?= ($editable && !$isDeleted) ? 'grid-cols-2' : 'grid-cols-1' ?> sm:flex items-center gap-2">
            <?php if ($editable && !$isDeleted): ?>
                <a href="meeting_form.php?id=<?= (int) $meeting['id'] ?>"
                   class="text-center px-3.5 py-2 rounded-xl border border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100 text-xs sm:text-sm font-bold transition">
                    แก้ไขข้อมูล
                </a>
            <?php endif; ?>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>พิมพ์ 1-Page (A4) ส่งเลขาฯ</span>
            </button>
        </div>
    </div>
</div>

<!-- =================================================================== -->
<!-- เอกสาร 1-Page A4 สำหรับดูบนทุกหน้าจอและสั่ง Print Out เก็บ Hard Copy -->
<!-- =================================================================== -->
<div class="px-3.5 sm:px-4 md:px-0 pb-6 print-reset">
    <article id="a4-sheet" class="a4-paper rounded-2xl shadow-card border border-slate-200/90 flex flex-col justify-between">
        <div>
            <!-- หัวกระดาษราชการ 1-Page -->
            <div class="border-b-2 border-bma-700 pb-3.5 mb-4 flex flex-col sm:flex-row print:flex-row sm:items-center print:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="assets/img/logo-msd.png"
                         alt="สำนักการแพทย์ กรุงเทพมหานคร"
                         class="w-12 h-12 sm:w-14 sm:h-14 print:w-14 print:h-14 object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-bma-700 tracking-wide">
                            สำนักการแพทย์ กรุงเทพมหานคร • <?= e($deptDisplay) ?>
                        </div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 mt-0.5 leading-tight">
                            สรุปการประชุมที่ไปเข้าร่วม (1-Page Summary)
                        </h1>
                    </div>
                </div>
                <div class="flex sm:block print:block items-center justify-between sm:text-right print:text-right shrink-0 gap-2">
                    <div class="inline-block px-2.5 py-1 rounded-lg bg-bma-50 border border-bma-200 text-bma-900 font-mono text-xs font-bold">
                        <?= e($meeting['doc_code']) ?>
                    </div>
                    <div class="text-[11px] text-slate-500 sm:mt-1 print:mt-1">
                        วันที่บันทึก: <?= e(formatThaiDate(substr((string) $meeting['created_at'], 0, 10))) ?>
                    </div>
                </div>
            </div>

            <!-- ข้อมูลพื้นฐานการประชุม (ข้อ 1 - 5): การ์ดอ่านง่ายบนมือถือ, ตารางราชการบน sm+ และตอน Print -->
            <div class="sm:hidden print:hidden rounded-xl border border-slate-200 bg-slate-50/70 divide-y divide-slate-200 text-sm mb-4">
                <div class="p-3">
                    <div class="text-[11px] font-bold text-slate-500">หัวข้อการประชุม</div>
                    <div class="font-extrabold text-slate-900 mt-0.5 leading-snug"><?= e($meeting['topic']) ?></div>
                </div>
                <?php if (!empty($meeting['location'])): ?>
                <div class="p-3">
                    <div class="text-[11px] font-bold text-slate-500">สถานที่ประชุม</div>
                    <div class="font-semibold text-slate-900 mt-0.5"><?= e($meeting['location']) ?></div>
                </div>
                <?php endif; ?>
                <div class="grid grid-cols-2 divide-x divide-slate-200">
                    <div class="p-3">
                        <div class="text-[11px] font-bold text-slate-500">วัน - เวลา ที่ประชุม</div>
                        <div class="font-semibold text-slate-900 mt-0.5"><?= e(formatThaiDate($meeting['meeting_date'], true)) ?></div>
                        <div class="text-xs text-slate-600">เวลา <?= e(formatThaiTimeRange($meeting['meeting_time'], $meeting['meeting_end_time'])) ?></div>
                    </div>
                    <div class="p-3">
                        <div class="text-[11px] font-bold text-slate-500">สังกัด</div>
                        <div class="font-bold text-bma-800 mt-0.5"><?= e($subUnitDisplay) ?></div>
                        <div class="text-xs text-slate-500"><?= e($deptDisplay) ?></div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="text-[11px] font-bold text-slate-500">ผู้เข้าประชุม</div>
                    <div class="font-medium text-slate-900 mt-0.5"><?= e($meeting['attendee_names']) ?></div>
                </div>
            </div>

            <table class="hidden sm:table print:table a4-table text-sm mb-4">
                <tbody>
                    <tr>
                        <th class="w-40 text-left">หัวข้อการประชุม</th>
                        <td colspan="3" class="font-bold text-slate-900 text-[15px] leading-snug">
                            <?= e($meeting['topic']) ?>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-left">สถานที่ประชุม</th>
                        <td colspan="3" class="text-slate-900">
                            <?= e(!empty($meeting['location']) ? $meeting['location'] : '-') ?>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-left">วัน - เวลา ที่ประชุม</th>
                        <td class="w-56">
                            <?= e(formatThaiDate($meeting['meeting_date'], true)) ?><br>
                            <span class="text-slate-600">เวลา <?= e(formatThaiTimeRange($meeting['meeting_time'], $meeting['meeting_end_time'])) ?></span>
                        </td>
                        <th class="w-32 text-left">สังกัด</th>
                        <td>
                            <span class="font-bold text-slate-900"><?= e($subUnitDisplay) ?></span>
                            <span class="text-slate-500 text-xs block"><?= e($deptDisplay) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-left">ผู้เข้าประชุม</th>
                        <td colspan="3" class="text-slate-900">
                            <?= e($meeting['attendee_names']) ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- ข้อ 5: สรุปสาระสำคัญ (1 - 4 ข้อ) -->
            <div class="mb-4">
                <div class="bg-bma-700 text-white px-3.5 py-2 rounded-t-xl print:rounded-t-lg text-sm font-bold flex items-center justify-between">
                    <span>1. สรุปสาระสำคัญจากการประชุม</span>
                    <span class="text-xs font-medium text-emerald-100"><?= count($summaries) ?> ประเด็น</span>
                </div>
                <div class="border border-t-0 border-slate-300 rounded-b-xl print:rounded-b-lg p-3.5 bg-white">
                    <?php if (empty($summaries)): ?>
                        <p class="text-sm text-slate-400 italic text-center py-2">— ไม่ได้ระบุสาระสำคัญเพิ่มเติม —</p>
                    <?php else: ?>
                        <ol class="space-y-2 text-sm text-slate-800 leading-relaxed">
                            <?php foreach ($summaries as $idx => $item): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="font-extrabold text-bma-800 shrink-0"><?= $idx + 1 ?>.</span>
                                    <span class="whitespace-pre-line"><?= e($item) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ข้อ 6: เรื่องที่ สพบ. ต้องดำเนินการ + มอบหมาย (1 - 4 ข้อ) -->
            <div class="mb-5">
                <div class="bg-slate-800 text-white px-3.5 py-2 rounded-t-xl print:rounded-t-lg text-sm font-bold flex items-center justify-between">
                    <span>2. เรื่องที่ต้องดำเนินการ และมอบหมาย</span>
                    <span class="text-xs font-medium text-slate-300"><?= count($actions) ?> รายการ</span>
                </div>

                <!-- มุมมองการ์ดบนมือถือ -->
                <div class="sm:hidden print:hidden border border-t-0 border-slate-300 rounded-b-xl divide-y divide-slate-200 bg-white">
                    <?php if (empty($actions)): ?>
                        <p class="text-sm text-slate-400 italic text-center py-4 px-3">— ไม่มีเรื่องที่ สพบ. ต้องดำเนินการเพิ่มเติม (เพื่อทราบ) —</p>
                    <?php else: ?>
                        <?php foreach ($actions as $idx => $row): ?>
                            <div class="p-3.5 space-y-2">
                                <div class="text-sm font-semibold text-slate-900 leading-relaxed whitespace-pre-line">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded bg-slate-800 text-white text-xs font-bold mr-1.5"><?= $idx + 1 ?></span><?= e($row['action'] !== '' ? $row['action'] : '-') ?>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-xs">
                                    <span class="font-bold text-bma-800 bg-bma-50 px-2.5 py-1 rounded-lg">
                                        มอบหมาย: <?= e($row['assignee'] !== '' ? $row['assignee'] : '-') ?>
                                    </span>
                                    <?php if (($row['deadline'] ?? '') !== ''): ?>
                                        <span class="font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg">
                                            ระยะเวลา: <?= e($row['deadline']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- มุมมองตารางราชการบน sm+ และตอน Print -->
                <table class="hidden sm:table print:table a4-table text-sm">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">ข้อ</th>
                            <th class="text-left">เรื่องที่ สพบ. ต้องดำเนินการ</th>
                            <th class="w-40 text-left">มอบหมาย / ผู้รับผิดชอบ</th>
                            <th class="w-36 text-left">ระยะเวลาดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($actions)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-slate-400 italic py-3">
                                    — ไม่มีเรื่องที่ สพบ. ต้องดำเนินการเพิ่มเติม (เพื่อทราบ) —
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($actions as $idx => $row): ?>
                                <tr>
                                    <td class="text-center font-bold text-slate-700"><?= $idx + 1 ?></td>
                                    <td class="whitespace-pre-line text-slate-900 leading-relaxed"><?= e($row['action'] !== '' ? $row['action'] : '-') ?></td>
                                    <td class="font-semibold text-slate-800"><?= e($row['assignee'] !== '' ? $row['assignee'] : '-') ?></td>
                                    <td class="text-slate-700"><?= e(($row['deadline'] ?? '') !== '' ? $row['deadline'] : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ส่วนลงนามสำหรับเสนอ ผอ.ส่วนฯ และเก็บ Hard Copy ส่งเลขาฯ -->
        <div class="avoid-break pt-3 border-t border-slate-300">
            <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-4 sm:gap-6 text-xs text-slate-700">
                <!-- ฝั่งซ้าย: ผู้รายงานผลประชุม -->
                <div class="border border-slate-200 rounded-xl print:rounded-lg p-3.5">
                    <div class="font-bold text-slate-900 mb-4">ผู้รายงาน / ผู้เข้าประชุม</div>
                    <div class="mt-6 text-center space-y-1">
                        <div>ลงชื่อ ............................................................</div>
                        <div class="font-bold text-slate-900">( <?= e($meeting['recorder_name'] ?? $meeting['attendee_names']) ?> )</div>
                        <div class="text-slate-500"><?= e($subUnitDisplay) ?> • <?= e(departmentShortName($deptDisplay)) ?></div>
                        <div class="text-slate-500">วันที่ <?= e(formatThaiDate(substr((string) $meeting['created_at'], 0, 10))) ?></div>
                    </div>
                </div>

                <!-- ฝั่งขวา: ช่องสำหรับ ผอ.ส่วนฯ บนเอกสาร Hard Copy -->
                <div class="border border-slate-200 rounded-xl print:rounded-lg p-3.5">
                    <div class="font-bold text-slate-900 mb-2">ความเห็น / ทราบ (ผอ.ส่วนฯ)</div>
                    <div class="flex items-center gap-4 mb-2 text-slate-700">
                        <span>☐ ทราบ</span>
                        <span>☐ มอบหมายเพิ่มเติม</span>
                    </div>
                    <div class="border-b border-dotted border-slate-400 h-5 mb-2"></div>
                    <div class="mt-3 text-center space-y-1">
                        <div>ลงชื่อ ............................................................</div>
                        <div class="font-bold text-slate-900">( ...................................................... )</div>
                        <div class="text-slate-500">ผู้อำนวยการส่วนฯ • วันที่ ......../......../........</div>
                    </div>
                </div>
            </div>

            <!-- ท้ายกระดาษสำหรับเลขาฯ เก็บแฟ้ม Hard Copy -->
            <div class="mt-3 pt-2 border-t border-dashed border-slate-300 flex flex-col sm:flex-row print:flex-row sm:items-center print:items-center justify-between gap-1 text-[11px] text-slate-500">
                <span>เอกสารสำหรับเก็บ Hard Copy ส่งฝ่ายเลขานุการ • <?= e($deptDisplay) ?></span>
                <span>พิมพ์เมื่อ <?= e(formatThaiDateTime(date('Y-m-d H:i:s'))) ?> | <?= e($meeting['doc_code']) ?></span>
            </div>
        </div>
    </article>
</div>

<?php if ($autoPrint): ?>
<script>
    window.addEventListener('load', function () {
        setTimeout(function () {
            window.print();
        }, 350);
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

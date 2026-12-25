<?php
/**
 * หน้าฟอร์มบันทึก / แก้ไขผลการประชุม (บังคับล็อกอิน @bangkok.go.th)
 * ดีไซน์แยกสัดส่วน 6 ข้อชัดเจน รองรับทั้งมือถือ แท็บเล็ต และคอมพิวเตอร์
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

requireLogin('กรุณาเข้าสู่ระบบด้วยอีเมล @bangkok.go.th เพื่อบันทึกผลการประชุม');

$pdo = getDB();
$user = currentUser();
$allUsers = getAllRegisteredUsers($pdo);

$editId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $editId > 0;
$existing = null;

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM meetings WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        setFlash('error', 'ไม่พบข้อมูลการประชุมที่ต้องการแก้ไข');
        header('Location: index.php');
        exit;
    }

    if (!canEditMeeting($existing, $user)) {
        setFlash('error', 'คุณไม่มีสิทธิ์แก้ไขบันทึกการประชุมรายการนี้');
        header('Location: view.php?id=' . $editId);
        exit;
    }

    if (!empty($existing['deleted_at'])) {
        setFlash('warning', 'รายการนี้อยู่ในประวัติการลบ กรุณากด "กู้คืน" ก่อนทำการแก้ไข');
        header('Location: history.php?tab=deleted');
        exit;
    }
}

$initialAttendees = [];
if ($existing && trim((string) ($existing['attendee_names'] ?? '')) !== '') {
    $parts = array_map('trim', explode(',', (string) $existing['attendee_names']));
    $initialAttendees = array_values(array_filter($parts, static fn(string $v): bool => $v !== ''));
}
if (empty($initialAttendees)) {
    $initialAttendees = [$user['full_name']];
}

$initialSummaries = $existing ? extractSummaries($existing) : [];
if (empty($initialSummaries)) {
    $initialSummaries = ['', ''];
}

$initialActions = $existing ? extractActions($existing) : [];
if (empty($initialActions)) {
    $initialActions = [
        ['action' => '', 'assignee' => '', 'deadline' => ''],
        ['action' => '', 'assignee' => '', 'deadline' => ''],
    ];
}

$form = [
    'meeting_date'     => $existing['meeting_date'] ?? date('Y-m-d'),
    'meeting_time'     => isset($existing['meeting_time']) ? substr((string) $existing['meeting_time'], 0, 5) : '09:00',
    'meeting_end_time' => !empty($existing['meeting_end_time']) ? substr((string) $existing['meeting_end_time'], 0, 5) : '',
    'topic'            => $existing['topic'] ?? '',
    'location'         => $existing['location'] ?? '',
    'department'       => $existing['department'] ?? $user['department'],
    'division'         => $existing ? (string) ($existing['division'] ?? '') : (string) ($user['division'] ?? ''),
    'work_group'       => $existing ? (string) ($existing['work_group'] ?? '') : (string) ($user['work_group'] ?? ''),
    'attendees'        => $initialAttendees,
    'summaries'        => $initialSummaries,
    'actions'          => $initialActions,
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'หน้าเว็บหมดเวลา กรุณาลองกดบันทึกใหม่อีกครั้ง';
    } else {
        $form['meeting_date']     = trim((string) ($_POST['meeting_date'] ?? ''));
        $form['meeting_time']     = trim((string) ($_POST['meeting_time'] ?? ''));
        $form['meeting_end_time'] = trim((string) ($_POST['meeting_end_time'] ?? ''));
        $form['topic']            = trim((string) ($_POST['topic'] ?? ''));
        $form['location']         = trim((string) ($_POST['location'] ?? ''));
        $form['department']       = trim((string) ($_POST['department'] ?? ''));
        $form['division']         = trim((string) ($_POST['division'] ?? ''));
        $form['work_group']       = trim((string) ($_POST['work_group'] ?? ''));

        $rawAttendees = $_POST['attendees'] ?? [];
        if (!is_array($rawAttendees)) {
            $rawAttendees = [$rawAttendees];
        }
        $cleanAttendees = [];
        foreach ($rawAttendees as $name) {
            $trimmed = trim((string) $name);
            if ($trimmed !== '') {
                $cleanAttendees[] = $trimmed;
            }
        }
        $form['attendees'] = !empty($cleanAttendees) ? $cleanAttendees : [''];
        $attendeeNamesStr = implode(', ', $cleanAttendees);

        // รับรายการสรุปสาระสำคัญ (ไม่จำกัดจำนวนข้อ)
        $rawSummaries = $_POST['summaries'] ?? [];
        if (!is_array($rawSummaries)) {
            $rawSummaries = [$rawSummaries];
        }
        $cleanSummaries = [];
        foreach ($rawSummaries as $sVal) {
            $t = trim((string) $sVal);
            if ($t !== '') {
                $cleanSummaries[] = $t;
            }
        }
        $form['summaries'] = !empty($cleanSummaries) ? $cleanSummaries : ['', ''];

        // รับรายการเรื่องที่ สพบ. ต้องดำเนินการ + มอบหมาย + ระยะเวลาดำเนินการ (ไม่จำกัดจำนวนข้อ)
        $rawActions = $_POST['actions'] ?? [];
        $rawAssignees = $_POST['assignees'] ?? [];
        $rawDeadlines = $_POST['deadlines'] ?? [];
        if (!is_array($rawActions)) {
            $rawActions = [$rawActions];
        }
        if (!is_array($rawAssignees)) {
            $rawAssignees = [$rawAssignees];
        }
        if (!is_array($rawDeadlines)) {
            $rawDeadlines = [$rawDeadlines];
        }
        $maxActLen = max(count($rawActions), count($rawAssignees), count($rawDeadlines));
        $cleanActions = [];
        for ($i = 0; $i < $maxActLen; $i++) {
            $actText = trim((string) ($rawActions[$i] ?? ''));
            $asgText = trim((string) ($rawAssignees[$i] ?? ''));
            $dlText  = trim((string) ($rawDeadlines[$i] ?? ''));
            if ($actText !== '' || $asgText !== '' || $dlText !== '') {
                $cleanActions[] = [
                    'action'   => $actText,
                    'assignee' => $asgText,
                    'deadline' => $dlText,
                ];
            }
        }
        $form['actions'] = !empty($cleanActions) ? $cleanActions : [
            ['action' => '', 'assignee' => '', 'deadline' => ''],
            ['action' => '', 'assignee' => '', 'deadline' => ''],
        ];

        // จับคู่ attendee_user_id หากชื่อคนแรกตรงกับผู้ใช้ในระบบ (ไม่บังคับ)
        $validAttendeeId = null;
        if (!empty($cleanAttendees)) {
            foreach ($allUsers as $u) {
                if ($u['full_name'] === $cleanAttendees[0]) {
                    $validAttendeeId = (int) $u['id'];
                    break;
                }
            }
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['meeting_date'])) {
            $errors[] = 'กรุณาระบุวันที่เข้าประชุมให้ถูกต้อง';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $form['meeting_time'])) {
            $errors[] = 'กรุณาระบุเวลาเริ่มประชุมให้ถูกต้อง';
        }
        if ($form['meeting_end_time'] !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $form['meeting_end_time'])) {
            $errors[] = 'กรุณาระบุเวลาสิ้นสุดประชุมให้ถูกต้อง';
        }
        if ($form['topic'] === '') {
            $errors[] = 'กรุณากรอกหัวข้อการประชุม';
        }
        if ($form['location'] === '') {
            $errors[] = 'กรุณากรอกสถานที่ประชุม';
        }
        $org = validateOrgSelection($form['department'], $form['division'], $form['work_group']);
        if (!$org['valid']) {
            $errors[] = $org['error'];
        }
        if (empty($cleanAttendees)) {
            $errors[] = 'กรุณากรอกชื่อผู้เข้าประชุมอย่างน้อย 1 คน';
        }

        if (empty($errors)) {
            $startTimeSql = strlen($form['meeting_time']) === 5 ? $form['meeting_time'] . ':00' : $form['meeting_time'];
            $endTimeSql = $form['meeting_end_time'] !== ''
                ? (strlen($form['meeting_end_time']) === 5 ? $form['meeting_end_time'] . ':00' : $form['meeting_end_time'])
                : null;

            $nullable = static function (?string $val): ?string {
                $v = trim((string) $val);
                return $v === '' ? null : $v;
            };

            $summariesJson = json_encode($cleanSummaries, JSON_UNESCAPED_UNICODE);
            $actionsJson   = json_encode($cleanActions, JSON_UNESCAPED_UNICODE);

            // คงค่า 4 ข้อแรกไว้ในคอลัมน์เดิมด้วยเพื่อความเข้ากันได้ย้อนหลัง
            $s1 = $nullable($cleanSummaries[0] ?? null);
            $s2 = $nullable($cleanSummaries[1] ?? null);
            $s3 = $nullable($cleanSummaries[2] ?? null);
            $s4 = $nullable($cleanSummaries[3] ?? null);
            $a1 = $nullable($cleanActions[0]['action'] ?? null);
            $g1 = $nullable($cleanActions[0]['assignee'] ?? null);
            $a2 = $nullable($cleanActions[1]['action'] ?? null);
            $g2 = $nullable($cleanActions[1]['assignee'] ?? null);
            $a3 = $nullable($cleanActions[2]['action'] ?? null);
            $g3 = $nullable($cleanActions[2]['assignee'] ?? null);
            $a4 = $nullable($cleanActions[3]['action'] ?? null);
            $g4 = $nullable($cleanActions[3]['assignee'] ?? null);

            if ($isEdit) {
                $sql = 'UPDATE meetings SET
                            meeting_date = ?, meeting_time = ?, meeting_end_time = ?,
                            topic = ?, location = ?, department = ?, division = ?, work_group = ?, attendee_user_id = ?, attendee_names = ?,
                            summary_1 = ?, summary_2 = ?, summary_3 = ?, summary_4 = ?,
                            action_1 = ?, assignee_1 = ?, action_2 = ?, assignee_2 = ?,
                            action_3 = ?, assignee_3 = ?, action_4 = ?, assignee_4 = ?,
                            summaries_json = ?, actions_json = ?,
                            edited_at = NOW()
                        WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $form['meeting_date'],
                    $startTimeSql,
                    $endTimeSql,
                    $form['topic'],
                    $form['location'],
                    $org['department'],
                    $org['division'],
                    $org['work_group'],
                    $validAttendeeId,
                    $attendeeNamesStr,
                    $s1, $s2, $s3, $s4,
                    $a1, $g1, $a2, $g2, $a3, $g3, $a4, $g4,
                    $summariesJson,
                    $actionsJson,
                    $editId,
                ]);
                setFlash('success', 'แก้ไขบันทึกผลการประชุมเรียบร้อยแล้ว');
                header('Location: view.php?id=' . $editId);
                exit;
            } else {
                $docCode = generateDocCode($pdo, $form['meeting_date'], $org['department']);
                $sql = 'INSERT INTO meetings (
                            doc_code, meeting_date, meeting_time, meeting_end_time,
                            topic, location, department, division, work_group, attendee_user_id, attendee_names,
                            summary_1, summary_2, summary_3, summary_4,
                            action_1, assignee_1, action_2, assignee_2,
                            action_3, assignee_3, action_4, assignee_4,
                            summaries_json, actions_json,
                            created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $docCode,
                    $form['meeting_date'],
                    $startTimeSql,
                    $endTimeSql,
                    $form['topic'],
                    $form['location'],
                    $org['department'],
                    $org['division'],
                    $org['work_group'],
                    $validAttendeeId,
                    $attendeeNamesStr,
                    $s1, $s2, $s3, $s4,
                    $a1, $g1, $a2, $g2, $a3, $g3, $a4, $g4,
                    $summariesJson,
                    $actionsJson,
                    (int) $user['id'],
                ]);
                $newId = (int) $pdo->lastInsertId();
                setFlash('success', 'บันทึกผลการประชุมเรียบร้อยแล้ว (' . $docCode . ') พร้อมดูสรุป 1-Page และสั่งพิมพ์ได้ทันที');
                header('Location: view.php?id=' . $newId);
                exit;
            }
        }
    }
}

$pageTitle = $isEdit ? 'แก้ไขบันทึกผลการประชุม' : 'บันทึกผลการประชุมใหม่';
$activeNav = 'create';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-3.5 sm:px-6 py-6 sm:py-8 space-y-5 animate-fade-up">

    <!-- หัวข้อหน้า -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="inline-flex items-center gap-1.5 text-xs font-bold text-bma-700 bg-bma-50 border border-bma-200 px-2.5 py-0.5 rounded-full mb-1.5">
                แบบสรุปการประชุม 1 หน้า • สำนักการแพทย์ กทม.
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                <?= $isEdit ? 'แก้ไขบันทึกผลการประชุม' : 'บันทึกผลการประชุมที่ไปเข้าร่วม' ?>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                ผู้บันทึก: <span class="font-bold text-slate-700"><?= e($user['full_name']) ?></span>
                (<?= e(departmentShortName($user['department'])) ?> • <?= e(formatSubUnit($user['division'] ?? null, $user['work_group'] ?? null)) ?>)
            </p>
        </div>
        <a href="<?= $isEdit ? 'view.php?id=' . $editId : 'index.php' ?>"
           class="self-start sm:self-auto px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
            ← ย้อนกลับ
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 text-sm space-y-1 shadow-soft">
            <div class="font-bold">กรุณาตรวจสอบข้อมูลต่อไปนี้:</div>
            <ul class="list-disc list-inside space-y-0.5">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-4 sm:space-y-5">
        <?= csrfField() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $editId ?>">
        <?php endif; ?>

        <!-- การ์ด 1: ข้อมูลการประชุมพื้นฐาน (ข้อ 1 - 5) -->
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 bg-bma-700 text-white flex items-center justify-between">
                <span class="font-bold text-sm sm:text-base">ข้อมูลทั่วไปของการประชุม (ข้อ 1 - 5)</span>
                <span class="text-xs bg-white/20 px-2.5 py-0.5 rounded-full font-semibold">จำเป็นต้องกรอก</span>
            </div>

            <div class="p-4 sm:p-6 space-y-5">
                <!-- ข้อ 1: วัน - เวลา ที่ประชุม -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-bma-50 text-bma-800 border border-bma-200 text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">วัน - เวลา ที่ประชุม <span class="text-red-500">*</span></h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:pl-9">
                        <div>
                            <label for="meeting_date" class="block text-xs font-semibold text-slate-600 mb-1">วันที่เข้าประชุม <span class="text-red-500">*</span></label>
                            <input type="date" id="meeting_date" name="meeting_date" required
                                   value="<?= e($form['meeting_date']) ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                        </div>
                        <div>
                            <label for="meeting_time" class="block text-xs font-semibold text-slate-600 mb-1">เวลาเริ่มประชุม <span class="text-red-500">*</span></label>
                            <input type="time" id="meeting_time" name="meeting_time" required
                                   value="<?= e($form['meeting_time']) ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                        </div>
                        <div>
                            <label for="meeting_end_time" class="block text-xs font-semibold text-slate-600 mb-1">เวลาสิ้นสุด (ไม่บังคับ)</label>
                            <input type="time" id="meeting_end_time" name="meeting_end_time"
                                   value="<?= e($form['meeting_end_time']) ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- ข้อ 2: หัวข้อประชุม -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-bma-50 text-bma-800 border border-bma-200 text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">หัวข้อประชุม <span class="text-red-500">*</span></h2>
                    </div>
                    <div class="sm:pl-9">
                        <input type="text" id="topic" name="topic" required maxlength="500"
                               value="<?= e($form['topic']) ?>"
                               placeholder="ระบุชื่อเรื่อง / หัวข้อการประชุมที่ไปเข้าร่วม"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- ข้อ 3: สถานที่ประชุม -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-bma-50 text-bma-800 border border-bma-200 text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">สถานที่ประชุม <span class="text-red-500">*</span></h2>
                    </div>
                    <div class="sm:pl-9">
                        <input type="text" id="location" name="location" required maxlength="255"
                               value="<?= e($form['location']) ?>"
                               placeholder="ระบุสถานที่ประชุม เช่น ห้องประชุมสำนักการแพทย์ ชั้น 2 หรือ ประชุมออนไลน์ (Zoom)"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- ข้อ 4: สำนักงาน / ส่วน / กลุ่มงาน (Cascading Dropdown 3 ระดับ) -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-bma-50 text-bma-800 border border-bma-200 text-xs font-extrabold flex items-center justify-center shrink-0">4</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">สำนักงาน / ส่วน / กลุ่มงาน <span class="text-red-500">*</span></h2>
                    </div>
                    <div class="sm:pl-9 grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label for="department" class="block text-xs font-semibold text-slate-600 mb-1">สำนักงาน <span class="text-red-500">*</span></label>
                            <select id="department" name="department" required
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                <option value="">-- เลือกสำนักงาน --</option>
                                <?php foreach (DEPARTMENTS as $dept): ?>
                                    <option value="<?= e($dept) ?>" <?= $form['department'] === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="divisionWrap" class="hidden">
                            <label for="division" class="block text-xs font-semibold text-slate-600 mb-1">ส่วน / ฝ่าย / ศูนย์ <span class="text-red-500">*</span></label>
                            <select id="division" name="division"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                <option value="">-- เลือกส่วน / ฝ่าย / ศูนย์ --</option>
                            </select>
                        </div>

                        <div id="workGroupWrap" class="hidden">
                            <label for="work_group" class="block text-xs font-semibold text-slate-600 mb-1">กลุ่มงาน <span class="text-red-500">*</span></label>
                            <select id="work_group" name="work_group"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                <option value="">-- เลือกกลุ่มงาน --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- ข้อ 5: ผู้เข้าประชุม (ช่องกรอกชื่อ + เพิ่มผู้เข้าประชุมได้หลายคน) -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-bma-50 text-bma-800 border border-bma-200 text-xs font-extrabold flex items-center justify-center shrink-0">5</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">ผู้เข้าประชุม <span class="text-red-500">*</span></h2>
                    </div>

                    <datalist id="attendeeSuggestions">
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= e($u['full_name']) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>

                    <div class="sm:pl-9 space-y-2.5">
                        <div id="attendeeRows" class="space-y-2">
                            <?php foreach ($form['attendees'] as $idx => $attName): ?>
                                <div class="attendee-row flex items-center gap-2">
                                    <span class="attendee-num w-6 text-xs font-bold text-slate-400 text-right shrink-0"><?= $idx + 1 ?>.</span>
                                    <input type="text" name="attendees[]" list="attendeeSuggestions"
                                           <?= $idx === 0 ? 'required' : '' ?>
                                           value="<?= e($attName) ?>"
                                           placeholder="กรอกชื่อ-สกุล ผู้เข้าประชุม"
                                           class="flex-1 min-w-0 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                    <button type="button"
                                            class="remove-attendee-btn <?= count($form['attendees']) <= 1 ? 'hidden' : '' ?> px-3 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold shrink-0 transition"
                                            title="ลบรายชื่อนี้">
                                        ลบ
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="pl-8">
                            <button type="button" id="addAttendeeRowBtn"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-bma-300 bg-bma-50/70 hover:bg-bma-50 text-bma-800 text-xs font-bold transition">
                                + เพิ่มผู้เข้าประชุม
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- การ์ด 2: ข้อ 6 สรุปสาระสำคัญ (เพิ่มได้ไม่จำกัดจำนวนข้อ) -->
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-bma-700 text-white text-xs font-extrabold flex items-center justify-center shrink-0">6</span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">สรุปสาระสำคัญ</h2>
                </div>
                <span class="text-xs font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">จะใส่กี่ข้อก็ได้ / เพิ่มได้ตลอด</span>
            </div>

            <div class="p-4 sm:p-6 space-y-3.5">
                <div id="summaryRows" class="space-y-3.5">
                    <?php foreach ($form['summaries'] as $idx => $sumText): ?>
                        <div class="summary-row rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5 sm:p-4 focus-within:border-bma-400 focus-within:bg-white transition">
                            <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1.5">
                                <span class="summary-label">ข้อที่ <?= $idx + 1 ?></span>
                                <button type="button"
                                        class="remove-summary-btn <?= count($form['summaries']) <= 1 ? 'hidden' : '' ?> text-[11px] font-bold text-red-600 hover:text-red-700 px-2 py-0.5 rounded hover:bg-red-50 transition">
                                    ลบข้อนี้
                                </button>
                            </div>
                            <textarea name="summaries[]" rows="3"
                                      placeholder="พิมพ์สาระสำคัญจากการประชุม ข้อที่ <?= $idx + 1 ?>..."
                                      class="auto-grow w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm leading-relaxed focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none resize-y overflow-hidden"><?= e($sumText) ?></textarea>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="addSummaryBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-bma-300 bg-bma-50/60 hover:bg-bma-50 text-bma-800 text-xs font-bold transition">
                    + เพิ่มข้อสาระสำคัญ
                </button>
            </div>
        </div>

        <!-- การ์ด 3: ข้อ 7 เรื่องที่ สพบ. ต้องดำเนินการ + มอบหมาย + ระยะเวลาดำเนินการ (กว้างเต็มแถว เพิ่มได้ไม่จำกัด) -->
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-slate-800 text-white text-xs font-extrabold flex items-center justify-center shrink-0">7</span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">เรื่องที่ต้องดำเนินการ + มอบหมาย</h2>
                </div>
                <span class="text-xs font-semibold text-slate-600 bg-white border border-slate-200 px-2.5 py-0.5 rounded-full">ใส่เฉพาะข้อที่มีการดำเนินการ / เพิ่มได้ตลอด</span>
            </div>

            <div class="p-4 sm:p-6 space-y-3.5">
                <div id="actionRows" class="space-y-3.5">
                    <?php foreach ($form['actions'] as $idx => $actItem): ?>
                        <div class="action-row rounded-2xl border border-slate-200/90 bg-slate-50/50 p-3.5 sm:p-4 space-y-3 focus-within:border-bma-400 focus-within:bg-white transition">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="action-num w-5 h-5 rounded-md bg-slate-800 text-white text-[11px] font-bold flex items-center justify-center"><?= $idx + 1 ?></span>
                                    <span class="action-label text-xs font-bold text-slate-800">รายการดำเนินการ ข้อที่ <?= $idx + 1 ?></span>
                                </div>
                                <button type="button"
                                        class="remove-action-btn <?= count($form['actions']) <= 1 ? 'hidden' : '' ?> text-[11px] font-bold text-red-600 hover:text-red-700 px-2 py-0.5 rounded hover:bg-red-50 transition">
                                    ลบข้อนี้
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1.5">เรื่องที่ต้องดำเนินการ</label>
                                <textarea name="actions[]" rows="3"
                                          placeholder="ระบุรายละเอียดงานหรือสิ่งที่ต้องดำเนินการต่อ..."
                                          class="auto-grow w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none resize-y overflow-hidden"><?= e($actItem['action'] ?? '') ?></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">มอบหมาย / ผู้รับผิดชอบ</label>
                                    <input type="text" name="assignees[]"
                                           value="<?= e($actItem['assignee'] ?? '') ?>"
                                           placeholder="พิมพ์ชื่อกลุ่มงาน หรือชื่อผู้รับผิดชอบ"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">ระยะเวลาดำเนินการ</label>
                                    <input type="text" name="deadlines[]"
                                           value="<?= e($actItem['deadline'] ?? '') ?>"
                                           placeholder="เช่น ภายในวันที่ 30 ธ.ค. 2569 หรือ ภายใน 7 วัน"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="addActionBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                    + เพิ่มรายการดำเนินการ
                </button>
            </div>
        </div>

        <!-- แถบปุ่มบันทึกด้านล่าง -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft p-4 sm:p-5 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <p class="text-xs text-slate-500 text-center sm:text-left">
                เมื่อบันทึกแล้ว ระบบจะเปิดหน้า <strong>1-Page สรุปการประชุม (A4)</strong> เพื่อให้ตรวจสอบและสั่งพิมพ์ได้ทันที
            </p>
            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                <a href="<?= $isEdit ? 'view.php?id=' . $editId : 'index.php' ?>"
                   class="text-center px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                    ยกเลิก
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-bma-700 hover:bg-bma-800 text-white text-sm font-semibold shadow-sm transition">
                    <?= $isEdit ? '✓ บันทึกการแก้ไข' : '✓ บันทึกผลประชุมและเปิดหน้า 1-Page' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script src="assets/js/org-cascade.js"></script>
<script>
    initOrgCascade({
        structure: <?= json_encode(ORG_STRUCTURE, JSON_UNESCAPED_UNICODE) ?>,
        deptEl: document.getElementById('department'),
        divWrap: document.getElementById('divisionWrap'),
        divEl: document.getElementById('division'),
        groupWrap: document.getElementById('workGroupWrap'),
        groupEl: document.getElementById('work_group'),
        initialDept: <?= json_encode($form['department'], JSON_UNESCAPED_UNICODE) ?>,
        initialDiv: <?= json_encode($form['division'], JSON_UNESCAPED_UNICODE) ?>,
        initialGroup: <?= json_encode($form['work_group'], JSON_UNESCAPED_UNICODE) ?>,
        isFilter: false
    });

    (function () {
        // จัดการเพิ่ม/ลบช่องกรอกผู้เข้าประชุม (ข้อ 5)
        const attendeeRows = document.getElementById('attendeeRows');
        const addAttendeeRowBtn = document.getElementById('addAttendeeRowBtn');

        function refreshAttendeeRows() {
            const rows = attendeeRows.querySelectorAll('.attendee-row');
            rows.forEach(function (row, idx) {
                const num = row.querySelector('.attendee-num');
                const input = row.querySelector('input');
                const rmBtn = row.querySelector('.remove-attendee-btn');
                if (num) num.textContent = (idx + 1) + '.';
                if (input) input.required = (idx === 0);
                if (rmBtn) rmBtn.classList.toggle('hidden', rows.length <= 1);
            });
        }

        if (attendeeRows && addAttendeeRowBtn) {
            attendeeRows.addEventListener('click', function (e) {
                if (e.target.classList.contains('remove-attendee-btn')) {
                    const row = e.target.closest('.attendee-row');
                    if (row && attendeeRows.querySelectorAll('.attendee-row').length > 1) {
                        row.remove();
                        refreshAttendeeRows();
                    }
                }
            });

            addAttendeeRowBtn.addEventListener('click', function () {
                const div = document.createElement('div');
                div.className = 'attendee-row flex items-center gap-2';
                div.innerHTML =
                    '<span class="attendee-num w-6 text-xs font-bold text-slate-400 text-right shrink-0"></span>' +
                    '<input type="text" name="attendees[]" list="attendeeSuggestions" placeholder="กรอกชื่อ-สกุล ผู้เข้าประชุม" class="flex-1 min-w-0 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">' +
                    '<button type="button" class="remove-attendee-btn px-3 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold shrink-0 transition" title="ลบรายชื่อนี้">ลบ</button>';
                attendeeRows.appendChild(div);
                refreshAttendeeRows();
                const input = div.querySelector('input');
                if (input) input.focus();
            });

            refreshAttendeeRows();
        }

        // ปุ่มเพิ่ม/ลบข้อสาระสำคัญ (เพิ่มได้ไม่อั้น)
        const summaryRows = document.getElementById('summaryRows');
        const addSummaryBtn = document.getElementById('addSummaryBtn');

        function refreshSummaryRows() {
            const rows = summaryRows.querySelectorAll('.summary-row');
            rows.forEach(function (row, idx) {
                const label = row.querySelector('.summary-label');
                const ta = row.querySelector('textarea');
                const rmBtn = row.querySelector('.remove-summary-btn');
                if (label) label.textContent = 'ข้อที่ ' + (idx + 1);
                if (ta) ta.placeholder = 'พิมพ์สาระสำคัญจากการประชุม ข้อที่ ' + (idx + 1) + '...';
                if (rmBtn) rmBtn.classList.toggle('hidden', rows.length <= 1);
            });
        }

        if (summaryRows && addSummaryBtn) {
            summaryRows.addEventListener('click', function (e) {
                if (e.target.classList.contains('remove-summary-btn')) {
                    const row = e.target.closest('.summary-row');
                    if (row && summaryRows.querySelectorAll('.summary-row').length > 1) {
                        row.remove();
                        refreshSummaryRows();
                    }
                }
            });

            addSummaryBtn.addEventListener('click', function () {
                const div = document.createElement('div');
                div.className = 'summary-row rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5 sm:p-4 focus-within:border-bma-400 focus-within:bg-white transition';
                div.innerHTML =
                    '<div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1.5">' +
                        '<span class="summary-label"></span>' +
                        '<button type="button" class="remove-summary-btn text-[11px] font-bold text-red-600 hover:text-red-700 px-2 py-0.5 rounded hover:bg-red-50 transition">ลบข้อนี้</button>' +
                    '</div>' +
                    '<textarea name="summaries[]" rows="3" class="auto-grow w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm leading-relaxed focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none resize-y overflow-hidden"></textarea>';
                summaryRows.appendChild(div);
                refreshSummaryRows();
                const ta = div.querySelector('textarea');
                if (ta) {
                    bindAutoGrow(ta);
                    ta.focus();
                }
            });
            refreshSummaryRows();
        }

        // ปุ่มเพิ่ม/ลบรายการดำเนินการ (เพิ่มได้ไม่อั้น)
        const actionRows = document.getElementById('actionRows');
        const addActionBtn = document.getElementById('addActionBtn');

        function refreshActionRows() {
            const rows = actionRows.querySelectorAll('.action-row');
            rows.forEach(function (row, idx) {
                const num = row.querySelector('.action-num');
                const label = row.querySelector('.action-label');
                const rmBtn = row.querySelector('.remove-action-btn');
                if (num) num.textContent = String(idx + 1);
                if (label) label.textContent = 'รายการดำเนินการ ข้อที่ ' + (idx + 1);
                if (rmBtn) rmBtn.classList.toggle('hidden', rows.length <= 1);
            });
        }

        if (actionRows && addActionBtn) {
            actionRows.addEventListener('click', function (e) {
                if (e.target.classList.contains('remove-action-btn')) {
                    const row = e.target.closest('.action-row');
                    if (row && actionRows.querySelectorAll('.action-row').length > 1) {
                        row.remove();
                        refreshActionRows();
                    }
                }
            });

            addActionBtn.addEventListener('click', function () {
                const div = document.createElement('div');
                div.className = 'action-row rounded-2xl border border-slate-200/90 bg-slate-50/50 p-3.5 sm:p-4 space-y-3 focus-within:border-bma-400 focus-within:bg-white transition';
                div.innerHTML =
                    '<div class="flex items-center justify-between gap-2">' +
                        '<div class="flex items-center gap-2">' +
                            '<span class="action-num w-5 h-5 rounded-md bg-slate-800 text-white text-[11px] font-bold flex items-center justify-center"></span>' +
                            '<span class="action-label text-xs font-bold text-slate-800"></span>' +
                        '</div>' +
                        '<button type="button" class="remove-action-btn text-[11px] font-bold text-red-600 hover:text-red-700 px-2 py-0.5 rounded hover:bg-red-50 transition">ลบข้อนี้</button>' +
                    '</div>' +
                    '<div>' +
                        '<label class="block text-xs font-semibold text-slate-600 mb-1.5">เรื่องที่ต้องดำเนินการ</label>' +
                        '<textarea name="actions[]" rows="3" placeholder="ระบุรายละเอียดงานหรือสิ่งที่ต้องดำเนินการต่อ..." class="auto-grow w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none resize-y overflow-hidden"></textarea>' +
                    '</div>' +
                    '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                        '<div>' +
                            '<label class="block text-xs font-semibold text-slate-600 mb-1.5">มอบหมาย / ผู้รับผิดชอบ</label>' +
                            '<input type="text" name="assignees[]" placeholder="พิมพ์ชื่อกลุ่มงาน หรือชื่อผู้รับผิดชอบ" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">' +
                        '</div>' +
                        '<div>' +
                            '<label class="block text-xs font-semibold text-slate-600 mb-1.5">ระยะเวลาดำเนินการ</label>' +
                            '<input type="text" name="deadlines[]" placeholder="เช่น ภายในวันที่ 30 ธ.ค. 2569 หรือ ภายใน 7 วัน" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">' +
                        '</div>' +
                    '</div>';
                actionRows.appendChild(div);
                refreshActionRows();
                const ta = div.querySelector('textarea');
                if (ta) {
                    bindAutoGrow(ta);
                    ta.focus();
                }
            });
            refreshActionRows();
        }

        // ขยายความสูงช่องพิมพ์อัตโนมัติ (Auto-grow) ให้เห็นข้อความทั้งหมดโดยไม่ต้องเลื่อน
        function resizeTextarea(el) {
            el.style.height = 'auto';
            el.style.height = el.scrollHeight + 'px';
        }
        function bindAutoGrow(el) {
            resizeTextarea(el);
            el.addEventListener('input', function () {
                resizeTextarea(el);
            });
        }
        document.querySelectorAll('textarea.auto-grow').forEach(bindAutoGrow);
        window.addEventListener('resize', function () {
            document.querySelectorAll('textarea.auto-grow').forEach(resizeTextarea);
        });
    })();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

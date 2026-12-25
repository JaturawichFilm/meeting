<?php
/**
 * ฟังก์ชันช่วยเหลือทั่วไป: escape HTML, รูปแบบวันเวลาภาษาไทย (พ.ศ.), สีของกลุ่มงาน, รหัสเอกสาร
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * แปลงวันที่ YYYY-MM-DD เป็นรูปแบบภาษาไทย พ.ศ. เช่น "24 ธ.ค. 2569" หรือ "24 ธันวาคม 2569"
 */
function formatThaiDate(?string $dateStr, bool $fullMonth = false): string
{
    if (empty($dateStr)) {
        return '-';
    }

    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }

    $shortMonths = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];

    $fullMonths = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    $day = (int) date('j', $ts);
    $month = (int) date('n', $ts);
    $buddhistYear = (int) date('Y', $ts) + 543;
    $monthName = $fullMonth ? $fullMonths[$month] : $shortMonths[$month];

    return "{$day} {$monthName} {$buddhistYear}";
}

/**
 * แปลงเวลา HH:MM:SS เป็น "09:30 น." หรือ "09:30 - 11:30 น."
 */
function formatThaiTimeRange(?string $startTime, ?string $endTime = null): string
{
    if (empty($startTime)) {
        return '-';
    }
    $start = substr($startTime, 0, 5);
    if (!empty($endTime)) {
        $end = substr($endTime, 0, 5);
        return "{$start} - {$end} น.";
    }
    return "{$start} น.";
}

/**
 * แปลง DATETIME เป็นรูปแบบไทยพร้อมเวลา
 */
function formatThaiDateTime(?string $dateTimeStr): string
{
    if (empty($dateTimeStr)) {
        return '-';
    }
    $ts = strtotime($dateTimeStr);
    if ($ts === false) {
        return e($dateTimeStr);
    }
    return formatThaiDate(date('Y-m-d', $ts)) . ' เวลา ' . date('H:i', $ts) . ' น.';
}

/**
 * ตรวจสอบความถูกต้องของการเลือก สำนักงาน -> ส่วน/ฝ่าย/ศูนย์ -> กลุ่มงาน
 *
 * @return array{valid: bool, error: string, department: string, division: ?string, work_group: ?string}
 */
function validateOrgSelection(string $department, string $division, string $workGroup): array
{
    $department = trim($department);
    $division   = trim($division);
    $workGroup  = trim($workGroup);

    if ($department === '' || !isset(ORG_STRUCTURE[$department])) {
        return [
            'valid' => false, 'error' => 'กรุณาเลือกสำนักงาน',
            'department' => '', 'division' => null, 'work_group' => null,
        ];
    }

    $cfg = ORG_STRUCTURE[$department];

    if (!empty($cfg['has_divisions'])) {
        $divisions = $cfg['divisions'] ?? [];
        if ($division === '' || !array_key_exists($division, $divisions)) {
            return [
                'valid' => false, 'error' => 'กรุณาเลือกส่วน / ฝ่าย / ศูนย์',
                'department' => $department, 'division' => null, 'work_group' => null,
            ];
        }

        $allowedGroups = $divisions[$division];
        if (!empty($allowedGroups)) {
            if ($workGroup === '' || !in_array($workGroup, $allowedGroups, true)) {
                return [
                    'valid' => false, 'error' => 'กรุณาเลือกกลุ่มงาน',
                    'department' => $department, 'division' => $division, 'work_group' => null,
                ];
            }
            return [
                'valid' => true, 'error' => '',
                'department' => $department, 'division' => $division, 'work_group' => $workGroup,
            ];
        }

        // ส่วน/ฝ่ายที่ไม่มีกลุ่มงานย่อย (เช่น ฝ่ายบริหารงานทั่วไป, TUC)
        return [
            'valid' => true, 'error' => '',
            'department' => $department, 'division' => $division, 'work_group' => null,
        ];
    }

    // สำนักงานที่ไม่มีแยกส่วน แต่แยกเป็นกลุ่มงานโดยตรง (เช่น สำนักงานเลขานุการ)
    $allowedGroups = $cfg['work_groups'] ?? [];
    if ($workGroup === '' || !in_array($workGroup, $allowedGroups, true)) {
        return [
            'valid' => false, 'error' => 'กรุณาเลือกกลุ่มงาน',
            'department' => $department, 'division' => null, 'work_group' => null,
        ];
    }

    return [
        'valid' => true, 'error' => '',
        'department' => $department, 'division' => null, 'work_group' => $workGroup,
    ];
}

/**
 * ชื่อย่อสำนักงาน (สพบ. / สลข.)
 */
function departmentShortName(?string $department): string
{
    $dept = (string) $department;
    if (isset(ORG_STRUCTURE[$dept]['short'])) {
        return (string) ORG_STRUCTURE[$dept]['short'];
    }
    return $dept !== '' ? $dept : 'สพบ.';
}

/**
 * แสดงชื่อสังกัดแบบอ่านง่าย (ส่วน / กลุ่มงาน)
 */
function formatSubUnit(?string $division, ?string $workGroup): string
{
    $parts = [];
    if (trim((string) $division) !== '') {
        $parts[] = trim((string) $division);
    }
    if (trim((string) $workGroup) !== '') {
        $parts[] = trim((string) $workGroup);
    }
    return !empty($parts) ? implode(' • ', $parts) : '-';
}

/**
 * คลาสสี Badge สำหรับแต่ละสำนักงาน
 */
function departmentBadgeClass(?string $department): string
{
    switch ($department) {
        case 'สำนักงานพัฒนาระบบบริการทางการแพทย์':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        case 'สำนักงานเลขานุการ':
            return 'bg-sky-50 text-sky-800 border-sky-200';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200';
    }
}

/**
 * คลาสสี Badge สำหรับส่วน / กลุ่มงาน
 */
function workGroupBadgeClass(?string $label): string
{
    $text = (string) $label;
    if (strpos($text, 'ยุทธศาสตร์') !== false) {
        return 'bg-emerald-50 text-emerald-800 border-emerald-200';
    }
    if (strpos($text, 'พัฒนาระบบ') !== false || strpos($text, 'พัฒนาบุคลากร') !== false || strpos($text, 'พัฒนา') !== false) {
        return 'bg-sky-50 text-sky-800 border-sky-200';
    }
    if (strpos($text, 'สารสนเทศ') !== false || strpos($text, 'วิจัย') !== false || strpos($text, 'แพทยศาสตร') !== false) {
        return 'bg-amber-50 text-amber-800 border-amber-200';
    }
    if (strpos($text, 'TUC') !== false || strpos($text, 'นิติการ') !== false) {
        return 'bg-purple-50 text-purple-800 border-purple-200';
    }
    if (strpos($text, 'การคลัง') !== false || strpos($text, 'การเจ้าหน้าที่') !== false || strpos($text, 'ช่วยนักบริหาร') !== false) {
        return 'bg-indigo-50 text-indigo-800 border-indigo-200';
    }
    return 'bg-slate-100 text-slate-700 border-slate-200';
}

/**
 * ชื่อบทบาทภาษาไทย
 */
function roleLabel(string $role): string
{
    switch ($role) {
        case 'director':
            return 'ผอ.ส่วนฯ';
        case 'admin':
            return 'ผู้ดูแลระบบ';
        default:
            return 'เจ้าหน้าที่';
    }
}

/**
 * สร้างรหัสเอกสารอัตโนมัติตามสำนักงาน เช่น สพบ.-2569-0001 หรือ สลข.-2569-0001
 */
function generateDocCode(PDO $pdo, string $meetingDate, string $department = ''): string
{
    $ts = strtotime($meetingDate) ?: time();
    $thaiYear = (int) date('Y', $ts) + 543;
    $short = departmentShortName($department);
    $prefix = "{$short}-{$thaiYear}-";

    $stmt = $pdo->prepare('SELECT doc_code FROM meetings WHERE doc_code LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    $nextNumber = 1;
    if ($lastCode && preg_match('/(\d+)$/', (string) $lastCode, $m)) {
        $nextNumber = ((int) $m[1]) + 1;
    }

    // วนเช็กเพื่อป้องกันกรณีชนกัน
    while (true) {
        $candidate = sprintf('%s%04d', $prefix, $nextNumber);
        $check = $pdo->prepare('SELECT 1 FROM meetings WHERE doc_code = ? LIMIT 1');
        $check->execute([$candidate]);
        if (!$check->fetchColumn()) {
            return $candidate;
        }
        $nextNumber++;
    }
}

/**
 * ดึงรายการสรุปสาระสำคัญทั้งหมด (รองรับไม่จำกัดจำนวนข้อ และรองรับข้อมูลเก่า summary_1..4)
 *
 * @return string[]
 */
function extractSummaries(array $meeting): array
{
    if (!empty($meeting['summaries_json'])) {
        $decoded = json_decode((string) $meeting['summaries_json'], true);
        if (is_array($decoded)) {
            $items = [];
            foreach ($decoded as $val) {
                $text = trim((string) $val);
                if ($text !== '') {
                    $items[] = $text;
                }
            }
            return $items;
        }
    }

    $items = [];
    for ($i = 1; $i <= 4; $i++) {
        $text = trim((string) ($meeting["summary_{$i}"] ?? ''));
        if ($text !== '') {
            $items[] = $text;
        }
    }
    return $items;
}

/**
 * ดึงรายการเรื่องที่ สพบ. ต้องดำเนินการ + มอบหมาย + ระยะเวลาดำเนินการทั้งหมด
 *
 * @return array<int, array{action: string, assignee: string, deadline: string}>
 */
function extractActions(array $meeting): array
{
    if (!empty($meeting['actions_json'])) {
        $decoded = json_decode((string) $meeting['actions_json'], true);
        if (is_array($decoded)) {
            $items = [];
            foreach ($decoded as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $act = trim((string) ($row['action'] ?? ''));
                $asg = trim((string) ($row['assignee'] ?? ''));
                $dl  = trim((string) ($row['deadline'] ?? ''));
                if ($act !== '' || $asg !== '' || $dl !== '') {
                    $items[] = ['action' => $act, 'assignee' => $asg, 'deadline' => $dl];
                }
            }
            return $items;
        }
    }

    $items = [];
    for ($i = 1; $i <= 4; $i++) {
        $act = trim((string) ($meeting["action_{$i}"] ?? ''));
        $asg = trim((string) ($meeting["assignee_{$i}"] ?? ''));
        if ($act !== '' || $asg !== '') {
            $items[] = ['action' => $act, 'assignee' => $asg, 'deadline' => ''];
        }
    }
    return $items;
}

/**
 * นับจำนวนข้อที่มีข้อมูลในสรุปสาระสำคัญ
 */
function countSummaries(array $meeting): int
{
    return count(extractSummaries($meeting));
}

/**
 * นับจำนวนข้อที่มีข้อมูลในเรื่องที่ สพบ. ต้องดำเนินการ
 */
function countActions(array $meeting): int
{
    return count(extractActions($meeting));
}

/**
 * ดึงรายชื่อผู้ใช้ทั้งหมดในระบบ (ใช้สำหรับแนะนำรายชื่อผู้เข้าประชุม)
 */
function getAllRegisteredUsers(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, full_name, email, department, division, work_group, role FROM users ORDER BY department ASC, division ASC, work_group ASC, full_name ASC');
    return $stmt->fetchAll();
}

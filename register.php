<?php
/**
 * หน้าลงทะเบียนผู้ใช้งานใหม่ (บังคับใช้อีเมล @bangkok.go.th เท่านั้น)
 * ลำดับการกรอก:
 *  - อีเมลราชการ (@bangkok.go.th)
 *  1. ชื่อ-สกุล
 *  2. สำนักงาน
 *  3. ส่วน / ฝ่าย / ศูนย์ (แสดงตามสำนักงานที่เลือก)
 *  4. กลุ่มงาน (แสดงตามสำนักงาน / ส่วนที่เลือก)
 *  - รหัสผ่าน + ยืนยันรหัสผ่าน
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$form = [
    'email'      => '',
    'full_name'  => '',
    'department' => '',
    'division'   => '',
    'work_group' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'หน้าเว็บหมดเวลา กรุณาลองกดยืนยันใหม่อีกครั้ง';
    } else {
        $form['email']      = trim(strtolower((string) ($_POST['email'] ?? '')));
        $form['full_name']  = trim((string) ($_POST['full_name'] ?? ''));
        $form['department'] = trim((string) ($_POST['department'] ?? ''));
        $form['division']   = trim((string) ($_POST['division'] ?? ''));
        $form['work_group'] = trim((string) ($_POST['work_group'] ?? ''));
        $password           = (string) ($_POST['password'] ?? '');
        $passwordConfirm    = (string) ($_POST['password_confirm'] ?? '');

        if ($form['email'] === '' || !isAllowedBangkokEmail($form['email'])) {
            $errors[] = 'กรุณากรอกอีเมลที่ลงท้ายด้วย @' . ALLOWED_EMAIL_DOMAIN . ' เท่านั้น';
        }

        if ($form['full_name'] === '' || mb_strlen($form['full_name'], 'UTF-8') < 3) {
            $errors[] = 'กรุณากรอกชื่อ-สกุลให้ครบถ้วน';
        }

        $org = validateOrgSelection($form['department'], $form['division'], $form['work_group']);
        if (!$org['valid']) {
            $errors[] = $org['error'];
        }

        if (strlen($password) < 6) {
            $errors[] = 'รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
        } elseif ($password !== $passwordConfirm) {
            $errors[] = 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน';
        }

        if (empty($errors)) {
            $pdo = getDB();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$form['email']]);
            if ($check->fetch()) {
                $errors[] = 'อีเมลนี้ถูกลงทะเบียนในระบบแล้ว กรุณาเข้าสู่ระบบ';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (email, password_hash, full_name, department, division, work_group, role)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $form['email'],
                    $hash,
                    $form['full_name'],
                    $org['department'],
                    $org['division'],
                    $org['work_group'],
                    'staff',
                ]);

                $newUserId = (int) $pdo->lastInsertId();
                loginUser($newUserId);
                setFlash('success', 'ลงทะเบียนสำเร็จ ยินดีต้อนรับคุณ ' . $form['full_name'] . ' สามารถบันทึกผลการประชุมได้ทันที');
                header('Location: index.php');
                exit;
            }
        }
    }
}

$pageTitle = 'ลงทะเบียนผู้ใช้งาน';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-xl mx-auto px-3.5 sm:px-6 py-7 sm:py-10 animate-fade-up">
    <div class="bg-white rounded-3xl shadow-card border border-slate-200/80 overflow-hidden">
        <div class="bg-bma-700 text-white px-6 py-5">
            <div class="text-[11px] font-medium text-bma-100">สำนักการแพทย์ กรุงเทพมหานคร • บังคับอีเมล @<?= e(ALLOWED_EMAIL_DOMAIN) ?></div>
            <h1 class="text-xl font-bold leading-tight mt-0.5">ลงทะเบียนผู้ใช้งานระบบ</h1>
            <p class="text-bma-100 text-xs sm:text-sm mt-1">
                ลงทะเบียนเพื่อบันทึกผลการประชุมและสร้างใบสรุป 1-Page A4
            </p>
        </div>

        <form method="post" class="p-5 sm:p-7 space-y-4" novalidate>
            <?= csrfField() ?>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 text-sm space-y-1">
                    <div class="font-bold">กรุณาตรวจสอบข้อมูลอีกครั้ง:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- อีเมล @bangkok.go.th -->
            <div>
                <label for="email" class="block text-sm font-bold text-slate-700 mb-1.5">
                    อีเมลราชการ (@<?= e(ALLOWED_EMAIL_DOMAIN) ?>) <span class="text-red-500">*</span>
                </label>
                <input type="email" id="email" name="email" required
                       value="<?= e($form['email']) ?>"
                       placeholder="กรอกอีเมล @<?= e(ALLOWED_EMAIL_DOMAIN) ?>"
                       pattern="^[a-zA-Z0-9._%+\-]+@bangkok\.go\.th$"
                       title="กรุณากรอกอีเมลที่ลงท้ายด้วย @bangkok.go.th เท่านั้น"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none transition">
                <p class="text-xs text-slate-500 mt-1">ระบบอนุญาตเฉพาะบัญชีที่ลงท้ายด้วย <span class="font-mono font-semibold text-bma-700">@<?= e(ALLOWED_EMAIL_DOMAIN) ?></span></p>
            </div>

            <!-- 1. ชื่อ-สกุล -->
            <div>
                <label for="full_name" class="block text-sm font-bold text-slate-700 mb-1.5">
                    1. ชื่อ-สกุล <span class="text-red-500">*</span>
                </label>
                <input type="text" id="full_name" name="full_name" required
                       value="<?= e($form['full_name']) ?>"
                       placeholder="กรอกชื่อ-สกุล (พร้อมคำนำหน้า)"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none transition">
            </div>

            <!-- 2. สำนักงาน -->
            <div>
                <label for="department" class="block text-sm font-bold text-slate-700 mb-1.5">
                    2. สำนักงาน <span class="text-red-500">*</span>
                </label>
                <select id="department" name="department" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white font-medium text-slate-800 focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">-- เลือกสำนักงาน --</option>
                    <?php foreach (DEPARTMENTS as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= $form['department'] === $dept ? 'selected' : '' ?>>
                            <?= e($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 3. ส่วน / ฝ่าย / ศูนย์ (แสดงอัตโนมัติเมื่อสำนักงานมีส่วนย่อย) -->
            <div id="divisionWrap" class="hidden">
                <label for="division" class="block text-sm font-bold text-slate-700 mb-1.5">
                    3. ส่วน / ฝ่าย / ศูนย์ <span class="text-red-500">*</span>
                </label>
                <select id="division" name="division"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white font-medium text-slate-800 focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">-- เลือกส่วน / ฝ่าย / ศูนย์ --</option>
                </select>
            </div>

            <!-- 4. กลุ่มงาน (แสดงอัตโนมัติตามสำนักงาน / ส่วนที่เลือก) -->
            <div id="workGroupWrap" class="hidden">
                <label for="work_group" class="block text-sm font-bold text-slate-700 mb-1.5">
                    กลุ่มงาน <span class="text-red-500">*</span>
                </label>
                <select id="work_group" name="work_group"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white font-medium text-slate-800 focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <option value="">-- เลือกกลุ่มงาน --</option>
                </select>
            </div>

            <!-- รหัสผ่าน -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                <div>
                    <label for="password" class="block text-sm font-bold text-slate-700 mb-1.5">
                        รหัสผ่าน <span class="text-red-500">*</span>
                    </label>
                    <input type="password" id="password" name="password" required minlength="6"
                           placeholder="อย่างน้อย 6 ตัวอักษร"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                </div>
                <div>
                    <label for="password_confirm" class="block text-sm font-bold text-slate-700 mb-1.5">
                        ยืนยันรหัสผ่าน <span class="text-red-500">*</span>
                    </label>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="6"
                           placeholder="กรอกรหัสผ่านอีกครั้ง"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-bma-700 hover:bg-bma-800 text-white font-semibold text-sm shadow-sm transition">
                ยืนยันการลงทะเบียน
            </button>

            <div class="text-center text-sm text-slate-600 pt-3 border-t border-slate-100">
                มีบัญชีอยู่แล้ว?
                <a href="login.php" class="text-bma-700 font-bold hover:underline">เข้าสู่ระบบที่นี่</a>
            </div>
        </form>
    </div>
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
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

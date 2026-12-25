<?php
/**
 * หน้าโปรไฟล์ผู้ใช้งาน: จัดการชื่อ-สกุล สำนักงาน ส่วน/ฝ่าย/ศูนย์ กลุ่มงาน และเปลี่ยนรหัสผ่าน
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

requireLogin();
$user = currentUser();
$errors = [];

$form = [
    'full_name'  => $user['full_name'],
    'department' => $user['department'],
    'division'   => (string) ($user['division'] ?? ''),
    'work_group' => (string) ($user['work_group'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'หน้าเว็บหมดเวลา กรุณาลองใหม่อีกครั้ง';
    } else {
        $action = (string) ($_POST['action'] ?? 'profile');
        $pdo = getDB();

        if ($action === 'profile') {
            $form['full_name']  = trim((string) ($_POST['full_name'] ?? ''));
            $form['department'] = trim((string) ($_POST['department'] ?? ''));
            $form['division']   = trim((string) ($_POST['division'] ?? ''));
            $form['work_group'] = trim((string) ($_POST['work_group'] ?? ''));

            if ($form['full_name'] === '' || mb_strlen($form['full_name'], 'UTF-8') < 3) {
                $errors[] = 'กรุณากรอกชื่อ-สกุลให้ครบถ้วน';
            }

            $org = validateOrgSelection($form['department'], $form['division'], $form['work_group']);
            if (!$org['valid']) {
                $errors[] = $org['error'];
            }

            if (empty($errors)) {
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, department = ?, division = ?, work_group = ? WHERE id = ?');
                $stmt->execute([$form['full_name'], $org['department'], $org['division'], $org['work_group'], $user['id']]);
                setFlash('success', 'อัปเดตข้อมูลส่วนตัวเรียบร้อยแล้ว');
                header('Location: profile.php');
                exit;
            }
        } elseif ($action === 'password') {
            $currentPass = (string) ($_POST['current_password'] ?? '');
            $newPass     = (string) ($_POST['new_password'] ?? '');
            $confirmPass = (string) ($_POST['confirm_password'] ?? '');

            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$user['id']]);
            $hash = (string) $stmt->fetchColumn();

            if (!password_verify($currentPass, $hash)) {
                $errors[] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
            } elseif (strlen($newPass) < 6) {
                $errors[] = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร';
            } elseif ($newPass !== $confirmPass) {
                $errors[] = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
            }

            if (empty($errors)) {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$newHash, $user['id']]);
                setFlash('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
                header('Location: profile.php');
                exit;
            }
        }
    }
}

$pageTitle = 'ข้อมูลผู้ใช้งาน';
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto px-3.5 sm:px-6 py-6 sm:py-8 space-y-6 animate-fade-up">

    <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 text-sm space-y-1 shadow-soft">
            <?php foreach ($errors as $err): ?>
                <div>• <?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- การ์ดข้อมูลสรุปด้านซ้าย -->
        <aside class="lg:col-span-4 bg-white rounded-3xl shadow-soft border border-slate-200/80 overflow-hidden">
            <div class="bg-bma-700 p-6 text-white text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-white/20 border border-white/30 text-white font-bold text-xl flex items-center justify-center shadow-sm">
                    <?= e(mb_substr($user['full_name'], 0, 2, 'UTF-8')) ?>
                </div>
                <h1 class="text-lg font-bold mt-3"><?= e($user['full_name']) ?></h1>
                <p class="text-xs font-mono text-bma-100 mt-0.5 break-all"><?= e($user['email']) ?></p>
            </div>
            <div class="p-5 space-y-3 text-sm">
                <div class="py-2 border-b border-slate-100">
                    <div class="text-slate-500 text-xs">สำนักงาน</div>
                    <div class="font-bold text-slate-900 mt-0.5"><?= e($user['department']) ?></div>
                </div>
                <?php if (!empty($user['division'])): ?>
                    <div class="py-2 border-b border-slate-100">
                        <div class="text-slate-500 text-xs">ส่วน / ฝ่าย / ศูนย์</div>
                        <div class="font-semibold text-slate-800 mt-0.5"><?= e($user['division']) ?></div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($user['work_group'])): ?>
                    <div class="py-2 border-b border-slate-100">
                        <div class="text-slate-500 text-xs">กลุ่มงาน</div>
                        <div class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= workGroupBadgeClass($user['work_group']) ?>">
                                <?= e($user['work_group']) ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="flex items-center justify-between py-2">
                    <span class="text-slate-500 text-xs">บทบาท</span>
                    <span class="font-semibold text-bma-700"><?= e(roleLabel($user['role'])) ?></span>
                </div>
                <a href="logout.php" class="block w-full text-center mt-2 py-2.5 rounded-xl border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 text-xs font-bold transition">
                    ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- ฟอร์มแก้ไขข้อมูลและเปลี่ยนรหัสผ่านด้านขวา -->
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl shadow-soft border border-slate-200/80 p-5 sm:p-6">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mb-4">แก้ไขข้อมูลส่วนตัว</h2>
                <form method="post" class="space-y-4">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile">

                    <div>
                        <label for="full_name" class="block text-xs font-bold text-slate-600 mb-1.5">ชื่อ-สกุล</label>
                        <input type="text" id="full_name" name="full_name" required
                               value="<?= e($form['full_name']) ?>"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    </div>

                    <div>
                        <label for="department" class="block text-xs font-bold text-slate-600 mb-1.5">สำนักงาน</label>
                        <select id="department" name="department" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                            <option value="">-- เลือกสำนักงาน --</option>
                            <?php foreach (DEPARTMENTS as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= $form['department'] === $dept ? 'selected' : '' ?>>
                                    <?= e($dept) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="divisionWrap" class="hidden">
                        <label for="division" class="block text-xs font-bold text-slate-600 mb-1.5">ส่วน / ฝ่าย / ศูนย์</label>
                        <select id="division" name="division"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                            <option value="">-- เลือกส่วน / ฝ่าย / ศูนย์ --</option>
                        </select>
                    </div>

                    <div id="workGroupWrap" class="hidden">
                        <label for="work_group" class="block text-xs font-bold text-slate-600 mb-1.5">กลุ่มงาน</label>
                        <select id="work_group" name="work_group"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                            <option value="">-- เลือกกลุ่มงาน --</option>
                        </select>
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-bma-700 hover:bg-bma-800 text-white font-bold text-sm shadow-sm transition">
                            บันทึกการเปลี่ยนแปลง
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-soft border border-slate-200/80 p-5 sm:p-6">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mb-4">เปลี่ยนรหัสผ่าน</h2>
                <form method="post" class="space-y-4">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="password">

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-600 mb-1.5">รหัสผ่านปัจจุบัน</label>
                        <input type="password" id="current_password" name="current_password" required
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="new_password" class="block text-xs font-bold text-slate-600 mb-1.5">รหัสผ่านใหม่</label>
                            <input type="password" id="new_password" name="new_password" required minlength="6"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-xs font-bold text-slate-600 mb-1.5">ยืนยันรหัสผ่านใหม่</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-sm transition">
                            อัปเดตรหัสผ่าน
                        </button>
                    </div>
                </form>
            </div>
        </div>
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

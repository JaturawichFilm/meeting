<?php
/**
 * หน้าเข้าสู่ระบบ (ด้วยอีเมล @bangkok.go.th)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';
$nextParam = trim((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
if ($nextParam !== '' && preg_match('#^(https?:)?//#i', $nextParam)) {
    $nextParam = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'คำขอไม่ถูกต้อง กรุณารีเฟรชหน้าและลองใหม่อีกครั้ง';
    } else {
        $email = trim(strtolower((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!isAllowedBangkokEmail($email)) {
            $error = 'กรุณาใช้อีเมลที่ลงท้ายด้วย @' . ALLOWED_EMAIL_DOMAIN . ' เท่านั้น';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, (string) $user['password_hash'])) {
                loginUser((int) $user['id']);
                setFlash('success', 'เข้าสู่ระบบสำเร็จ ยินดีต้อนรับคุณ ' . $user['full_name']);
                $target = $nextParam !== '' ? $nextParam : 'index.php';
                header('Location: ' . $target);
                exit;
            } else {
                $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
            }
        }
    }
}

$pageTitle = 'เข้าสู่ระบบ';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto px-3.5 sm:px-6 py-8 sm:py-14 animate-fade-up">
    <div class="bg-white rounded-3xl shadow-card border border-slate-200/80 overflow-hidden">
        <div class="bg-bma-700 text-white px-6 py-5">
            <div class="text-[11px] font-medium text-bma-100">สำนักการแพทย์ กรุงเทพมหานคร</div>
            <h1 class="text-xl font-bold leading-tight mt-0.5">เข้าสู่ระบบ</h1>
            <p class="text-bma-100 text-xs sm:text-sm mt-1">สำหรับบันทึกและจัดการผลการประชุม</p>
        </div>

        <form method="post" class="p-5 sm:p-7 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($nextParam) ?>">

            <?php if ($error !== ''): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm font-semibold">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div>
                <label for="email" class="block text-sm font-bold text-slate-700 mb-1.5">
                    อีเมล (@<?= e(ALLOWED_EMAIL_DOMAIN) ?>)
                </label>
                <input type="email" id="email" name="email" required autofocus
                       value="<?= e($email) ?>"
                       placeholder="กรอกอีเมล @<?= e(ALLOWED_EMAIL_DOMAIN) ?>"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-bold text-slate-700 mb-1.5">
                    รหัสผ่าน
                </label>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                           placeholder="กรอกรหัสผ่าน"
                           class="w-full rounded-xl border border-slate-300 pl-3.5 pr-12 py-2.5 text-sm focus:border-bma-700 focus:ring-2 focus:ring-bma-100 outline-none">
                    <button type="button" id="togglePass"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-1 text-xs font-semibold text-slate-500 hover:text-slate-800">
                        แสดง
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-bma-700 hover:bg-bma-800 text-white font-semibold text-sm shadow-sm transition">
                เข้าสู่ระบบ
            </button>

            <div class="text-center text-sm text-slate-600 pt-3 border-t border-slate-100">
                ยังไม่มีบัญชีผู้ใช้งาน?
                <a href="register.php" class="text-bma-700 font-bold hover:underline">ลงทะเบียนด้วย @<?= e(ALLOWED_EMAIL_DOMAIN) ?></a>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const input = document.getElementById('password');
        const btn = document.getElementById('togglePass');
        if (input && btn) {
            btn.addEventListener('click', function () {
                const isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                btn.textContent = isPass ? 'ซ่อน' : 'แสดง';
            });
        }
    })();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

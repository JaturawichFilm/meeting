</main>

<!-- แถบนำทางด้านล่างสำหรับมือถือและแท็บเล็ตขนาดเล็ก (< md) มีปุ่มหน้าหลักครบทุกขนาดจอ -->
<?php $mobileNavCols = !empty($user) ? 'grid-cols-4' : 'grid-cols-2'; ?>
<nav class="no-print md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
    <div class="grid <?= $mobileNavCols ?> h-16">
        <a href="index.php" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold <?= ($activeNav ?? '') === 'home' ? 'text-bma-700' : 'text-slate-500' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>หน้าหลัก</span>
        </a>
        <?php if (!empty($user)): ?>
            <a href="meeting_form.php" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-bma-700">
                <span class="w-9 h-7 rounded-xl bg-bma-700 text-white flex items-center justify-center shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                </span>
                <span>บันทึก</span>
            </a>
            <a href="history.php" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold <?= ($activeNav ?? '') === 'history' ? 'text-bma-700' : 'text-slate-500' ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>ประวัติ</span>
            </a>
        <?php endif; ?>
        <a href="<?= !empty($user) ? 'profile.php' : 'login.php' ?>" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold <?= in_array(($activeNav ?? ''), ['profile', 'login', 'register'], true) ? 'text-bma-700' : 'text-slate-500' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span><?= !empty($user) ? 'โปรไฟล์' : 'เข้าสู่ระบบ' ?></span>
        </a>
    </div>
</nav>

<footer class="no-print hidden md:block bg-white/80 border-t border-slate-200/80 mt-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-bma-600"></span>
            <span class="font-semibold text-slate-700"><?= e(APP_NAME) ?></span>
            <span class="text-slate-300">|</span>
            <span><?= e(APP_SUBTITLE) ?></span>
        </div>
        <div>
            สำนักการแพทย์ กทม. • สำหรับอีเมลราชการ <span class="font-mono font-semibold text-bma-700">@<?= e(ALLOWED_EMAIL_DOMAIN) ?></span>
        </div>
    </div>
</footer>

<script>
    (function () {
        const btn = document.getElementById('mobileMenuBtn');
        const menu = document.getElementById('mobileMenu');
        const iconOpen = document.getElementById('menuIconOpen');
        const iconClose = document.getElementById('menuIconClose');
        if (btn && menu) {
            btn.addEventListener('click', function () {
                const isHidden = menu.classList.toggle('hidden');
                btn.setAttribute('aria-expanded', String(!isHidden));
                if (iconOpen && iconClose) {
                    iconOpen.classList.toggle('hidden', !isHidden);
                    iconClose.classList.toggle('hidden', isHidden);
                }
            });
        }
    })();
</script>
</body>
</html>

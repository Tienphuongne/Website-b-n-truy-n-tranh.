<section class="container section-space auth-section">
    <div class="auth-card">
        <div class="auth-intro"><img class="brand-mark" src="<?= e(PATH_ASSETS . 'images/logo-mark.svg') ?>" alt="" width="38" height="38"><span class="eyebrow">CHÀO MỪNG TRỞ LẠI</span><h1>Đăng nhập</h1><p>Tiếp tục hành trình khám phá những câu chuyện mới.</p></div>
        <form method="post" action="<?= e(url('login')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="login">Email hoặc tên đăng nhập</label><input class="form-control" id="login" name="login" required autocomplete="username" value="<?= e($_POST['login'] ?? '') ?>"></div>
            <div class="mb-2"><label class="form-label" for="password">Mật khẩu</label><div class="password-field"><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"><button type="button" class="password-toggle" data-toggle-password="password">Hiện</button></div></div>
            <div class="auth-options"><label class="form-check"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">Ghi nhớ đăng nhập</span></label><a href="<?= e(url('forgot-password')) ?>">Quên mật khẩu?</a></div>
            <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
        </form>
        <?php if (defined('APP_DEBUG') && APP_DEBUG): ?>
            <div class="auth-demo-quick" style="margin-top:14px;padding:12px;border:1px dashed #d7dbe3;border-radius:10px;background:#fafbfc;">
                <div style="font-size:12px;color:#666;margin-bottom:8px;">Demo nhanh (chỉ hiện ở local/debug):</div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <form method="post" action="<?= e(url('login')) ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="demo_as" value="admin">
                        <button class="btn btn-outline-primary btn-sm" type="submit">Vào Admin demo</button>
                    </form>
                    <form method="post" action="<?= e(url('login')) ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="demo_as" value="customer">
                        <button class="btn btn-outline-secondary btn-sm" type="submit">Vào Khách demo</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(url('register')) ?>">Đăng ký ngay</a></p>
    </div>
</section>

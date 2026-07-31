<div class="auth-overlay-page">
    <!-- Form Container -->
    <div class="auth-form-container">
        <!-- Brand Logo -->
        <div class="logo-header" style="margin-bottom: 30px; text-align: center; display: block;">
            <img src="<?= asset('img/ufose logo.png') ?>" alt="Logo" class="logo-icon-svg"
                style="padding-left: 50px; width: 300px; height: auto;" onerror="this.style.display='none';">
        </div>

        <!-- Title Section -->
        <div class="login-title-section" style="margin-bottom: 24px; text-align: center;">
            <h3 style="font-size: 15px; color: #3b4740; margin-bottom: 4px; font-weight: 500;">Almost there!</h3>
            <h2 style="font-size: 26px; font-weight: 800; color: #000000; margin: 0;">Set a <span
                    style="color: #008000;">new password</span></h2>
            <p style="font-size: 12px; color: #53665c; margin-top: 6px;">Your new password must be at least 8 characters.</p>
        </div>

        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Form -->
        <form action="<?= url('auth/reset-password') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
            <input type="hidden" name="email" value="<?= e($email ?? '') ?>">

            <div class="custom-form-group">
                <label for="new_password" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">New Password</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-lock" style="color: #0a0d0a;"></i>
                    <input type="password" id="new_password" name="password" placeholder="At least 8 characters" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                    <i class="bi bi-eye" style="left: auto; right: 16px; cursor: pointer; color: #0a0d0a;"
                        onclick="togglePasswordVisibility('new_password', this)"></i>
                </div>
            </div>

            <div class="custom-form-group" style="margin-bottom: 28px;">
                <label for="password_confirmation" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Confirm New Password</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-lock-fill" style="color: #0a0d0a;"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat new password" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <button type="submit" class="btn btn-custom-login">
                <span>Reset Password</span>
                <div class="circle-arrow"><i class="bi bi-arrow-right"></i></div>
            </button>

            <div class="signup-prompt" style="color: #3b4740; font-weight: 500; margin-top: 24px;">
                <a href="<?= url('auth/login') ?>" style="color: #008000; font-weight: 600;"><i class="bi bi-chevron-left"></i> Back to Sign In</a>
            </div>
        </form>
    </div>

    <!-- Forefront Layer Image Overlay -->
    <img src="<?= asset('img/loginbgre.png') ?>" alt="" class="forefront-img">
</div>

<script>
function togglePasswordVisibility(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>

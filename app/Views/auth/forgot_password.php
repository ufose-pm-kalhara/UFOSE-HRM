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
            <h3 style="font-size: 15px; color: #3b4740; margin-bottom: 4px; font-weight: 500;">Forgot your password?</h3>
            <h2 style="font-size: 26px; font-weight: 800; color: #000000; margin: 0;">Reset <span
                    style="color: #008000;">your password</span></h2>
            <p style="font-size: 12px; color: #53665c; margin-top: 6px;">Enter your email and we'll send you a reset link.</p>
        </div>

        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Form -->
        <form action="<?= url('auth/forgot-password') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="custom-form-group" style="margin-bottom: 28px;">
                <label for="email" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Email Address</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-envelope" style="color: #0a0d0a;"></i>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="youremail@domain.com" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <button type="submit" class="btn btn-custom-login">
                <span>Send Reset Link</span>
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

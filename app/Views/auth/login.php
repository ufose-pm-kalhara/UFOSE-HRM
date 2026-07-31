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
            <h3 style="font-size: 15px; color: #3b4740; margin-bottom: 4px; font-weight: 500;">Welcome back!</h3>
            <h2 style="font-size: 26px; font-weight: 800; color: #000000; margin: 0;">Sign in to <span
                    style="color: #008000;">your account</span></h2>
        </div>

        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Form -->
        <form action="<?= url('auth/login') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="custom-form-group">
                <label for="email" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Email</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-envelope" style="color: #0a0d0a;"></i>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>"
                        placeholder="youremail@domain.com" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <div class="custom-form-group">
                <label for="password" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Password</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-lock" style="color: #0a0d0a;"></i>
                    <input type="password" id="password" name="password" placeholder="••••••••" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                    <i class="bi bi-eye" style="left: auto; right: 16px; cursor: pointer; color: #0a0d0a;"
                        onclick="togglePasswordVisibility('password', this)"></i>
                </div>
            </div>

            <div class="form-options-row" style="margin-bottom: 24px;">
                <label class="custom-checkbox">
                    <input type="checkbox" name="remember" checked>
                    <span style="color: #3b4740; font-weight: 600;">Remember me</span>
                </label>
                <a href="<?= url('auth/forgot-password') ?>" style="color: #008000; font-weight: 600;">Forgot password?</a>
            </div>

            <button type="submit" class="btn btn-custom-login">
                <span>Login</span>
                <div class="circle-arrow"><i class="bi bi-arrow-right"></i></div>
            </button>

            <div class="signup-prompt" style="color: #3b4740; font-weight: 500;">
                Don't have an account? <a href="<?= url('auth/register') ?>" style="color: #008000; font-weight: 700;">Sign up</a>
            </div>

            <div class="or-divider" style="color: #3b4740;">or</div>

            <button type="button" class="btn btn-google-login"
                style="border: 1px solid rgba(0,128,0,0.2); background: rgba(255,255,255,0.8);">
                <svg width="18" height="18" viewBox="0 0 18 18">
                    <path fill="#4285F4" d="M17.64 9.2c0-.63-.06-1.25-.16-1.84H9v3.47h4.84a4.14 4.14 0 0 1-1.8 2.71v2.26h2.91c1.7-1.56 2.69-3.86 2.69-6.6z"/>
                    <path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.2l-2.91-2.26a5.6 5.6 0 0 1-8.52-2.93H.48v2.33A9 9 0 0 0 9 18z"/>
                    <path fill="#FBBC05" d="M3.53 10.61a5.4 5.4 0 0 1 0-3.22V5.06H.48a9 9 0 0 0 0 7.88l3.05-2.33z"/>
                    <path fill="#EA4335" d="M9 3.58c1.32 0 2.5.45 3.44 1.35L15 2.4A9 9 0 0 0 .48 5.06l3.05 2.33A5.4 5.4 0 0 1 9 3.58z"/>
                </svg>
                <span style="color: #000; font-weight: 600;">Continue with Google</span>
            </button>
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
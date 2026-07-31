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
            <h3 style="font-size: 15px; color: #3b4740; margin-bottom: 4px; font-weight: 500;">Join our team!</h3>
            <h2 style="font-size: 26px; font-weight: 800; color: #000000; margin: 0;">Create <span
                    style="color: #008000;">your account</span></h2>
            <p style="font-size: 12px; color: #53665c; margin-top: 6px;">Access requires HR/Admin approval after
                registration.</p>
        </div>

        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Form -->
        <form action="<?= url('auth/register') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="custom-form-group">
                <label for="name" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Full Name</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-person" style="color: #0a0d0a;"></i>
                    <input type="text" id="name" name="name" value="<?= old('name') ?>" placeholder="John Doe" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <div class="custom-form-group">
                <label for="email" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Email Address</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-envelope" style="color: #0a0d0a;"></i>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>"
                        placeholder="john@company.com" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <div class="custom-form-group">
                <label for="phone" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Phone Number</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-telephone" style="color: #0a0d0a;"></i>
                    <input type="text" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="+1234567890"
                        required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <div class="custom-form-group">
                <label for="position" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Position / Job
                    Title</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-briefcase" style="color: #0a0d0a;"></i>
                    <input type="text" id="position" name="position" value="<?= old('position') ?>"
                        placeholder="Software Engineer" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <div class="custom-form-group">
                <label for="avatar" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Profile Picture</label>
                <input type="file" id="avatar" name="avatar" accept="image/*" required
                    style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-size: 13px;">
                <div style="font-size: 11px; color: #53665c; margin-top: 4px;">JPG, PNG, WEBP — Max 5MB</div>
            </div>

            <div class="custom-form-group">
                <label for="reg_password" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Password</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-lock" style="color: #0a0d0a;"></i>
                    <input type="password" id="reg_password" name="password" placeholder="At least 8 characters"
                        required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                    <i class="bi bi-eye" style="left: auto; right: 16px; cursor: pointer; color: #0a0d0a;"
                        onclick="togglePasswordVisibility('reg_password', this)"></i>
                </div>
            </div>

            <div class="custom-form-group" style="margin-bottom: 28px;">
                <label for="password_confirmation" style="font-size: 13px; font-weight: 600; color: #0a0d0a;">Confirm
                    Password</label>
                <div class="custom-input-wrapper">
                    <i class="bi bi-lock-fill" style="color: #0a0d0a;"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        placeholder="Repeat password" required
                        style="border-radius: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,128,0,0.2); color: #000; font-weight: 500;">
                </div>
            </div>

            <button type="submit" class="btn btn-custom-login">
                <span>Create Account</span>
                <div class="circle-arrow"><i class="bi bi-arrow-right"></i></div>
            </button>

            <div class="signup-prompt" style="color: #3b4740; font-weight: 500;">
                Already have an account? <a href="<?= url('auth/login') ?>"
                    style="color: #008000; font-weight: 700;">Sign in</a>
            </div>

            <div class="or-divider" style="color: #3b4740;">or</div>

            <button type="button" class="btn btn-google-login"
                style="border: 1px solid rgba(0,128,0,0.2); background: rgba(255,255,255,0.8);">
                <svg width="18" height="18" viewBox="0 0 18 18">
                    <path fill="#4285F4"
                        d="M17.64 9.2c0-.63-.06-1.25-.16-1.84H9v3.47h4.84a4.14 4.14 0 0 1-1.8 2.71v2.26h2.91c1.7-1.56 2.69-3.86 2.69-6.6z" />
                    <path fill="#34A853"
                        d="M9 18c2.43 0 4.47-.8 5.96-2.2l-2.91-2.26a5.6 5.6 0 0 1-8.52-2.93H.48v2.33A9 9 0 0 0 9 18z" />
                    <path fill="#FBBC05" d="M3.53 10.61a5.4 5.4 0 0 1 0-3.22V5.06H.48a9 9 0 0 0 0 7.88l3.05-2.33z" />
                    <path fill="#EA4335"
                        d="M9 3.58c1.32 0 2.5.45 3.44 1.35L15 2.4A9 9 0 0 0 .48 5.06l3.05 2.33A5.4 5.4 0 0 1 9 3.58z" />
                </svg>
                <span style="color: #000; font-weight: 600;">Sign up with Google</span>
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
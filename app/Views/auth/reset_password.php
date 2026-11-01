<div class="login-page">
<main class="login-layout">

  <!-- ===== LEFT: WHITE FORM PANEL ===== -->
  <section class="login-left">
    <!-- Bottom green wave decoration -->
    <svg class="login-wave" viewBox="0 0 600 240" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 70 C70 60 120 130 210 175 C260 200 330 225 400 240 L0 240Z" fill="#e8f6e8"/>
      <path d="M0 150 C60 150 110 205 170 240 L0 240Z" fill="#cfeccf"/>
    </svg>

    <!-- Green curve connector between panels -->
    <svg class="login-curve" viewBox="0 0 120 100" preserveAspectRatio="none" aria-hidden="true">
      <defs>
        <linearGradient id="curveGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#3dfc67"/>
          <stop offset="28%" stop-color="#28d447"/>
          <stop offset="65%" stop-color="#128723"/>
          <stop offset="100%" stop-color="#042a08"/>
        </linearGradient>
      </defs>
      <path d="M0 0 H88 C74 18 94 38 106 56 C112 74 52 92 6 100 H0Z" fill="url(#curveGrad)"/>
      <path d="M0 0 H75 C61 19 84 39 97 57 C103 73 44 92 0 100 H0Z" fill="#fff"/>
    </svg>

    <div class="login-form-wrap">
      <div class="login-form-inner">
        <!-- Logo -->
        <img class="login-logo" src="<?= asset('img/ufose logo.png') ?>" alt="Ufose Software">

        <!-- Heading -->
        <h1 class="login-heading">Set New <span>Password</span></h1>
        <p class="login-sub">Create a strong new password for your account</p>
        <div class="login-bar"></div>

        <!-- Flash Messages -->
        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Reset Password Form -->
        <form method="POST" action="<?= url('auth/reset-password') ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
          <input type="hidden" name="email" value="<?= e($email ?? '') ?>">

          <!-- New Password -->
          <label class="login-lbl" for="new_password">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
            New Password
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>
            <input type="password" id="new_password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required>
            <button type="button" class="login-toggle" onclick="togglePasswordVisibility('new_password', this)" aria-label="Show password">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="eye-slash" d="M3 3l18 18"/>
              </svg>
            </button>
          </div>

          <!-- Confirm Password -->
          <label class="login-lbl" for="password_confirmation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="m9 15 2 2 4-4"/></svg>
            Confirm New Password
          </label>
          <div class="login-field" style="margin-bottom: 30px;">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>
            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat new password" autocomplete="new-password" required>
            <button type="button" class="login-toggle" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="Show password">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="eye-slash" d="M3 3l18 18"/>
              </svg>
            </button>
          </div>

          <button class="login-btn-submit" type="submit">
            Reset Password
            <span class="login-arrow"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
          </button>
        </form>

        <p class="login-signup">Remember your password? <a href="<?= url('auth/login') ?>">Back to Sign in</a></p>
      </div>
    </div>
  </section>

  <!-- ===== RIGHT: HERO ===== -->
  <section class="login-right" aria-label="Ufose Software">
    <div class="login-hero">
      <div class="login-tag"><i></i>INNOVATION &bull; PERFORMANCE &bull; GROWTH<i></i></div>
      <h2>Building a Smarter<br>Digital Future <span>Together</span></h2>
      <p>Powerful solutions for a better, more connected tomorrow.</p>
    </div>

    <div class="login-features">
      <div class="login-feat">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/></svg>
        Fast &amp; Secure
      </div>
      <div class="login-feat">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.2 7.5 9.5 4.4-1.3 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m8.8 12 2.4 2.4 4-4.4"/></svg>
        Reliable Access
      </div>
      <div class="login-feat">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M19 20c0 1.4-1.8 2-5 2"/></svg>
        24/7 Support
      </div>
    </div>
  </section>

</main>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    var slash = btn.querySelector('.eye-slash');
    if (input.type === 'password') {
        input.type = 'text';
        if (slash) slash.style.display = 'none';
        btn.setAttribute('aria-label', 'Hide password');
    } else {
        input.type = 'password';
        if (slash) slash.style.display = '';
        btn.setAttribute('aria-label', 'Show password');
    }
}
</script>

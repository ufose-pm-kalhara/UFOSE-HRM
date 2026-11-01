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
        <h1 class="login-heading">Join <span>our team!</span></h1>
        <p class="login-sub">Create your account to get started with UFOSE HRM</p>
        <div class="login-bar"></div>

        <!-- Flash Messages -->
        <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

        <!-- Registration Form -->
        <form method="POST" action="<?= url('auth/register') ?>" enctype="multipart/form-data" novalidate>
          <?= csrf_field() ?>

          <!-- Full Name -->
          <label class="login-lbl" for="name">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Full Name
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <input type="text" id="name" name="name" value="<?= old('name') ?>" placeholder="John Doe" autocomplete="name" required>
          </div>

          <!-- Email Address -->
          <label class="login-lbl" for="email">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            Email Address
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="john@company.com" autocomplete="email" required>
          </div>

          <!-- Phone Number -->
          <label class="login-lbl" for="phone">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            Phone Number
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="+1234567890" autocomplete="tel" required>
          </div>

          <!-- Position / Job Title -->
          <label class="login-lbl" for="position">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            Position / Job Title
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            <input type="text" id="position" name="position" value="<?= old('position') ?>" placeholder="Software Engineer" required>
          </div>

          <!-- Profile Picture -->
          <label class="login-lbl" for="avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            Profile Picture
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            <input type="file" id="avatar" name="avatar" accept="image/*" required>
          </div>
          <div class="login-hint">JPG, PNG, WEBP — Max 5MB</div>

          <!-- Password -->
          <label class="login-lbl" for="reg_password">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
            Password
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>
            <input type="password" id="reg_password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required>
            <button type="button" class="login-toggle" onclick="togglePasswordVisibility('reg_password', this)" aria-label="Show password">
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
            Confirm Password
          </label>
          <div class="login-field">
            <svg class="login-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>
            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat password" autocomplete="new-password" required>
            <button type="button" class="login-toggle" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="Show password">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="eye-slash" d="M3 3l18 18"/>
              </svg>
            </button>
          </div>

          <div class="login-hint" style="margin-top: -6px; margin-bottom: 22px;">Access requires HR/Admin approval after registration.</div>

          <button class="login-btn-submit" type="submit">
            Create Account
            <span class="login-arrow"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
          </button>
        </form>

        <p class="login-signup">Already have an account? <a href="<?= url('auth/login') ?>">Sign in</a></p>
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

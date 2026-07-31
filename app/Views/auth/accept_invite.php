<div class="auth-card fade-in">
    <div class="auth-logo">
        <div class="auth-logo-icon">U</div>
        <h2>Accept Invitation</h2>
        <p>Complete your profile registration</p>
    </div>

    <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>

    <form action="<?= url('auth/accept-invite/' . e($token)) ?>" method="POST">
        <?= csrf_field() ?>
        
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" class="form-control" id="email" value="<?= e($user['email']) ?>" readonly disabled>
            <div class="form-text">Your email address cannot be changed.</div>
        </div>

        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($user['name']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Phone Number</label>
            <input type="text" class="form-control" id="phone" name="phone" placeholder="+123456789">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">New Password</label>
            <input type="password" class="form-control" id="password" name="password" placeholder="At least 8 characters" required>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm Password</label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Repeat your password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-person-check-fill"></i> Complete Registration
        </button>
    </form>
</div>

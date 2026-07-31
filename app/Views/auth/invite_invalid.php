<div class="auth-card fade-in text-center">
    <div class="auth-logo">
        <div class="auth-logo-icon bg-danger"><i class="bi bi-x-circle"></i></div>
        <h2><?= e($title) ?></h2>
        <p class="text-danger mt-2"><?= e($error) ?></p>
    </div>

    <div class="mt-4">
        <a href="<?= url('auth/login') ?>" class="btn btn-primary w-100 py-2">
            <i class="bi bi-chevron-left"></i> Go to Sign In
        </a>
    </div>
</div>

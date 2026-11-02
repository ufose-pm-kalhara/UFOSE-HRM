<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>419 — Page Expired</title>
    <link rel="icon" type="image/png" href="<?= asset('img/ufavicon.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0a0e1a; color: #f1f5f9; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: sans-serif; }
        .error-card { max-width: 400px; padding: 2.5rem; background: #1a1f35; border-radius: 12px; border: 1px solid rgba(255,255,255,0.06); text-align: center; }
        h1 { font-size: 72px; font-weight: 800; color: #f59e0b; margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <div class="error-card">
        <h1>419</h1>
        <h4 class="mb-3">Page Expired</h4>
        <p class="text-secondary mb-4"><?= e($message ?: 'Your session has expired. Please refresh the page and try again.') ?></p>
        <a href="<?= url('/') ?>" class="btn btn-primary px-4">Refresh & Continue</a>
    </div>
</body>
</html>

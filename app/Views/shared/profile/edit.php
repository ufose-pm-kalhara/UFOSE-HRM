<div class="row fade-in g-4">
    <!-- Header Banner -->
    <div class="col-12 mb-2">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h4 mb-1 fw-bold text-primary">Edit Profile</h2>
                <p class="text-secondary mb-0 fs-sm">Update your personal account information, avatar picture, and password.</p>
            </div>
            <a href="<?= url('shared/profile') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Profile
            </a>
        </div>
    </div>

    <!-- Main Profile Edit Form (Info + Avatar) -->
    <div class="col-12">
        <form action="<?= url('shared/profile/edit') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-4">
                <!-- Avatar Update Card -->
                <div class="col-lg-4">
                    <div class="card profile-card h-100">
                        <div class="card-header border-color bg-transparent py-3">
                            <h3 class="card-title h6 mb-0 text-accent d-flex align-items-center gap-2">
                                <i class="bi bi-camera-fill"></i> Profile Picture
                            </h3>
                        </div>
                        <div class="card-body text-center d-flex flex-column align-items-center justify-content-center p-4">
                            <div class="avatar-upload-box mb-3 position-relative">
                                <img id="avatarPreview" src="<?= avatar($user['avatar_path'] ?? null) ?>" alt="Avatar" class="rounded-circle border border-2 border-success shadow" style="width: 130px; height: 130px; object-fit: cover;">
                                <label for="avatarInput" class="position-absolute bottom-0 end-0 bg-success text-white rounded-circle p-2 shadow-sm d-flex align-items-center justify-content-center cursor-pointer" style="width: 36px; height: 36px;" title="Choose photo">
                                    <i class="bi bi-pencil-fill fs-xs"></i>
                                </label>
                            </div>
                            
                            <div class="w-100 mt-2">
                                <div class="mb-3">
                                    <input class="form-control form-control-sm bg-input border-color text-primary" type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="previewAvatar(this)">
                                    <div class="form-text text-muted fs-xs mt-1">Allowed formats: JPG, PNG, WEBP (Max 5MB)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Details Update Card -->
                <div class="col-lg-8">
                    <div class="card profile-card">
                        <div class="card-header border-color bg-transparent py-3">
                            <h3 class="card-title h6 mb-0 text-accent d-flex align-items-center gap-2">
                                <i class="bi bi-person-lines-fill"></i> Personal Information
                            </h3>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label text-primary fs-xs fw-bold text-uppercase">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control bg-input border-color text-primary" id="name" name="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" required>
                                    <?php if (isset($errors['name'])): ?>
                                        <div class="text-danger fs-sm mt-1"><?= e($errors['name']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary fs-xs fw-bold text-uppercase">Email Address (Read-only)</label>
                                    <input type="email" class="form-control bg-input border-color text-muted" value="<?= e($user['email'] ?? '') ?>" disabled readonly>
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="form-label text-primary fs-xs fw-bold text-uppercase">Phone Number</label>
                                    <input type="text" class="form-control bg-input border-color text-primary" id="phone" name="phone" placeholder="+1 (555) 000-0000" value="<?= e(old('phone', $user['phone'] ?? '')) ?>">
                                    <?php if (isset($errors['phone'])): ?>
                                        <div class="text-danger fs-sm mt-1"><?= e($errors['phone']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="date_of_birth" class="form-label text-primary fs-xs fw-bold text-uppercase">Date of Birth</label>
                                    <input type="date" class="form-control bg-input border-color text-primary" id="date_of_birth" name="date_of_birth" value="<?= e(old('date_of_birth', $user['date_of_birth'] ?? '')) ?>">
                                </div>

                                <div class="col-md-6">
                                    <label for="emergency_contact" class="form-label text-primary fs-xs fw-bold text-uppercase">Emergency Contact</label>
                                    <input type="text" class="form-control bg-input border-color text-primary" id="emergency_contact" name="emergency_contact" placeholder="Name & Phone Number" value="<?= e(old('emergency_contact', $user['emergency_contact'] ?? '')) ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary fs-xs fw-bold text-uppercase">Position / Role</label>
                                    <input type="text" class="form-control bg-input border-color text-muted" value="<?= e($user['position'] ?: ucfirst($user['role'] ?? 'Member')) ?>" disabled readonly>
                                </div>

                                <div class="col-12">
                                    <label for="address" class="form-label text-primary fs-xs fw-bold text-uppercase">Home Address</label>
                                    <textarea class="form-control bg-input border-color text-primary" id="address" name="address" rows="3" placeholder="Enter your full home address"><?= e(old('address', $user['address'] ?? '')) ?></textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4 pt-2 border-top border-secondary-subtle">
                                <a href="<?= url('shared/profile') ?>" class="btn btn-outline-secondary">Cancel</a>
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="bi bi-check-lg me-1"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Security / Password Change Card -->
    <div class="col-lg-8 offset-lg-4">
        <div class="card profile-card">
            <div class="card-header border-color bg-transparent py-3">
                <h3 class="card-title h6 mb-0 text-accent d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock-fill"></i> Change Password
                </h3>
            </div>
            <div class="card-body p-4">
                <form action="<?= url('shared/profile/change-password') ?>" method="POST" id="passwordForm">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="current_password" class="form-label text-primary fs-xs fw-bold text-uppercase">Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control bg-input border-color text-primary" id="current_password" name="current_password" required>
                        <?php if (isset($errors['current_password'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['current_password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label text-primary fs-xs fw-bold text-uppercase">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control bg-input border-color text-primary" id="password" name="password" minlength="8" required>
                            <?php if (isset($errors['password'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label text-primary fs-xs fw-bold text-uppercase">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control bg-input border-color text-primary" id="password_confirmation" name="password_confirmation" minlength="8" required>
                            <div id="passwordMismatch" class="text-danger fs-sm mt-1 d-none">Passwords do not match.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-warning text-dark fw-bold px-4">
                            <i class="bi bi-key-fill me-1"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
    const p1 = document.getElementById('password').value;
    const p2 = document.getElementById('password_confirmation').value;
    const errorDiv = document.getElementById('passwordMismatch');
    
    if (p1 !== p2) {
        e.preventDefault();
        errorDiv.classList.remove('d-none');
    } else {
        errorDiv.classList.add('d-none');
    }
});
</script>

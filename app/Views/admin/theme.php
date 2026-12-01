<?php
$snowOn  = ($theme['theme_christmas_snow'] ?? '0') === '1';
$soundOn = ($theme['theme_sound_effects'] ?? '0') === '1';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title"><i class="bi bi-snow2 text-success me-2"></i>System Theme &amp; Festive Effects</h2>
        <p class="text-secondary mb-0 fs-sm">Control system-wide Christmas snowfall animation and interactive festive sound effects across every dashboard</p>
    </div>
    <span class="badge <?= ($snowOn || $soundOn) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?> rounded-pill px-3 py-2 fw-semibold">
        <?= ($snowOn || $soundOn) ? '🎄 Festive Mode Active' : 'Standard Theme Mode' ?>
    </span>
</div>

<form action="<?= url('admin/theme') ?>" method="POST" class="fade-in">
    <?= csrf_field() ?>
    <div class="row g-4">
        <!-- Card 1: Christmas Falling Snow Animation -->
        <div class="col-lg-6">
            <div class="hr-glass-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="header-icon-box" style="width: 48px; height: 48px; font-size: 22px;">
                                <i class="bi bi-snow"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark-title mb-0">Christmas Falling Snow</h5>
                                <div class="fs-xs text-muted">System-Wide Canvas Snowfall Overlay</div>
                            </div>
                        </div>
                        <span class="badge rounded-pill px-3 py-1.5 <?= $snowOn ? 'bg-success text-white' : 'bg-light text-secondary border' ?>" id="snowStatusBadge">
                            <?= $snowOn ? 'ON' : 'OFF' ?>
                        </span>
                    </div>

                    <p class="text-secondary fs-sm mb-4">
                        Enables a smooth, gentle falling snow animation across the entire platform (Admin, HR, Accountant, Employee portals, and Login screen) without blocking clicks or forms.
                    </p>
                </div>

                <div class="p-3 rounded-3 bg-body-tertiary border d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold fs-sm text-dark-title">Enable Christmas Snowfall</div>
                        <div class="fs-xs text-muted">Applies immediately to all users</div>
                    </div>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="toggleChristmasSnow"
                               name="theme_christmas_snow" value="1" <?= $snowOn ? 'checked' : '' ?>
                               style="width: 3.1em; height: 1.65em; cursor: pointer;"
                               onchange="previewSnowToggle(this.checked)">
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: System & Christmas Sound Effects -->
        <div class="col-lg-6">
            <div class="hr-glass-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="header-icon-box" style="width: 48px; height: 48px; font-size: 22px;">
                                <i class="bi bi-music-note-beamed"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark-title mb-0">Christmas &amp; System Sound Effects</h5>
                                <div class="fs-xs text-muted">Sleigh Bells, Chimes &amp; UI Audio Feedback</div>
                            </div>
                        </div>
                        <span class="badge rounded-pill px-3 py-1.5 <?= $soundOn ? 'bg-success text-white' : 'bg-light text-secondary border' ?>" id="soundStatusBadge">
                            <?= $soundOn ? 'ON' : 'OFF' ?>
                        </span>
                    </div>

                    <p class="text-secondary fs-sm mb-3">
                        Adds soft Christmas sleigh-bell chimes and musical feedback for buttons, navigation, notifications, Work Tracker actions, success/error alerts, and Fozzy chats across the entire system.
                    </p>

                    <!-- Audition Sound Preview Buttons -->
                    <div class="mb-4">
                        <div class="fs-xs fw-bold text-uppercase text-secondary mb-2">Preview Christmas &amp; System Sounds</div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testThemeSound('click')">
                                <i class="bi bi-hand-index-thumb me-1"></i> Bell Click
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testThemeSound('success')">
                                <i class="bi bi-stars me-1"></i> Festive Success
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testThemeSound('notification')">
                                <i class="bi bi-bell-fill me-1"></i> Notification Chime
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testThemeSound('fozzy')">
                                <i class="bi bi-robot me-1"></i> Fozzy Sparkle
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="testThemeSound('error')">
                                <i class="bi bi-exclamation-circle me-1"></i> Soft Alert
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-body-tertiary border d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold fs-sm text-dark-title">Enable System Sound Effects</div>
                        <div class="fs-xs text-muted">Special Christmas chimes + UI sounds</div>
                    </div>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="toggleSoundEffects"
                               name="theme_sound_effects" value="1" <?= $soundOn ? 'checked' : '' ?>
                               style="width: 3.1em; height: 1.65em; cursor: pointer;"
                               onchange="previewSoundToggle(this.checked)">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-4">
        <button type="submit" class="btn btn-success rounded-pill px-5 py-2.5 fw-bold shadow-sm">
            <i class="bi bi-check2-circle me-1"></i> Save System Theme Settings
        </button>
    </div>
</form>

<script>
function previewSnowToggle(enabled) {
    const badge = document.getElementById('snowStatusBadge');
    if (badge) {
        badge.textContent = enabled ? 'ON' : 'OFF';
        badge.className = 'badge rounded-pill px-3 py-1.5 ' + (enabled ? 'bg-success text-white' : 'bg-light text-secondary border');
    }
    if (window.UfoseThemeSnow) {
        window.UfoseThemeSnow.setEnabled(enabled);
    }
}

function previewSoundToggle(enabled) {
    const badge = document.getElementById('soundStatusBadge');
    if (badge) {
        badge.textContent = enabled ? 'ON' : 'OFF';
        badge.className = 'badge rounded-pill px-3 py-1.5 ' + (enabled ? 'bg-success text-white' : 'bg-light text-secondary border');
    }
    if (window.UfoseThemeSound) {
        window.UfoseThemeSound.setEnabled(enabled);
        if (enabled) window.UfoseThemeSound.play('success', true);
    }
}

function testThemeSound(kind) {
    if (window.UfoseThemeSound) {
        window.UfoseThemeSound.play(kind, true);
    }
}
</script>

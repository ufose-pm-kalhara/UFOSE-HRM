<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">System Settings</h2>
        <p class="text-secondary mb-0 fs-sm">Configure core working hours, grace periods, and location policies</p>
    </div>
</div>

<div class="row justify-content-center fade-in">
    <div class="col-lg-10">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-gear-fill"></i>
                </div>
                <h5 class="header-title">System Configuration</h5>
            </div>
            <div class="audit-card-body p-4">
                <form action="<?= url('admin/settings') ?>" method="POST">
                    <?= csrf_field() ?>

                    <!-- Company Name -->
                    <div class="mb-4">
                        <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Company Name</label>
                        <input type="hidden" name="setting_key[]" value="company_name">
                        <input type="text" class="form-control" name="setting_value[]" value="<?= e($settings['company_name']['setting_value'] ?? 'UFOSE Team') ?>" required>
                        <div class="form-text text-muted fs-xs">Used in page headers, emails, and generated reports.</div>
                    </div>

                    <div class="row">
                        <!-- Working Hours Start -->
                        <div class="col-md-6 mb-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Standard Shift Start Time</label>
                            <input type="hidden" name="setting_key[]" value="working_hours_start">
                            <input type="time" class="form-control" name="setting_value[]" value="<?= e($settings['working_hours_start']['setting_value'] ?? '09:00:00') ?>" required>
                            <div class="form-text text-muted fs-xs">Standard morning start time for employees.</div>
                        </div>

                        <!-- Working Hours End -->
                        <div class="col-md-6 mb-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Standard Shift End Time</label>
                            <input type="hidden" name="setting_key[]" value="working_hours_end">
                            <input type="time" class="form-control" name="setting_value[]" value="<?= e($settings['working_hours_end']['setting_value'] ?? '17:00:00') ?>" required>
                            <div class="form-text text-muted fs-xs">Standard evening end time for employees.</div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Grace Period -->
                        <div class="col-md-6 mb-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Late Grace Period (Minutes)</label>
                            <input type="hidden" name="setting_key[]" value="grace_period_minutes">
                            <input type="number" min="0" class="form-control" name="setting_value[]" value="<?= e($settings['grace_period_minutes']['setting_value'] ?? '15') ?>" required>
                            <div class="form-text text-muted fs-xs">Minutes allowed past start time before flagged as "Late".</div>
                        </div>

                        <!-- Geolocation Requirement -->
                        <div class="col-md-6 mb-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">GPS Location Tracking</label>
                            <input type="hidden" name="setting_key[]" value="geolocation_required">
                            <select class="form-select" name="setting_value[]">
                                <option value="0" <?= ($settings['geolocation_required']['setting_value'] ?? '0') === '0' ? 'selected' : '' ?>>Optional / Disabled</option>
                                <option value="1" <?= ($settings['geolocation_required']['setting_value'] ?? '0') === '1' ? 'selected' : '' ?>>Mandatory for Clock-In/Out</option>
                            </select>
                            <div class="form-text text-muted fs-xs">Requires GPS coordinates from browser on clock actions.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between border-top border-light-subtle pt-4 mt-2">
                        <button type="reset" class="btn btn-outline-secondary px-4">Reset</button>
                        <button type="submit" class="btn btn-success px-4 py-2"><i class="bi bi-save me-1"></i> Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

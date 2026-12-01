<?php
/**
 * Global Christmas Snowfall & System Sound Effects Bootstrap
 */
$__themeSnowEnabled  = false;
$__themeSoundEnabled = false;

try {
    $__themeDb = \App\Core\Database::getInstance();
    $__themeRows = $__themeDb->fetchAll(
        "SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('theme_christmas_snow', 'theme_sound_effects')"
    );
    foreach ($__themeRows as $__tr) {
        if ($__tr['setting_key'] === 'theme_christmas_snow') {
            $__themeSnowEnabled = ((string) $__tr['setting_value']) === '1';
        } elseif ($__tr['setting_key'] === 'theme_sound_effects') {
            $__themeSoundEnabled = ((string) $__tr['setting_value']) === '1';
        }
    }
} catch (\Throwable $e) {
    // Gracefully fallback if DB isn't initialized yet
}
?>
<script>
window.__UFOSE_THEME_CONFIG = {
    snow: <?= $__themeSnowEnabled ? 'true' : 'false' ?>,
    sound: <?= $__themeSoundEnabled ? 'true' : 'false' ?>
};
</script>
<script src="<?= asset('js/theme-effects.js') ?>?v=<?= @filemtime(dirname(__DIR__, 3) . '/assets/js/theme-effects.js') ?: '1' ?>"></script>

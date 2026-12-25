
<?php
/**
 * MOODIFY - APPLICATION SETTINGS HELPER
 * File: includes/app-settings.php
 *
 * Reads application settings from the app_settings table.
 */

require_once __DIR__ . '/functions.php';

/**
 * Retrieve one application setting.
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getAppSetting(string $key, $default = null)
{
    global $pdo;

    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    if (!isset($pdo) || !$pdo instanceof PDO) {
        return $default;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT setting_value
            FROM app_settings
            WHERE setting_key = :setting_key
            LIMIT 1
        ");

        $stmt->execute([
            'setting_key' => $key
        ]);

        $value = $stmt->fetchColumn();

        if ($value === false) {
            $cache[$key] = $default;
            return $default;
        }

        $cache[$key] = $value;

        return $value;

    } catch (PDOException $e) {
        error_log(
            'MOODIFY settings error: ' . $e->getMessage()
        );

        return $default;
    }
}

/**
 * Return all application settings.
 *
 * @return array
 */
function getAllAppSettings(): array
{
    global $pdo;

    if (!isset($pdo) || !$pdo instanceof PDO) {
        return [];
    }

    try {
        $stmt = $pdo->query("
            SELECT setting_key, setting_value
            FROM app_settings
            ORDER BY setting_key ASC
        ");

        $settings = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return $settings;

    } catch (PDOException $e) {
        error_log(
            'MOODIFY settings error: ' . $e->getMessage()
        );

        return [];
    }
}

/**
 * Check whether maintenance mode is enabled.
 */
function isMaintenanceMode(): bool
{
    return getAppSetting('maintenance_mode', '0') === '1';
}

/**
 * Check whether public registration is enabled.
 */
function isRegistrationEnabled(): bool
{
    return getAppSetting('registration_enabled', '1') === '1';
}

/**
 * Get the application name.
 */
function getApplicationName(): string
{
    return (string) getAppSetting(
        'app_name',
        APP_NAME
    );
}

/**
 * Get the application tagline.
 */
function getApplicationTagline(): string
{
    return (string) getAppSetting(
        'app_tagline',
        APP_TAGLINE
    );
}

/**
 * Get the default application theme.
 */
function getApplicationDefaultTheme(): string
{
    $theme = getAppSetting(
        'default_theme',
        DEFAULT_THEME
    );

    return in_array($theme, ['light', 'dark'], true)
        ? $theme
        : DEFAULT_THEME;
}

/**
 * Check whether the current visitor is an administrator.
 */
function isMaintenanceExempt(): bool
{
    return function_exists('isAdmin') && isAdmin();
}

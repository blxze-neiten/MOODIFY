
<?php
/**
 * MOODIFY - ADMIN APPLICATION SETTINGS
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Application Settings';

$admin = currentUser();

$defaults = [
    'app_name' => 'MOODIFY',
    'app_tagline' => 'Your Daily Dose of Inspiration',
    'maintenance_mode' => '0',
    'registration_enabled' => '1',
    'default_theme' => 'light'
];

$settings = $defaults;

$errors = [];

try {

    $stmt = $pdo->query("
        SELECT setting_key, setting_value
        FROM app_settings
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

        if (array_key_exists($row['setting_key'], $defaults)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

} catch (PDOException $e) {

    error_log('MOODIFY settings load error: ' . $e->getMessage());

    setFlash(
        'danger',
        'Unable to load application settings. Please check that the app_settings table exists.'
    );
}

// Save settings.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        setFlash('danger', 'Your session has expired. Please try again.');

        redirect('admin/settings.php');
    }

    $appName = trim($_POST['app_name'] ?? '');

    $appTagline = trim($_POST['app_tagline'] ?? '');

    $maintenanceMode = isset($_POST['maintenance_mode']) ? '1' : '0';

    $registrationEnabled = isset($_POST['registration_enabled']) ? '1' : '0';

    $defaultTheme = $_POST['default_theme'] ?? 'light';

    if ($appName === '' || mb_strlen($appName, 'UTF-8') > 100) {
        $errors[] = 'Application name is required and cannot exceed 100 characters.';
    }

    if ($appTagline === '' || mb_strlen($appTagline, 'UTF-8') > 200) {
        $errors[] = 'Application tagline is required and cannot exceed 200 characters.';
    }

    if (!in_array($defaultTheme, ['light', 'dark', 'system'], true)) {
        $errors[] = 'Please select a valid default theme.';
    }

    if (empty($errors)) {

        $newSettings = [
            'app_name' => $appName,
            'app_tagline' => $appTagline,
            'maintenance_mode' => $maintenanceMode,
            'registration_enabled' => $registrationEnabled,
            'default_theme' => $defaultTheme
        ];

        try {

            $pdo->beginTransaction();

            $saveStmt = $pdo->prepare("
                INSERT INTO app_settings (
                    setting_key,
                    setting_value,
                    updated_by
                )
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by)
            ");

            foreach ($newSettings as $key => $value) {

                $saveStmt->execute([
                    $key,
                    $value,
                    (int) $admin['id']
                ]);
            }

            logAdminActivity(
                (int) $admin['id'],
                'APPLICATION_SETTINGS_UPDATED',
                'Updated MOODIFY application settings.'
            );

            $pdo->commit();

            setFlash(
                'success',
                'Application settings saved successfully.'
            );

            redirect('admin/settings.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('MOODIFY settings save error: ' . $e->getMessage());

            $errors[] = 'Unable to save application settings. Please try again.';
        }
    }

    $settings = [
        'app_name' => $appName,
        'app_tagline' => $appTagline,
        'maintenance_mode' => $maintenanceMode,
        'registration_enabled' => $registrationEnabled,
        'default_theme' => $defaultTheme
    ];
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-cogs me-2"></i>
                Application Settings
            </h1>

            <p class="text-muted mb-0">
                Configure the general behaviour of MOODIFY.
            </p>

        </div>

        <a
            href="<?= e(url('admin/index.php')) ?>"
            class="btn btn-outline-secondary"
        >

            <i class="fas fa-arrow-left me-2"></i>
            Admin Dashboard

        </a>

    </div>

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger">

            <strong>Please correct the following:</strong>

            <ul class="mb-0 mt-2">

                <?php foreach ($errors as $error): ?>

                    <li><?= e($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- SETTINGS FORM -->

        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-sliders-h me-2"></i>
                        General Configuration
                    </h5>

                </div>

                <div class="card-body p-4">

                    <form method="POST" action="<?= e(url('admin/settings.php')) ?>">

                        <?= csrfField() ?>

                        <!-- APPLICATION NAME -->

                        <div class="mb-4">

                            <label for="app_name" class="form-label fw-semibold">
                                Application Name
                            </label>

                            <input
                                type="text"
                                id="app_name"
                                name="app_name"
                                class="form-control"
                                maxlength="100"
                                value="<?= e($settings['app_name']) ?>"
                                required
                            >

                        </div>

                        <!-- TAGLINE -->

                        <div class="mb-4">

                            <label for="app_tagline" class="form-label fw-semibold">
                                Application Tagline
                            </label>

                            <input
                                type="text"
                                id="app_tagline"
                                name="app_tagline"
                                class="form-control"
                                maxlength="200"
                                value="<?= e($settings['app_tagline']) ?>"
                                required
                            >

                        </div>

                        <!-- DEFAULT THEME -->

                        <div class="mb-4">

                            <label for="default_theme" class="form-label fw-semibold">
                                Default Theme
                            </label>

                            <select
                                name="default_theme"
                                id="default_theme"
                                class="form-select"
                            >

                                <option
                                    value="light"
                                    <?= $settings['default_theme'] === 'light' ? 'selected' : '' ?>
                                >
                                    Light
                                </option>

                                <option
                                    value="dark"
                                    <?= $settings['default_theme'] === 'dark' ? 'selected' : '' ?>
                                >
                                    Dark
                                </option>

                                <option
                                    value="system"
                                    <?= $settings['default_theme'] === 'system' ? 'selected' : '' ?>
                                >
                                    Follow System
                                </option>

                            </select>

                            <small class="text-muted">
                                This setting is intended as the default for new users.
                            </small>

                        </div>

                        <hr>

                        <!-- MAINTENANCE MODE -->

                        <div class="form-check form-switch mb-4">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="maintenance_mode"
                                name="maintenance_mode"
                                value="1"
                                <?= $settings['maintenance_mode'] === '1' ? 'checked' : '' ?>
                            >

                            <label
                                class="form-check-label fw-semibold"
                                for="maintenance_mode"
                            >
                                Enable Maintenance Mode
                            </label>

                            <div class="small text-muted">
                                Saves the maintenance setting for the application.
                            </div>

                        </div>

                        <!-- REGISTRATION -->

                        <div class="form-check form-switch mb-4">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="registration_enabled"
                                name="registration_enabled"
                                value="1"
                                <?= $settings['registration_enabled'] === '1' ? 'checked' : '' ?>
                            >

                            <label
                                class="form-check-label fw-semibold"
                                for="registration_enabled"
                            >
                                Allow New User Registration
                            </label>

                            <div class="small text-muted">
                                Controls the registration preference saved in the database.
                            </div>

                        </div>

                        <button type="submit" class="btn btn-primary">

                            <i class="fas fa-save me-2"></i>
                            Save Application Settings

                        </button>

                    </form>

                </div>

            </div>

        </div>

        <!-- APPLICATION INFORMATION -->

        <div class="col-lg-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <div class="text-center mb-3">

                        <div
                            class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                            style="width: 75px; height: 75px;"
                        >

                            <i class="fas fa-brain fa-2x"></i>

                        </div>

                        <h4 class="fw-bold mb-1">
                            MOODIFY
                        </h4>

                        <p class="text-muted small">
                            Your Daily Dose of Inspiration
                        </p>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted">
                            Application Version
                        </span>

                        <strong><?= e(APP_VERSION) ?></strong>

                    </div>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted">
                            Environment
                        </span>

                        <strong><?= e(ucfirst(APP_ENV)) ?></strong>

                    </div>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted">
                            PHP Version
                        </span>

                        <strong><?= e(PHP_VERSION) ?></strong>

                    </div>

                    <div class="d-flex justify-content-between">

                        <span class="text-muted">
                            Server Time
                        </span>

                        <strong>
                            <?= e(date('d M Y, h:i A')) ?>
                        </strong>

                    </div>

                </div>

            </div>

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h6 class="fw-bold">
                        <i class="fas fa-shield-alt text-success me-2"></i>
                        Security Reminder
                    </h6>

                    <p class="text-muted small mb-0">
                        Use a strong administrator password, keep your
                        database credentials private, and disable public
                        error reporting before deploying MOODIFY online.
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

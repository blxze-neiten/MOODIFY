
<?php
/**
 * =========================================================
 * MOODIFY - USER SETTINGS
 * File: settings.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

// Only logged-in users can access settings.
requireLogin();

$userId = currentUserId();

$pageTitle = 'Account Settings';

$errors = [];
$success = false;

// Get the latest user information.
$userStatement = $pdo->prepare("
    SELECT id, username, full_name, email
    FROM users
    WHERE id = ?
    LIMIT 1
");

$userStatement->execute([$userId]);

$user = $userStatement->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    logoutUser();
    redirect('login.php');
}

// Load available moods.
$moods = getMoods();

// Load current preferences.
$preferencesStatement = $pdo->prepare("
    SELECT *
    FROM user_preferences
    WHERE user_id = ?
    LIMIT 1
");

$preferencesStatement->execute([$userId]);

$preferences = $preferencesStatement->fetch(PDO::FETCH_ASSOC);

// Create default preferences if they do not exist.
if (!$preferences) {

    $insertPreferences = $pdo->prepare("
        INSERT INTO user_preferences (
            user_id,
            theme,
            preferred_mood_id,
            daily_reminders,
            show_author
        )
        VALUES (?, 'light', NULL, 1, 1)
    ");

    $insertPreferences->execute([$userId]);

    $preferencesStatement->execute([$userId]);

    $preferences = $preferencesStatement->fetch(PDO::FETCH_ASSOC);
}

// Default form values.
$formData = [
    'full_name' => $user['full_name'],
    'username' => $user['username'],
    'email' => $user['email'],
    'theme' => $preferences['theme'] ?? 'light',
    'preferred_mood_id' => $preferences['preferred_mood_id'] ?? '',
    'daily_reminders' => (int) ($preferences['daily_reminders'] ?? 1),
    'show_author' => (int) ($preferences['show_author'] ?? 1)
];

// ---------------------------------------------------------
// PROCESS SETTINGS FORM
// ---------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    validateCsrf();

    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['username'] = trim($_POST['username'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');

    $formData['theme'] = $_POST['theme'] ?? 'light';

    $formData['preferred_mood_id'] =
        $_POST['preferred_mood_id'] ?? '';

    $formData['daily_reminders'] =
        isset($_POST['daily_reminders']) ? 1 : 0;

    $formData['show_author'] =
        isset($_POST['show_author']) ? 1 : 0;

    // Validate full name.
    if (
        $formData['full_name'] === '' ||
        strlen($formData['full_name']) > 120
    ) {
        $errors[] = 'Enter a valid full name (maximum 120 characters).';
    }

    // Validate username.
    if (
        !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $formData['username'])
    ) {
        $errors[] = 'Username must contain 3–50 letters, numbers or underscores.';
    }

    // Validate email.
    if (!validEmail($formData['email'])) {
        $errors[] = 'Enter a valid email address.';
    }

    // Validate theme.
    $allowedThemes = ['light', 'dark', 'system'];

    if (!in_array($formData['theme'], $allowedThemes, true)) {
        $errors[] = 'Select a valid appearance theme.';
    }

    // Validate preferred mood.
    $preferredMoodId = null;

    if ($formData['preferred_mood_id'] !== '') {

        $preferredMoodId = filter_var(
            $formData['preferred_mood_id'],
            FILTER_VALIDATE_INT
        );

        if (!$preferredMoodId || $preferredMoodId < 1) {

            $errors[] = 'Select a valid preferred mood.';

        } else {

            $moodStatement = $pdo->prepare("
                SELECT id
                FROM moods
                WHERE id = ?
                AND is_active = 1
                LIMIT 1
            ");

            $moodStatement->execute([$preferredMoodId]);

            if (!$moodStatement->fetchColumn()) {
                $errors[] = 'The selected mood is unavailable.';
            }
        }
    }

    // Check username uniqueness.
    if (empty($errors)) {

        $usernameStatement = $pdo->prepare("
            SELECT id
            FROM users
            WHERE username = ?
            AND id != ?
            LIMIT 1
        ");

        $usernameStatement->execute([
            $formData['username'],
            $userId
        ]);

        if ($usernameStatement->fetch()) {
            $errors[] = 'That username is already in use.';
        }
    }

    // Check email uniqueness.
    if (empty($errors)) {

        $emailStatement = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ");

        $emailStatement->execute([
            $formData['email'],
            $userId
        ]);

        if ($emailStatement->fetch()) {
            $errors[] = 'That email address is already registered.';
        }
    }

    // Save changes.
    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Update account details.
            $updateUser = $pdo->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?,
                    email = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $updateUser->execute([
                $formData['full_name'],
                $formData['username'],
                $formData['email'],
                $userId
            ]);

            // Update user preferences.
            $updatePreferences = $pdo->prepare("
                INSERT INTO user_preferences (
                    user_id,
                    theme,
                    preferred_mood_id,
                    daily_reminders,
                    show_author
                )
                VALUES (?, ?, ?, ?, ?)

                ON DUPLICATE KEY UPDATE
                    theme = VALUES(theme),
                    preferred_mood_id = VALUES(preferred_mood_id),
                    daily_reminders = VALUES(daily_reminders),
                    show_author = VALUES(show_author)
            ");

            $updatePreferences->execute([
                $userId,
                $formData['theme'],
                $preferredMoodId,
                $formData['daily_reminders'],
                $formData['show_author']
            ]);

            $pdo->commit();

            // Update session username.
            $_SESSION['username'] = $formData['username'];

            // Refresh local preference values.
            $preferences['theme'] = $formData['theme'];
            $preferences['preferred_mood_id'] = $preferredMoodId;
            $preferences['daily_reminders'] = $formData['daily_reminders'];
            $preferences['show_author'] = $formData['show_author'];

            setFlash('success', 'Your account settings have been updated successfully.');

            redirect('settings.php');

        } catch (PDOException $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('MOODIFY settings update error: ' . $exception->getMessage());

            $errors[] = 'Something went wrong while saving your settings. Please try again.';
        }
    }
}

// Load header.
require_once __DIR__ . '/includes/header.php';

showFlash();
?>

<section class="container py-5">

    <!-- PAGE HEADER -->
    <div class="mb-4">

        <span class="text-uppercase small fw-bold text-muted">
            Personalize your experience
        </span>

        <h1 class="fw-bold mt-2 mb-2">
            <i class="fas fa-cog text-primary me-2"></i>
            Account Settings
        </h1>

        <p class="text-muted mb-0">
            Manage your personal information and customize
            how MOODIFY works for you.
        </p>

    </div>

    <!-- VALIDATION ERRORS -->
    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger rounded-3">

            <h6 class="fw-bold">
                Please correct the following:
            </h6>

            <ul class="mb-0">

                <?php foreach ($errors as $error): ?>

                    <li><?= e($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- ACCOUNT INFORMATION -->
        <div class="col-lg-8">

            <form method="POST"
                  action="<?= e(url('settings.php')) ?>">

                <?= csrfField() ?>

                <!-- PERSONAL INFORMATION -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h4 class="fw-bold mb-4">
                            <i class="fas fa-user-circle text-primary me-2"></i>
                            Personal Information
                        </h4>

                        <div class="mb-3">

                            <label for="full_name" class="form-label fw-semibold">
                                Full Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="full_name"
                                name="full_name"
                                maxlength="120"
                                value="<?= e($formData['full_name']) ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label for="username" class="form-label fw-semibold">
                                Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="username"
                                name="username"
                                minlength="3"
                                maxlength="50"
                                pattern="[A-Za-z0-9_]+"
                                value="<?= e($formData['username']) ?>"
                                required
                            >

                            <small class="text-muted">
                                Use letters, numbers and underscores only.
                            </small>

                        </div>

                        <div class="mb-3">

                            <label for="email" class="form-label fw-semibold">
                                Email Address
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                maxlength="150"
                                value="<?= e($formData['email']) ?>"
                                required
                            >

                        </div>

                    </div>

                </div>

                <!-- APPEARANCE -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h4 class="fw-bold mb-2">
                            <i class="fas fa-palette text-primary me-2"></i>
                            Appearance
                        </h4>

                        <p class="text-muted mb-4">
                            Choose how MOODIFY should look.
                        </p>

                        <label for="theme" class="form-label fw-semibold">
                            Website Theme
                        </label>

                        <select
                            class="form-select"
                            id="theme"
                            name="theme"
                        >

                            <option value="light"
                                <?= $formData['theme'] === 'light' ? 'selected' : '' ?>>

                                Light Mode

                            </option>

                            <option value="dark"
                                <?= $formData['theme'] === 'dark' ? 'selected' : '' ?>>

                                Dark Mode

                            </option>

                            <option value="system"
                                <?= $formData['theme'] === 'system' ? 'selected' : '' ?>>

                                Follow Device Settings

                            </option>

                        </select>

                        <small class="text-muted">
                            Device settings follow your computer or phone's
                            preferred appearance.
                        </small>

                    </div>

                </div>

                <!-- MOOD PREFERENCES -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h4 class="fw-bold mb-2">
                            <i class="fas fa-heart text-danger me-2"></i>
                            Mood Preferences
                        </h4>

                        <p class="text-muted mb-4">
                            Select the mood you would like MOODIFY
                            to prioritize when providing recommendations.
                        </p>

                        <label for="preferred_mood_id"
                               class="form-label fw-semibold">

                            Preferred Mood

                        </label>

                        <select
                            class="form-select"
                            id="preferred_mood_id"
                            name="preferred_mood_id"
                        >

                            <option value="">
                                No preferred mood
                            </option>

                            <?php foreach ($moods as $mood): ?>

                                <option
                                    value="<?= (int) $mood['id'] ?>"
                                    <?= (string) $formData['preferred_mood_id'] === (string) $mood['id'] ? 'selected' : '' ?>
                                >

                                    <?= e($mood['icon'] ?? '😊') ?>
                                    <?= e($mood['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <!-- NOTIFICATION PREFERENCES -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h4 class="fw-bold mb-4">
                            <i class="fas fa-bell text-warning me-2"></i>
                            Content Preferences
                        </h4>

                        <div class="form-check form-switch mb-4">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="daily_reminders"
                                name="daily_reminders"
                                value="1"
                                <?= (int) $formData['daily_reminders'] === 1 ? 'checked' : '' ?>
                            >

                            <label class="form-check-label fw-semibold"
                                   for="daily_reminders">

                                Daily Reminders

                            </label>

                            <div class="form-text">
                                Enable your daily reminder preference.
                                Actual email or browser notifications require
                                a notification service to be configured.
                            </div>

                        </div>

                        <div class="form-check form-switch">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="show_author"
                                name="show_author"
                                value="1"
                                <?= (int) $formData['show_author'] === 1 ? 'checked' : '' ?>
                            >

                            <label class="form-check-label fw-semibold"
                                   for="show_author">

                                Show Quote Authors

                            </label>

                            <div class="form-text">
                                Display author names alongside inspirational quotes.
                            </div>

                        </div>

                    </div>

                </div>

                <!-- SAVE BUTTON -->
                <div class="d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn btn-primary px-4">

                        <i class="fas fa-save me-2"></i>
                        Save Changes

                    </button>

                    <a href="<?= e(url('dashboard.php')) ?>"
                       class="btn btn-outline-secondary px-4">

                        Cancel

                    </a>

                </div>

            </form>

        </div>

        <!-- SETTINGS SIDEBAR -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm rounded-4 mb-4">

                <div class="card-body p-4">

                    <div class="text-center mb-3">

                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center"
                             style="width: 85px; height: 85px;">

                            <i class="fas fa-user text-primary"
                               style="font-size: 2.5rem;"></i>

                        </div>

                    </div>

                    <h5 class="fw-bold text-center mb-1">
                        <?= e($user['full_name']) ?>
                    </h5>

                    <p class="text-muted text-center mb-3">
                        @<?= e($user['username']) ?>
                    </p>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted">
                            Email
                        </span>

                        <span class="fw-semibold text-break">
                            <?= e($user['email']) ?>
                        </span>

                    </div>

                    <div class="d-flex justify-content-between">

                        <span class="text-muted">
                            Account
                        </span>

                        <span class="badge bg-success">
                            Active
                        </span>

                    </div>

                </div>

            </div>

            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-shield-alt text-success me-2"></i>
                        Account Security
                    </h5>

                    <p class="text-muted small">
                        Keep your account secure by using a strong,
                        unique password.
                    </p>

                    <a href="<?= e(url('change-password.php')) ?>"
                       class="btn btn-outline-primary w-100">

                        <i class="fas fa-lock me-2"></i>
                        Change Password

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

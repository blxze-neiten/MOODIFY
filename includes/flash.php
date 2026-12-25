
<?php
/**
 * =========================================================
 * MOODIFY - FLASH NOTIFICATION SYSTEM
 * File: includes/flash.php
 * =========================================================
 */

require_once __DIR__ . '/functions.php';

/**
 * Display and remove a stored flash message.
 *
 * Supported types:
 * success, error, danger, warning, info
 */
function displayFlashMessage(): void
{
    $message = getFlash();

    if (!$message || !is_array($message)) {
        return;
    }

    $type = $message['type'] ?? 'info';
    $text = $message['message'] ?? '';

    $allowedTypes = [
        'success',
        'error',
        'danger',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    // Bootstrap uses "danger" instead of "error".
    if ($type === 'error') {
        $type = 'danger';
    }

    if (!is_string($text) || trim($text) === '') {
        return;
    }

    $icons = [
        'success' => 'fa-circle-check',
        'danger'  => 'fa-circle-exclamation',
        'warning' => 'fa-triangle-exclamation',
        'info'    => 'fa-circle-info'
    ];

    $icon = $icons[$type] ?? 'fa-circle-info';
    ?>

    <div class="container flash-container">

        <div
            class="alert alert-<?= e($type) ?> alert-dismissible fade show moodify-alert"
            role="alert"
        >

            <div class="d-flex align-items-center gap-2">

                <i class="fa-solid <?= e($icon) ?>"></i>

                <span>
                    <?= e($text) ?>
                </span>

            </div>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"
            ></button>

        </div>

    </div>

    <?php
}

/**
 * Convenient alias for displaying notifications.
 */
function showFlash(): void
{
    displayFlashMessage();
}

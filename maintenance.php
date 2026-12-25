
<?php
/**
 * MOODIFY - MAINTENANCE PAGE
 * File: maintenance.php
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/app-settings.php';

http_response_code(503);

$applicationName = getApplicationName();
$applicationTagline = getApplicationTagline();

$maintenanceMessage = getAppSetting(
    'maintenance_message',
    'We are currently improving MOODIFY to give you a better experience. Please check back soon.'
);

$estimatedReturn = getAppSetting(
    'maintenance_return_time',
    ''
);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="robots" content="noindex, nofollow">

    <title>
        Maintenance | <?= e($applicationName) ?>
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
          rel="stylesheet">

    <link href="<?= e(url('assets/css/style.css')) ?>"
          rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f4efff, #ffffff);
            padding: 20px;
        }

        .maintenance-card {
            width: 100%;
            max-width: 650px;
            padding: 45px 30px;
            border-radius: 24px;
            background: #ffffff;
            text-align: center;
            box-shadow: 0 15px 55px rgba(50, 30, 90, 0.10);
        }

        .maintenance-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f0eaff;
            color: #7650c8;
            font-size: 42px;
        }

        .maintenance-card h1 {
            font-weight: 800;
            color: #30234a;
        }

        .maintenance-card p {
            color: #777;
            line-height: 1.8;
        }

        .maintenance-brand {
            font-size: 24px;
            font-weight: 800;
            color: #7650c8;
            margin-bottom: 30px;
        }

        .maintenance-status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 30px;
            background: #fff4dc;
            color: #946200;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 20px;
        }
    </style>

</head>

<body>

    <main class="maintenance-card">

        <div class="maintenance-brand">
            <i class="fas fa-heart me-2"></i>
            <?= e($applicationName) ?>
        </div>

        <div class="maintenance-icon">
            <i class="fas fa-screwdriver-wrench"></i>
        </div>

        <span class="maintenance-status">
            <i class="fas fa-circle-exclamation me-1"></i>
            UNDER MAINTENANCE
        </span>

        <h1 class="mb-3">
            We'll Be Back Soon!
        </h1>

        <p class="mb-4">
            <?= e($maintenanceMessage) ?>
        </p>

        <?php if ($estimatedReturn !== ''): ?>

            <p class="fw-semibold text-dark">
                <i class="far fa-clock me-2"></i>
                Expected return:
                <?= e($estimatedReturn) ?>
            </p>

        <?php endif; ?>

        <hr class="my-4">

        <p class="small mb-0">
            <?= e($applicationTagline) ?>
        </p>

        <p class="small text-muted mt-3 mb-0">
            &copy; <?= date('Y') ?>
            <?= e($applicationName) ?>.
            All rights reserved.
        </p>

    </main>

</body>
</html>

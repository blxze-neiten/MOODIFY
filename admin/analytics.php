
<?php
/**
 * MOODIFY - ADMIN ANALYTICS
 * File: admin/analytics.php
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$pageTitle = 'Analytics & Reports';

$pdo = $GLOBALS['pdo'] ?? null;

if (!$pdo instanceof PDO) {
    require_once __DIR__ . '/../config/database.php';
}

$pdo = $pdo ?? null;

if (!$pdo instanceof PDO) {
    die('Database connection is unavailable.');
}

/*
|--------------------------------------------------------------------------
| DATE FILTER
|--------------------------------------------------------------------------
*/

$today = date('Y-m-d');

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? $today;

$dateError = '';

$dateStart = DateTime::createFromFormat('Y-m-d', $startDate);
$dateEnd = DateTime::createFromFormat('Y-m-d', $endDate);

if (
    !$dateStart ||
    !$dateEnd ||
    $dateStart->format('Y-m-d') !== $startDate ||
    $dateEnd->format('Y-m-d') !== $endDate ||
    $startDate > $endDate ||
    $endDate > $today
) {
    $startDate = date('Y-m-01');
    $endDate = $today;
    $dateError = 'Invalid date range. Showing the current month.';
}

/*
|--------------------------------------------------------------------------
| ANALYTICS DATA
|--------------------------------------------------------------------------
*/

$analytics = [
    'total_users' => 0,
    'new_users' => 0,
    'total_quotes' => 0,
    'total_moods' => 0,
    'mood_entries' => 0,
    'total_views' => 0,
    'active_users' => 0
];

try {
    // Total registered users.
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM users
    ");
    $analytics['total_users'] = (int) $stmt->fetchColumn();

    // New registrations within selected dates.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);
    $analytics['new_users'] = (int) $stmt->fetchColumn();

    // Total active quotes.
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM quotes
        WHERE is_active = 1
    ");
    $analytics['total_quotes'] = (int) $stmt->fetchColumn();

    // Total active moods.
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM moods
        WHERE is_active = 1
    ");
    $analytics['total_moods'] = (int) $stmt->fetchColumn();

    // Mood selections within selected dates.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM mood_history
        WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);
    $analytics['mood_entries'] = (int) $stmt->fetchColumn();

    // Total quote views.
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(views), 0)
        FROM quotes
    ");
    $analytics['total_views'] = (int) $stmt->fetchColumn();

    // Users who registered or logged in during the selected period.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE last_login_at IS NOT NULL
        AND DATE(last_login_at) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);
    $analytics['active_users'] = (int) $stmt->fetchColumn();

    /*
    |--------------------------------------------------------------------------
    | MOST SELECTED MOODS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            m.name,
            m.icon,
            m.color,
            COUNT(mh.id) AS total_selections
        FROM mood_history mh
        INNER JOIN moods m ON m.id = mh.mood_id
        WHERE DATE(mh.created_at) BETWEEN :start_date AND :end_date
        GROUP BY m.id, m.name, m.icon, m.color
        ORDER BY total_selections DESC
        LIMIT 10
    ");

    $stmt->execute([
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);

    $popularMoods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | DAILY REGISTRATIONS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            DATE(created_at) AS activity_date,
            COUNT(*) AS total
        FROM users
        WHERE DATE(created_at) BETWEEN :start_date AND :end_date
        GROUP BY DATE(created_at)
        ORDER BY activity_date ASC
    ");

    $stmt->execute([
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);

    $dailyRegistrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | MOST VIEWED QUOTES
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query("
        SELECT
            id,
            quote_text,
            author,
            views
        FROM quotes
        WHERE is_active = 1
        ORDER BY views DESC
        LIMIT 10
    ");

    $popularQuotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('MOODIFY analytics error: ' . $e->getMessage());

    setFlash(
        'error',
        'Unable to load analytics. Please check your database tables.'
    );

    $popularMoods = [];
    $dailyRegistrations = [];
    $popularQuotes = [];
}

/*
|--------------------------------------------------------------------------
| DISPLAY HELPERS
|--------------------------------------------------------------------------
*/

function analyticsNumber($number): string
{
    return number_format((int) $number);
}

function analyticsDate($date): string
{
    return date('d M Y', strtotime($date));
}

$maxMoodSelections = 1;

foreach ($popularMoods as $mood) {
    $maxMoodSelections = max(
        $maxMoodSelections,
        (int) $mood['total_selections']
    );
}

$maxRegistrations = 1;

foreach ($dailyRegistrations as $registration) {
    $maxRegistrations = max(
        $maxRegistrations,
        (int) $registration['total']
    );
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-chart-line me-2"></i>
                Analytics & Reports
            </h2>

            <p class="text-muted mb-0">
                Monitor MOODIFY performance and user activity.
            </p>
        </div>

        <a href="<?= e(url('admin/index.php')) ?>"
           class="btn btn-outline-secondary">

            <i class="fas fa-arrow-left me-2"></i>
            Back to Admin
        </a>

    </div>

    <?php if ($dateError): ?>
        <div class="alert alert-warning">
            <?= e($dateError) ?>
        </div>
    <?php endif; ?>

    <?php displayFlashMessage(); ?>

    <!-- DATE FILTER -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET"
                  action="<?= e(url('admin/analytics.php')) ?>"
                  class="row g-3 align-items-end">

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        Start Date
                    </label>

                    <input type="date"
                           name="start_date"
                           class="form-control"
                           value="<?= e($startDate) ?>"
                           max="<?= e($today) ?>"
                           required>

                </div>

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        End Date
                    </label>

                    <input type="date"
                           name="end_date"
                           class="form-control"
                           value="<?= e($endDate) ?>"
                           max="<?= e($today) ?>"
                           required>

                </div>

                <div class="col-md-4">

                    <button type="submit"
                            class="btn btn-primary w-100">

                        <i class="fas fa-filter me-2"></i>
                        Apply Filter

                    </button>

                </div>

            </form>

            <div class="mt-3 small text-muted">
                Report period:
                <strong>
                    <?= e(analyticsDate($startDate)) ?>
                    -
                    <?= e(analyticsDate($endDate)) ?>
                </strong>
            </div>

        </div>

    </div>

    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Total Users
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['total_users']) ?>
                    </h3>

                    <span class="small text-success">
                        <i class="fas fa-users me-1"></i>
                        Registered accounts
                    </span>

                </div>
            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        New Users
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['new_users']) ?>
                    </h3>

                    <span class="small text-primary">
                        <i class="fas fa-user-plus me-1"></i>
                        Selected period
                    </span>

                </div>
            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Active Quotes
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['total_quotes']) ?>
                    </h3>

                    <span class="small text-info">
                        <i class="fas fa-quote-right me-1"></i>
                        Published quotes
                    </span>

                </div>
            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Active Moods
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['total_moods']) ?>
                    </h3>

                    <span class="small text-warning">
                        <i class="fas fa-heart me-1"></i>
                        Available moods
                    </span>

                </div>
            </div>

        </div>

        <div class="col-6 col-lg-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Mood Selections
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['mood_entries']) ?>
                    </h3>

                    <span class="small text-primary">
                        Selected period
                    </span>

                </div>
            </div>

        </div>

        <div class="col-6 col-lg-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Quote Views
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['total_views']) ?>
                    </h3>

                    <span class="small text-success">
                        All-time views
                    </span>

                </div>
            </div>

        </div>

        <div class="col-12 col-lg-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="text-muted small">
                        Active Users
                    </div>

                    <h3 class="fw-bold mt-2">
                        <?= analyticsNumber($analytics['active_users']) ?>
                    </h3>

                    <span class="small text-info">
                        Logged in during selected period
                    </span>

                </div>
            </div>

        </div>

    </div>

    <!-- DAILY REGISTRATIONS -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                <i class="fas fa-user-plus me-2"></i>
                Daily User Registrations
            </h5>

        </div>

        <div class="card-body">

            <?php if (empty($dailyRegistrations)): ?>

                <p class="text-muted mb-0">
                    No registrations found for this period.
                </p>

            <?php else: ?>

                <?php foreach ($dailyRegistrations as $registration): ?>

                    <?php
                    $percentage = (
                        (int) $registration['total'] /
                        $maxRegistrations
                    ) * 100;
                    ?>

                    <div class="mb-3">

                        <div class="d-flex justify-content-between mb-1">

                            <span>
                                <?= e(analyticsDate($registration['activity_date'])) ?>
                            </span>

                            <strong>
                                <?= analyticsNumber($registration['total']) ?>
                            </strong>

                        </div>

                        <div class="progress" style="height: 10px;">

                            <div class="progress-bar"
                                 role="progressbar"
                                 style="width: <?= e((string) $percentage) ?>%;"
                                 aria-valuenow="<?= e((string) $percentage) ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100">
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

    <!-- POPULAR MOODS -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                <i class="fas fa-heart me-2"></i>
                Most Selected Moods
            </h5>

        </div>

        <div class="card-body">

            <?php if (empty($popularMoods)): ?>

                <p class="text-muted mb-0">
                    No mood selections found for this period.
                </p>

            <?php else: ?>

                <?php foreach ($popularMoods as $mood): ?>

                    <?php
                    $percentage = (
                        (int) $mood['total_selections'] /
                        $maxMoodSelections
                    ) * 100;
                    ?>

                    <div class="mb-3">

                        <div class="d-flex justify-content-between mb-1">

                            <span>
                                <?= e($mood['icon'] ?? '😊') ?>
                                <?= e($mood['name']) ?>
                            </span>

                            <strong>
                                <?= analyticsNumber($mood['total_selections']) ?>
                            </strong>

                        </div>

                        <div class="progress" style="height: 10px;">

                            <div class="progress-bar"
                                 role="progressbar"
                                 style="width: <?= e((string) $percentage) ?>%;"
                                 aria-valuenow="<?= e((string) $percentage) ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100">
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

    <!-- MOST VIEWED QUOTES -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                <i class="fas fa-fire me-2"></i>
                Most Viewed Quotes
            </h5>

        </div>

        <div class="card-body">

            <?php if (empty($popularQuotes)): ?>

                <p class="text-muted mb-0">
                    No quotes available.
                </p>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Quote</th>
                                <th>Author</th>
                                <th>Views</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($popularQuotes as $index => $quote): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td style="min-width: 220px;">
                                        <?= e(mb_strimwidth(
                                            $quote['quote_text'],
                                            0,
                                            100,
                                            '...'
                                        )) ?>
                                    </td>

                                    <td>
                                        <?= e($quote['author'] ?: 'Unknown') ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-primary">
                                            <?= analyticsNumber($quote['views']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a href="<?= e(url('quote.php?id=' . (int) $quote['id'])) ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           target="_blank">

                                            View

                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <div class="text-muted small text-center py-3">
        MOODIFY Analytics Dashboard
        &copy; <?= date('Y') ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

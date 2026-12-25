
<?php
/**
 * MOODIFY - ADMIN DASHBOARD
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

// Only administrators can access this page.
requireAdmin();

$pageTitle = 'Admin Dashboard';

// Platform statistics.
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'total_quotes' => 0,
    'total_moods' => 0,
    'total_favorites' => 0,
    'total_mood_entries' => 0
];

try {

    $stats['total_users'] = (int) $pdo->query("
        SELECT COUNT(*) FROM users
    ")->fetchColumn();

    $stats['active_users'] = (int) $pdo->query("
        SELECT COUNT(*)
        FROM users
        WHERE account_status = 'active'
        AND role = 'user'
    ")->fetchColumn();

    $stats['total_quotes'] = (int) $pdo->query("
        SELECT COUNT(*)
        FROM quotes
        WHERE is_active = 1
    ")->fetchColumn();

    $stats['total_moods'] = (int) $pdo->query("
        SELECT COUNT(*)
        FROM moods
        WHERE is_active = 1
    ")->fetchColumn();

    $stats['total_favorites'] = (int) $pdo->query("
        SELECT COUNT(*) FROM favorites
    ")->fetchColumn();

    $stats['total_mood_entries'] = (int) $pdo->query("
        SELECT COUNT(*) FROM mood_history
    ")->fetchColumn();

    // Recent user registrations.
    $recentUsers = $pdo->query("
        SELECT
            id,
            username,
            full_name,
            email,
            account_status,
            created_at
        FROM users
        WHERE role = 'user'
        ORDER BY created_at DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Most popular quotes.
    $popularQuotes = $pdo->query("
        SELECT
            id,
            quote_text,
            author,
            views
        FROM quotes
        WHERE is_active = 1
        ORDER BY views DESC, id DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Most selected moods.
    $popularMoods = $pdo->query("
        SELECT
            m.name,
            m.icon,
            m.color,
            COUNT(mh.id) AS total
        FROM moods m
        LEFT JOIN mood_history mh
            ON mh.mood_id = m.id
        WHERE m.is_active = 1
        GROUP BY m.id, m.name, m.icon, m.color
        ORDER BY total DESC, m.name ASC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent administrator activity.
    $recentActivity = $pdo->query("
        SELECT
            aal.action,
            aal.description,
            aal.created_at,
            u.username
        FROM admin_activity_logs aal
        LEFT JOIN users u
            ON u.id = aal.admin_id
        ORDER BY aal.created_at DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY admin dashboard error: ' . $e->getMessage());

    setFlash(
        'danger',
        'Some dashboard statistics could not be loaded. Please check the database.'
    );

    $recentUsers = [];
    $popularQuotes = [];
    $popularMoods = [];
    $recentActivity = [];
}

$admin = currentUser();

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h1 class="fw-bold mb-1">
                <i class="fas fa-gauge-high me-2"></i>
                Admin Dashboard
            </h1>

            <p class="text-muted mb-0">
                Welcome back, <?= e($admin['full_name'] ?? 'Administrator') ?>.
                Here's what's happening on MOODIFY.
            </p>
        </div>

        <div>
            <span class="badge bg-dark px-3 py-2">
                <i class="fas fa-shield-alt me-1"></i>
                Administrator
            </span>
        </div>

    </div>

    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Total Users</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['total_users']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-primary">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Active Users</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['active_users']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-success">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Active Quotes</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['total_quotes']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-warning">
                            <i class="fas fa-quote-right"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Available Moods</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['total_moods']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-info">
                            <i class="fas fa-face-smile"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Total Favourites</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['total_favorites']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-danger">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Mood Entries</p>
                            <h2 class="fw-bold mb-0">
                                <?= number_format($stats['total_mood_entries']) ?>
                            </h2>
                        </div>
                        <div class="fs-2 text-secondary">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ADMIN QUICK LINKS -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <h5 class="fw-bold mb-3">
                <i class="fas fa-bolt me-2"></i>
                Quick Management
            </h5>

            <div class="d-flex flex-wrap gap-2">

                <a href="<?= e(url('admin/users.php')) ?>"
                   class="btn btn-outline-primary">
                    <i class="fas fa-users me-2"></i>
                    Manage Users
                </a>

                <a href="<?= e(url('admin/quotes.php')) ?>"
                   class="btn btn-outline-primary">
                    <i class="fas fa-quote-right me-2"></i>
                    Manage Quotes
                </a>

                <a href="<?= e(url('admin/moods.php')) ?>"
                   class="btn btn-outline-primary">
                    <i class="fas fa-face-smile me-2"></i>
                    Manage Moods
                </a>

                <a href="<?= e(url('admin/categories.php')) ?>"
                   class="btn btn-outline-primary">
                    <i class="fas fa-folder me-2"></i>
                    Manage Categories
                </a>

                <a href="<?= e(url('admin/activity-logs.php')) ?>"
                   class="btn btn-outline-secondary">
                    <i class="fas fa-clock-rotate-left me-2"></i>
                    Activity Logs
                </a>

            </div>

        </div>

    </div>

    <div class="row g-4">

        <!-- RECENT USERS -->

        <div class="col-12 col-xl-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <div class="d-flex justify-content-between align-items-center">

                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-user-plus me-2"></i>
                            Recent Registrations
                        </h5>

                        <a href="<?= e(url('admin/users.php')) ?>"
                           class="small text-decoration-none">
                            View All
                        </a>

                    </div>

                </div>

                <div class="card-body">

                    <?php if (!empty($recentUsers)): ?>

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($recentUsers as $user): ?>

                                        <tr>

                                            <td>
                                                <strong>
                                                    <?= e($user['full_name']) ?>
                                                </strong>

                                                <div class="small text-muted">
                                                    <?= e($user['email']) ?>
                                                </div>
                                            </td>

                                            <td>

                                                <?php
                                                $statusClass = match ($user['account_status']) {
                                                    'active' => 'success',
                                                    'suspended' => 'warning',
                                                    default => 'secondary'
                                                };
                                                ?>

                                                <span class="badge bg-<?= $statusClass ?>">
                                                    <?= e(ucfirst($user['account_status'])) ?>
                                                </span>

                                            </td>

                                            <td class="small text-muted">
                                                <?= e(formatDate($user['created_at'])) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            No registered users found.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- POPULAR QUOTES -->

        <div class="col-12 col-xl-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-fire me-2"></i>
                        Popular Quotes
                    </h5>

                </div>

                <div class="card-body">

                    <?php if (!empty($popularQuotes)): ?>

                        <?php foreach ($popularQuotes as $quote): ?>

                            <div class="border-bottom pb-3 mb-3">

                                <p class="mb-1">
                                    "<?= e($quote['quote_text']) ?>"
                                </p>

                                <div class="d-flex justify-content-between small text-muted">

                                    <span>
                                        <?= e($quote['author'] ?: 'Unknown author') ?>
                                    </span>

                                    <span>
                                        <i class="fas fa-eye me-1"></i>
                                        <?= number_format((int) $quote['views']) ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            No quotes available.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- POPULAR MOODS -->

        <div class="col-12 col-xl-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-heart me-2"></i>
                        Most Selected Moods
                    </h5>

                </div>

                <div class="card-body">

                    <?php if (!empty($popularMoods)): ?>

                        <?php foreach ($popularMoods as $mood): ?>

                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">

                                <span>
                                    <?= e($mood['icon']) ?>
                                    <?= e($mood['name']) ?>
                                </span>

                                <span class="badge bg-primary">
                                    <?= number_format((int) $mood['total']) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            No mood activity recorded yet.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- ADMIN ACTIVITY -->

        <div class="col-12 col-xl-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-history me-2"></i>
                        Recent Admin Activity
                    </h5>

                </div>

                <div class="card-body">

                    <?php if (!empty($recentActivity)): ?>

                        <?php foreach ($recentActivity as $activity): ?>

                            <div class="border-bottom pb-3 mb-3">

                                <strong>
                                    <?= e($activity['action']) ?>
                                </strong>

                                <p class="small text-muted mb-1">
                                    <?= e($activity['description']) ?>
                                </p>

                                <small class="text-muted">
                                    <?= e($activity['username'] ?? 'Administrator') ?>
                                    &middot;
                                    <?= e(formatDate($activity['created_at'])) ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            No administrator activity recorded yet.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

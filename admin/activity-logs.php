
<?php
/**
 * MOODIFY - ADMIN ACTIVITY LOGS
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Admin Activity Logs';

$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$perPage = 15;
$offset = ($page - 1) * $perPage;

$allowedActions = [
    'CATEGORY_CREATED',
    'CATEGORY_UPDATED',
    'CATEGORY_STATUS_UPDATED',
    'MOOD_CREATED',
    'MOOD_UPDATED',
    'MOOD_STATUS_UPDATED',
    'QUOTE_CREATED',
    'QUOTE_UPDATED',
    'QUOTE_STATUS_UPDATED',
    'USER_STATUS_UPDATED'
];

$where = [];
$params = [];

if ($search !== '') {

    $where[] = "(
        al.description LIKE ?
        OR al.action LIKE ?
        OR u.username LIKE ?
        OR u.full_name LIKE ?
    )";

    $term = '%' . $search . '%';

    $params = array_merge(
        $params,
        [$term, $term, $term, $term]
    );
}

if ($actionFilter !== '' && in_array($actionFilter, $allowedActions, true)) {

    $where[] = 'al.action = ?';

    $params[] = $actionFilter;
}

$whereSql = '';

if (!empty($where)) {
    $whereSql = ' WHERE ' . implode(' AND ', $where);
}

$logs = [];
$totalLogs = 0;
$totalPages = 1;
$logStats = [
    'total' => 0,
    'today' => 0,
    'this_week' => 0
];

try {

    // Overall activity statistics.
    $statsStmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(DATE(created_at) = CURDATE()) AS today,
            SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS this_week
        FROM admin_activity_logs
    ");

    $logStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // Count matching records.
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM admin_activity_logs al
        LEFT JOIN users u
            ON u.id = al.admin_id
        $whereSql
    ");

    $countStmt->execute($params);

    $totalLogs = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalLogs / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Retrieve activity records.
    $logsStmt = $pdo->prepare("
        SELECT
            al.id,
            al.admin_id,
            al.action,
            al.description,
            al.ip_address,
            al.created_at,
            u.username,
            u.full_name
        FROM admin_activity_logs al
        LEFT JOIN users u
            ON u.id = al.admin_id
        $whereSql
        ORDER BY al.created_at DESC, al.id DESC
        LIMIT $perPage OFFSET $offset
    ");

    $logsStmt->execute($params);

    $logs = $logsStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY activity logs error: ' . $e->getMessage());

    setFlash(
        'danger',
        'Unable to retrieve activity logs. Please check the database.'
    );
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();

function moodifyActivityBadgeClass(string $action): string
{
    if (str_contains($action, 'CREATED')) {
        return 'bg-success';
    }

    if (str_contains($action, 'UPDATED')) {
        return 'bg-primary';
    }

    if (str_contains($action, 'DELETED')) {
        return 'bg-danger';
    }

    return 'bg-secondary';
}

function moodifyActivityIcon(string $action): string
{
    if (str_contains($action, 'USER')) {
        return 'fa-users';
    }

    if (str_contains($action, 'QUOTE')) {
        return 'fa-quote-right';
    }

    if (str_contains($action, 'MOOD')) {
        return 'fa-heart';
    }

    if (str_contains($action, 'CATEGORY')) {
        return 'fa-folder';
    }

    return 'fa-clipboard-list';
}
?>

<div class="container-fluid py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-history me-2"></i>
                Activity Logs
            </h1>

            <p class="text-muted mb-0">
                Monitor administrative activities and system changes.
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

    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>

                            <p class="text-muted mb-1">
                                Total Activities
                            </p>

                            <h3 class="fw-bold mb-0">
                                <?= number_format((int) ($logStats['total'] ?? 0)) ?>
                            </h3>

                        </div>

                        <i class="fas fa-clipboard-list fs-2 text-primary"></i>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>

                            <p class="text-muted mb-1">
                                Activities Today
                            </p>

                            <h3 class="fw-bold mb-0">
                                <?= number_format((int) ($logStats['today'] ?? 0)) ?>
                            </h3>

                        </div>

                        <i class="fas fa-calendar-day fs-2 text-success"></i>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>

                            <p class="text-muted mb-1">
                                Activities This Week
                            </p>

                            <h3 class="fw-bold mb-0">
                                <?= number_format((int) ($logStats['this_week'] ?? 0)) ?>
                            </h3>

                        </div>

                        <i class="fas fa-chart-line fs-2 text-warning"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- FILTERS -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="<?= e(url('admin/activity-logs.php')) ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-md-6">

                        <label for="search" class="form-label">
                            Search Activities
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Search description, administrator or action..."
                            value="<?= e($search) ?>"
                        >

                    </div>

                    <div class="col-md-4">

                        <label for="action" class="form-label">
                            Filter by Action
                        </label>

                        <select
                            name="action"
                            id="action"
                            class="form-select"
                        >

                            <option value="">All Actions</option>

                            <?php foreach ($allowedActions as $allowedAction): ?>

                                <option
                                    value="<?= e($allowedAction) ?>"
                                    <?= $actionFilter === $allowedAction ? 'selected' : '' ?>
                                >
                                    <?= e(ucwords(strtolower(str_replace('_', ' ', $allowedAction)))) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <button type="submit" class="btn btn-primary w-100">

                            <i class="fas fa-filter me-2"></i>
                            Filter

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- LOGS TABLE -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                Administrative Activity
            </h5>

            <small class="text-muted">
                <?= number_format($totalLogs) ?> matching records
            </small>

        </div>

        <div class="card-body">

            <?php if (!empty($logs)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>
                                <th>Administrator</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                                <th>Date & Time</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($logs as $log): ?>

                                <?php
                                $action = (string) $log['action'];
                                ?>

                                <tr>

                                    <td>

                                        <div class="d-flex align-items-center gap-2">

                                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                                                 style="width: 38px; height: 38px;">

                                                <i class="fas fa-user-shield text-primary"></i>

                                            </div>

                                            <div>

                                                <strong>
                                                    <?= e($log['full_name'] ?: 'Unknown Administrator') ?>
                                                </strong>

                                                <div class="small text-muted">
                                                    @<?= e($log['username'] ?: 'unknown') ?>
                                                </div>

                                            </div>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="badge <?= e(moodifyActivityBadgeClass($action)) ?>">

                                            <i class="fas <?= e(moodifyActivityIcon($action)) ?> me-1"></i>

                                            <?= e(str_replace('_', ' ', $action)) ?>

                                        </span>

                                    </td>

                                    <td style="min-width: 220px;">

                                        <?= e($log['description'] ?: 'No description provided.') ?>

                                    </td>

                                    <td>

                                        <code>
                                            <?= e($log['ip_address'] ?: 'Not recorded') ?>
                                        </code>

                                    </td>

                                    <td style="min-width: 150px;">

                                        <strong>
                                            <?= e(formatDate($log['created_at'])) ?>
                                        </strong>

                                        <div class="small text-muted">
                                            <?= e(date('h:i A', strtotime($log['created_at']))) ?>
                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="Activity log pagination" class="mt-4">

                        <ul class="pagination justify-content-center flex-wrap">

                            <?php if ($page > 1): ?>

                                <li class="page-item">

                                    <a
                                        class="page-link"
                                        href="<?= e(url('admin/activity-logs.php?' . http_build_query([
                                            'search' => $search,
                                            'action' => $actionFilter,
                                            'page' => $page - 1
                                        ]))) ?>"
                                    >
                                        Previous
                                    </a>

                                </li>

                            <?php endif; ?>

                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            ?>

                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">

                                    <a
                                        class="page-link"
                                        href="<?= e(url('admin/activity-logs.php?' . http_build_query([
                                            'search' => $search,
                                            'action' => $actionFilter,
                                            'page' => $i
                                        ]))) ?>"
                                    >
                                        <?= $i ?>
                                    </a>

                                </li>

                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>

                                <li class="page-item">

                                    <a
                                        class="page-link"
                                        href="<?= e(url('admin/activity-logs.php?' . http_build_query([
                                            'search' => $search,
                                            'action' => $actionFilter,
                                            'page' => $page + 1
                                        ]))) ?>"
                                    >
                                        Next
                                    </a>

                                </li>

                            <?php endif; ?>

                        </ul>

                    </nav>

                <?php endif; ?>

            <?php else: ?>

                <div class="text-center py-5">

                    <i class="fas fa-history fs-1 text-muted mb-3"></i>

                    <h5>No Activity Found</h5>

                    <p class="text-muted">
                        No administrative activity matches your current filters.
                    </p>

                    <?php if ($search !== '' || $actionFilter !== ''): ?>

                        <a
                            href="<?= e(url('admin/activity-logs.php')) ?>"
                            class="btn btn-outline-primary"
                        >
                            Clear Filters
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>


<?php
/**
 * MOODIFY - ADMIN USER MANAGEMENT
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Manage Users';

$admin = currentUser();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$allowedStatuses = ['active', 'suspended', 'inactive'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$users = [];
$totalUsers = 0;
$totalPages = 1;

try {

    $where = ["role = 'user'"];
    $params = [];

    if ($search !== '') {

        $where[] = "(
            username LIKE ?
            OR full_name LIKE ?
            OR email LIKE ?
        )";

        $searchTerm = '%' . $search . '%';

        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($status !== '') {
        $where[] = 'account_status = ?';
        $params[] = $status;
    }

    $whereSql = implode(' AND ', $where);

    // Count matching users.
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE $whereSql
    ");

    $countStmt->execute($params);

    $totalUsers = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalUsers / $perPage));

    $page = min($page, $totalPages);

    $offset = ($page - 1) * $perPage;

    // Retrieve matching users.
    $stmt = $pdo->prepare("
        SELECT
            id,
            username,
            full_name,
            email,
            account_status,
            created_at,
            last_login_at
        FROM users
        WHERE $whereSql
        ORDER BY created_at DESC
        LIMIT $perPage OFFSET $offset
    ");

    $stmt->execute($params);

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Overall user statistics.
    $userStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(account_status = 'active') AS active,
            SUM(account_status = 'suspended') AS suspended,
            SUM(account_status = 'inactive') AS inactive
        FROM users
        WHERE role = 'user'
    ")->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY admin users error: ' . $e->getMessage());

    $userStats = [
        'total' => 0,
        'active' => 0,
        'suspended' => 0,
        'inactive' => 0
    ];

    setFlash('danger', 'Unable to load user records.');
}

// Handle account status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        setFlash('danger', 'Your session has expired. Please try again.');

        redirect('admin/users.php');

    }

    $targetUserId = filter_var(
        $_POST['user_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $newStatus = $_POST['account_status'] ?? '';

    if (!$targetUserId || $targetUserId < 1) {

        setFlash('danger', 'Invalid user selected.');

        redirect('admin/users.php');

    }

    if (!in_array($newStatus, $allowedStatuses, true)) {

        setFlash('danger', 'Invalid account status selected.');

        redirect('admin/users.php');

    }

    if ($targetUserId === (int) $admin['id']) {

        setFlash('warning', 'You cannot change your own account status.');

        redirect('admin/users.php');

    }

    try {

        // Confirm that the target is a regular user.
        $checkStmt = $pdo->prepare("
            SELECT id, username, account_status
            FROM users
            WHERE id = ?
            AND role = 'user'
            LIMIT 1
        ");

        $checkStmt->execute([$targetUserId]);

        $targetUser = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$targetUser) {

            setFlash('danger', 'The selected user does not exist.');

            redirect('admin/users.php');

        }

        $oldStatus = $targetUser['account_status'];

        if ($oldStatus === $newStatus) {

            setFlash('info', 'The account already has that status.');

            redirect('admin/users.php');

        }

        $updateStmt = $pdo->prepare("
            UPDATE users
            SET account_status = ?,
                updated_at = NOW()
            WHERE id = ?
            AND role = 'user'
        ");

        $updateStmt->execute([
            $newStatus,
            $targetUserId
        ]);

        // Record the administrator action.
        logAdminActivity(
            (int) $admin['id'],
            'USER_STATUS_UPDATED',
            'Changed account status for ' .
            $targetUser['username'] .
            ' from ' . $oldStatus .
            ' to ' . $newStatus
        );

        setFlash(
            'success',
            'Account status updated successfully.'
        );

    } catch (PDOException $e) {

        error_log('MOODIFY user status update error: ' . $e->getMessage());

        setFlash('danger', 'Unable to update the selected account.');
    }

    redirect('admin/users.php');
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-users me-2"></i>
                Manage Users
            </h1>

            <p class="text-muted mb-0">
                View and manage MOODIFY registered accounts.
            </p>

        </div>

        <a href="<?= e(url('admin/index.php')) ?>"
           class="btn btn-outline-secondary">

            <i class="fas fa-arrow-left me-2"></i>
            Admin Dashboard

        </a>

    </div>

    <!-- USER STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-1">Total Users</p>

                    <h3 class="fw-bold mb-0">
                        <?= number_format((int) $userStats['total']) ?>
                    </h3>

                </div>
            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-1">Active</p>

                    <h3 class="fw-bold text-success mb-0">
                        <?= number_format((int) $userStats['active']) ?>
                    </h3>

                </div>
            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-1">Suspended</p>

                    <h3 class="fw-bold text-warning mb-0">
                        <?= number_format((int) $userStats['suspended']) ?>
                    </h3>

                </div>
            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-1">Inactive</p>

                    <h3 class="fw-bold text-secondary mb-0">
                        <?= number_format((int) $userStats['inactive']) ?>
                    </h3>

                </div>
            </div>

        </div>

    </div>

    <!-- SEARCH AND FILTER -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="<?= e(url('admin/users.php')) ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-12 col-lg-6">

                        <label for="search" class="form-label">
                            Search Users
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Name, username or email..."
                            value="<?= e($search) ?>"
                        >

                    </div>

                    <div class="col-12 col-lg-3">

                        <label for="status" class="form-label">
                            Account Status
                        </label>

                        <select name="status" id="status" class="form-select">

                            <option value="">All statuses</option>

                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>
                                Suspended
                            </option>

                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>

                        </select>

                    </div>

                    <div class="col-12 col-lg-3">

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>
                            Search
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- USERS TABLE -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <h5 class="fw-bold mb-0">
                    Registered Accounts
                </h5>

                <span class="text-muted small">
                    <?= number_format($totalUsers) ?> matching users
                </span>

            </div>

        </div>

        <div class="card-body">

            <?php if (!empty($users)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Username</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Last Login</th>
                                <th>Manage</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($users as $user): ?>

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
                                        @<?= e($user['username']) ?>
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

                                    <td class="small">
                                        <?= e(formatDate($user['created_at'])) ?>
                                    </td>

                                    <td class="small">

                                        <?= $user['last_login_at']
                                            ? e(formatDate($user['last_login_at']))
                                            : 'Never logged in'
                                        ?>

                                    </td>

                                    <td>

                                        <form
                                            method="POST"
                                            action="<?= e(url('admin/users.php')) ?>"
                                            class="d-flex gap-2 align-items-center"
                                        >

                                            <?= csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int) $user['id'] ?>"
                                            >

                                            <select
                                                name="account_status"
                                                class="form-select form-select-sm"
                                                aria-label="Change account status"
                                                required
                                            >

                                                <option value="active"
                                                    <?= $user['account_status'] === 'active' ? 'selected' : '' ?>>
                                                    Active
                                                </option>

                                                <option value="suspended"
                                                    <?= $user['account_status'] === 'suspended' ? 'selected' : '' ?>>
                                                    Suspended
                                                </option>

                                                <option value="inactive"
                                                    <?= $user['account_status'] === 'inactive' ? 'selected' : '' ?>>
                                                    Inactive
                                                </option>

                                            </select>

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-primary"
                                                data-confirm="Are you sure you want to update this user's account status?"
                                            >
                                                <i class="fas fa-save"></i>
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->

                <?php if ($totalPages > 1): ?>

                    <nav aria-label="User pagination" class="mt-4">

                        <ul class="pagination justify-content-center flex-wrap">

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                    <a
                                        class="page-link"
                                        href="<?= e(url('admin/users.php?' . http_build_query([
                                            'search' => $search,
                                            'status' => $status,
                                            'page' => $i
                                        ]))) ?>"
                                    >
                                        <?= $i ?>
                                    </a>

                                </li>

                            <?php endfor; ?>

                        </ul>

                    </nav>

                <?php endif; ?>

            <?php else: ?>

                <div class="text-center py-5">

                    <i class="fas fa-users fs-1 text-muted mb-3"></i>

                    <h5>No Users Found</h5>

                    <p class="text-muted">
                        No accounts match your current search or filter.
                    </p>

                    <a href="<?= e(url('admin/users.php')) ?>"
                       class="btn btn-outline-primary">
                        Clear Filters
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

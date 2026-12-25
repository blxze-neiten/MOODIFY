
<?php
/**
 * MOODIFY - ADMIN MOOD MANAGEMENT
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Manage Moods';
$admin = currentUser();

$editingMood = null;
$search = trim($_GET['search'] ?? '');

$allowedColors = [
    'primary',
    'secondary',
    'success',
    'danger',
    'warning',
    'info',
    'dark',
    'purple',
    'pink',
    'orange',
    'blue',
    'green'
];

$allowedStatuses = ['active', 'inactive'];

// Load mood for editing.
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);

if ($editId) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM moods
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);

    $editingMood = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editingMood) {
        setFlash('warning', 'The selected mood was not found.');
        redirect('admin/moods.php');
    }
}

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {
        setFlash('danger', 'Your session has expired. Please try again.');
        redirect('admin/moods.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save_mood') {

        $moodId = filter_var(
            $_POST['mood_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            setFlash('danger', 'Mood name is required and must not exceed 100 characters.');
            redirect('admin/moods.php');
        }

        if (mb_strlen($description, 'UTF-8') > 500) {
            setFlash('danger', 'Description must not exceed 500 characters.');
            redirect('admin/moods.php');
        }

        if ($icon === '' || mb_strlen($icon, 'UTF-8') > 30) {
            setFlash('danger', 'Please enter a valid mood icon.');
            redirect('admin/moods.php');
        }

        if (!in_array($color, $allowedColors, true)) {
            setFlash('danger', 'Please select a valid mood colour.');
            redirect('admin/moods.php');
        }

        // Create a URL-friendly slug.
        $slug = strtolower(trim($name));

        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);

        $slug = trim($slug, '-');

        if ($slug === '') {
            setFlash('danger', 'The mood name must contain letters or numbers.');
            redirect('admin/moods.php');
        }

        try {

            $pdo->beginTransaction();

            // Check for duplicate names and slugs.
            $duplicateStmt = $pdo->prepare("
                SELECT id
                FROM moods
                WHERE (name = ? OR slug = ?)
                AND id != ?
                LIMIT 1
            ");

            $duplicateStmt->execute([
                $name,
                $slug,
                $moodId ?: 0
            ]);

            if ($duplicateStmt->fetchColumn()) {

                $pdo->rollBack();

                setFlash('danger', 'A mood with that name already exists.');

                redirect('admin/moods.php');
            }

            if ($moodId) {

                $existsStmt = $pdo->prepare("
                    SELECT id
                    FROM moods
                    WHERE id = ?
                    LIMIT 1
                ");

                $existsStmt->execute([$moodId]);

                if (!$existsStmt->fetchColumn()) {
                    throw new RuntimeException('Mood not found.');
                }

                $stmt = $pdo->prepare("
                    UPDATE moods
                    SET
                        name = ?,
                        slug = ?,
                        description = ?,
                        icon = ?,
                        color = ?,
                        is_active = ? 
                    WHERE id = ?
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $description ?: null,
                    $icon,
                    $color,
                    $isActive,
                    $moodId
                ]);

                $logAction = 'MOOD_UPDATED';
                $logDescription = 'Updated mood: ' . $name;

                $message = 'Mood updated successfully.';

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO moods (
                        name,
                        slug,
                        description,
                        icon,
                        color,
                        is_active
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $description ?: null,
                    $icon,
                    $color,
                    $isActive
                ]);

                $logAction = 'MOOD_CREATED';
                $logDescription = 'Created mood: ' . $name;

                $message = 'New mood created successfully.';
            }

            logAdminActivity(
                (int) $admin['id'],
                $logAction,
                $logDescription
            );

            $pdo->commit();

            setFlash('success', $message);

            redirect('admin/moods.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('MOODIFY mood save error: ' . $e->getMessage());

            setFlash('danger', 'Unable to save the mood. Please try again.');

            redirect('admin/moods.php');
        }
    }

    // Activate or deactivate a mood.
    if ($action === 'toggle_status') {

        $moodId = filter_var(
            $_POST['mood_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = filter_var(
            $_POST['new_status'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$moodId || !in_array($newStatus, [0, 1], true)) {
            setFlash('danger', 'Invalid mood status request.');
            redirect('admin/moods.php');
        }

        try {

            $stmt = $pdo->prepare("
                UPDATE moods
                SET is_active = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $newStatus,
                $moodId
            ]);

            logAdminActivity(
                (int) $admin['id'],
                'MOOD_STATUS_UPDATED',
                'Changed mood ID ' . $moodId .
                ' active status to ' . $newStatus
            );

            setFlash('success', 'Mood status updated successfully.');

        } catch (PDOException $e) {

            error_log('MOODIFY mood status error: ' . $e->getMessage());

            setFlash('danger', 'Unable to update mood status.');
        }

        redirect('admin/moods.php');
    }
}

// Retrieve mood records and selection counts.
try {

    $sql = "
        SELECT
            m.*,
            COUNT(mh.id) AS selection_count
        FROM moods m
        LEFT JOIN mood_history mh
            ON mh.mood_id = m.id
    ";

    $params = [];

    if ($search !== '') {

        $sql .= "
            WHERE m.name LIKE ?
            OR m.description LIKE ?
            OR m.slug LIKE ?
        ";

        $term = '%' . $search . '%';

        $params = [$term, $term, $term];
    }

    $sql .= "
        GROUP BY
            m.id,
            m.name,
            m.slug,
            m.description,
            m.icon,
            m.color,
            m.is_active,
            m.created_at
        ORDER BY m.name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $moods = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY mood listing error: ' . $e->getMessage());

    $moods = [];

    setFlash('danger', 'Unable to load mood records.');
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-face-smile me-2"></i>
                Manage Moods
            </h1>

            <p class="text-muted mb-0">
                Create and manage the emotions available to users.
            </p>

        </div>

        <a href="<?= e(url('admin/index.php')) ?>"
           class="btn btn-outline-secondary">

            <i class="fas fa-arrow-left me-2"></i>
            Admin Dashboard

        </a>

    </div>

    <!-- ADD / EDIT MOOD -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">

                <i class="fas <?= $editingMood ? 'fa-pen' : 'fa-plus-circle' ?> me-2"></i>

                <?= $editingMood ? 'Edit Mood' : 'Add New Mood' ?>

            </h5>

        </div>

        <div class="card-body">

            <form method="POST" action="<?= e(url('admin/moods.php')) ?>">

                <?= csrfField() ?>

                <input type="hidden" name="action" value="save_mood">

                <input
                    type="hidden"
                    name="mood_id"
                    value="<?= (int) ($editingMood['id'] ?? 0) ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">

                        <label for="name" class="form-label">
                            Mood Name *
                        </label>

                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-control"
                            maxlength="100"
                            placeholder="e.g. Motivated"
                            value="<?= e($editingMood['name'] ?? '') ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="icon" class="form-label">
                            Mood Icon *
                        </label>

                        <input
                            type="text"
                            name="icon"
                            id="icon"
                            class="form-control"
                            maxlength="30"
                            placeholder="e.g. 😊"
                            value="<?= e($editingMood['icon'] ?? '') ?>"
                            required
                        >

                        <small class="text-muted">
                            You can use an emoji such as 😊, 😢, 🔥 or ❤️.
                        </small>

                    </div>

                    <div class="col-12">

                        <label for="description" class="form-label">
                            Description
                        </label>

                        <textarea
                            name="description"
                            id="description"
                            class="form-control"
                            rows="3"
                            maxlength="500"
                            placeholder="Describe this emotional state..."
                        ><?= e($editingMood['description'] ?? '') ?></textarea>

                    </div>

                    <div class="col-md-6">

                        <label for="color" class="form-label">
                            Mood Colour *
                        </label>

                        <select
                            name="color"
                            id="color"
                            class="form-select"
                            required
                        >

                            <?php foreach ($allowedColors as $color): ?>

                                <option
                                    value="<?= e($color) ?>"
                                    <?= ($editingMood['color'] ?? 'primary') === $color ? 'selected' : '' ?>
                                >
                                    <?= e(ucfirst($color)) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6 d-flex align-items-end">

                        <div class="form-check mb-2">

                            <input
                                type="checkbox"
                                name="is_active"
                                id="is_active"
                                class="form-check-input"
                                value="1"
                                <?= !isset($editingMood['is_active']) || $editingMood['is_active'] ? 'checked' : '' ?>
                            >

                            <label for="is_active" class="form-check-label">
                                Make this mood available to users
                            </label>

                        </div>

                    </div>

                </div>

                <div class="mt-4">

                    <button type="submit" class="btn btn-primary">

                        <i class="fas fa-save me-2"></i>

                        <?= $editingMood ? 'Update Mood' : 'Create Mood' ?>

                    </button>

                    <?php if ($editingMood): ?>

                        <a
                            href="<?= e(url('admin/moods.php')) ?>"
                            class="btn btn-outline-secondary ms-2"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>

    <!-- SEARCH -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="<?= e(url('admin/moods.php')) ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-md-9">

                        <label for="search" class="form-label">
                            Search Moods
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Search by mood name or description..."
                            value="<?= e($search) ?>"
                        >

                    </div>

                    <div class="col-md-3">

                        <button type="submit" class="btn btn-primary w-100">

                            <i class="fas fa-search me-2"></i>
                            Search

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- MOOD LIST -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                Available Moods
                <span class="text-muted small fw-normal">
                    (<?= count($moods) ?>)
                </span>
            </h5>

        </div>

        <div class="card-body">

            <?php if (!empty($moods)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>
                                <th>Mood</th>
                                <th>Description</th>
                                <th>Slug</th>
                                <th>Selections</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($moods as $mood): ?>

                                <tr>

                                    <td>

                                        <span class="fs-4 me-2">
                                            <?= e($mood['icon']) ?>
                                        </span>

                                        <strong>
                                            <?= e($mood['name']) ?>
                                        </strong>

                                    </td>

                                    <td style="min-width: 180px;">

                                        <?= e($mood['description'] ?: 'No description') ?>

                                    </td>

                                    <td>
                                        <code><?= e($mood['slug']) ?></code>
                                    </td>

                                    <td>
                                        <?= number_format((int) $mood['selection_count']) ?>
                                    </td>

                                    <td>

                                        <?php if ($mood['is_active']): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="d-flex gap-2">

                                            <a
                                                href="<?= e(url('admin/moods.php?edit=' . (int) $mood['id'])) ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit mood"
                                            >
                                                <i class="fas fa-pen"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                action="<?= e(url('admin/moods.php')) ?>"
                                            >

                                                <?= csrfField() ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="mood_id"
                                                    value="<?= (int) $mood['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="<?= $mood['is_active'] ? 0 : 1 ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= $mood['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                    data-confirm="Are you sure you want to change this mood's availability?"
                                                    title="Change availability"
                                                >

                                                    <i class="fas <?= $mood['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="text-center py-5">

                    <i class="fas fa-face-smile fs-1 text-muted mb-3"></i>

                    <h5>No Moods Found</h5>

                    <p class="text-muted">
                        No moods match your search.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

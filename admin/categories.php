
<?php
/**
 * MOODIFY - ADMIN CATEGORY MANAGEMENT
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Manage Categories';
$admin = currentUser();

$editingCategory = null;
$search = trim($_GET['search'] ?? '');

// Load category for editing.
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);

if ($editId) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM categories
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);

    $editingCategory = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editingCategory) {
        setFlash('warning', 'The selected category was not found.');
        redirect('admin/categories.php');
    }
}

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {
        setFlash('danger', 'Your session has expired. Please try again.');
        redirect('admin/categories.php');
    }

    $action = $_POST['action'] ?? '';

    // CREATE OR UPDATE CATEGORY.
    if ($action === 'save_category') {

        $categoryId = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {

            setFlash(
                'danger',
                'Category name is required and must not exceed 100 characters.'
            );

            redirect('admin/categories.php');
        }

        if (mb_strlen($description, 'UTF-8') > 500) {

            setFlash(
                'danger',
                'Category description must not exceed 500 characters.'
            );

            redirect('admin/categories.php');
        }

        // Generate URL-friendly slug.
        $slug = strtolower(trim($name));

        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);

        $slug = trim($slug, '-');

        if ($slug === '') {
            setFlash('danger', 'Please enter a valid category name.');
            redirect('admin/categories.php');
        }

        try {

            $pdo->beginTransaction();

            // Check duplicate category names and slugs.
            $duplicateStmt = $pdo->prepare("
                SELECT id
                FROM categories
                WHERE (name = ? OR slug = ?)
                AND id != ?
                LIMIT 1
            ");

            $duplicateStmt->execute([
                $name,
                $slug,
                $categoryId ?: 0
            ]);

            if ($duplicateStmt->fetchColumn()) {

                $pdo->rollBack();

                setFlash(
                    'danger',
                    'A category with that name already exists.'
                );

                redirect('admin/categories.php');
            }

            if ($categoryId) {

                $existsStmt = $pdo->prepare("
                    SELECT id
                    FROM categories
                    WHERE id = ?
                    LIMIT 1
                ");

                $existsStmt->execute([$categoryId]);

                if (!$existsStmt->fetchColumn()) {
                    throw new RuntimeException('Category not found.');
                }

                $stmt = $pdo->prepare("
                    UPDATE categories
                    SET
                        name = ?,
                        slug = ?,
                        description = ?,
                        is_active = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $description ?: null,
                    $isActive,
                    $categoryId
                ]);

                $logAction = 'CATEGORY_UPDATED';
                $logDescription = 'Updated category: ' . $name;

                $message = 'Category updated successfully.';

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO categories (
                        name,
                        slug,
                        description,
                        is_active
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $description ?: null,
                    $isActive
                ]);

                $logAction = 'CATEGORY_CREATED';
                $logDescription = 'Created category: ' . $name;

                $message = 'New category created successfully.';
            }

            logAdminActivity(
                (int) $admin['id'],
                $logAction,
                $logDescription
            );

            $pdo->commit();

            setFlash('success', $message);

            redirect('admin/categories.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('MOODIFY category save error: ' . $e->getMessage());

            setFlash(
                'danger',
                'Unable to save the category. Please try again.'
            );

            redirect('admin/categories.php');
        }
    }

    // ACTIVATE OR DEACTIVATE CATEGORY.
    if ($action === 'toggle_status') {

        $categoryId = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = filter_var(
            $_POST['new_status'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$categoryId || !in_array($newStatus, [0, 1], true)) {

            setFlash('danger', 'Invalid category status request.');

            redirect('admin/categories.php');
        }

        try {

            $stmt = $pdo->prepare("
                UPDATE categories
                SET is_active = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $newStatus,
                $categoryId
            ]);

            logAdminActivity(
                (int) $admin['id'],
                'CATEGORY_STATUS_UPDATED',
                'Changed category ID ' . $categoryId .
                ' active status to ' . $newStatus
            );

            setFlash(
                'success',
                'Category status updated successfully.'
            );

        } catch (PDOException $e) {

            error_log('MOODIFY category status error: ' . $e->getMessage());

            setFlash(
                'danger',
                'Unable to update category status.'
            );
        }

        redirect('admin/categories.php');
    }
}

// Retrieve categories and quote counts.
try {

    $sql = "
        SELECT
            c.*,
            COUNT(q.id) AS quote_count
        FROM categories c
        LEFT JOIN quotes q
            ON q.category_id = c.id
    ";

    $params = [];

    if ($search !== '') {

        $sql .= "
            WHERE c.name LIKE ?
            OR c.description LIKE ?
            OR c.slug LIKE ?
        ";

        $term = '%' . $search . '%';

        $params = [$term, $term, $term];
    }

    $sql .= "
        GROUP BY
            c.id,
            c.name,
            c.slug,
            c.description,
            c.is_active,
            c.created_at
        ORDER BY c.name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY category listing error: ' . $e->getMessage());

    $categories = [];

    setFlash('danger', 'Unable to load categories.');
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-folder-open me-2"></i>
                Manage Categories
            </h1>

            <p class="text-muted mb-0">
                Organize quotes into meaningful categories.
            </p>

        </div>

        <a href="<?= e(url('admin/index.php')) ?>"
           class="btn btn-outline-secondary">

            <i class="fas fa-arrow-left me-2"></i>
            Admin Dashboard

        </a>

    </div>

    <!-- ADD / EDIT CATEGORY -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">

                <i class="fas <?= $editingCategory ? 'fa-pen' : 'fa-plus-circle' ?> me-2"></i>

                <?= $editingCategory ? 'Edit Category' : 'Add New Category' ?>

            </h5>

        </div>

        <div class="card-body">

            <form method="POST" action="<?= e(url('admin/categories.php')) ?>">

                <?= csrfField() ?>

                <input
                    type="hidden"
                    name="action"
                    value="save_category"
                >

                <input
                    type="hidden"
                    name="category_id"
                    value="<?= (int) ($editingCategory['id'] ?? 0) ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">

                        <label for="name" class="form-label">
                            Category Name *
                        </label>

                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-control"
                            maxlength="100"
                            placeholder="e.g. Personal Growth"
                            value="<?= e($editingCategory['name'] ?? '') ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="description" class="form-label">
                            Description
                        </label>

                        <input
                            type="text"
                            name="description"
                            id="description"
                            class="form-control"
                            maxlength="500"
                            placeholder="Describe this category..."
                            value="<?= e($editingCategory['description'] ?? '') ?>"
                        >

                    </div>

                    <div class="col-12">

                        <div class="form-check">

                            <input
                                type="checkbox"
                                name="is_active"
                                id="is_active"
                                class="form-check-input"
                                value="1"
                                <?= !isset($editingCategory['is_active']) || $editingCategory['is_active'] ? 'checked' : '' ?>
                            >

                            <label for="is_active" class="form-check-label">
                                Make this category available to users
                            </label>

                        </div>

                    </div>

                </div>

                <div class="mt-4">

                    <button type="submit" class="btn btn-primary">

                        <i class="fas fa-save me-2"></i>

                        <?= $editingCategory ? 'Update Category' : 'Create Category' ?>

                    </button>

                    <?php if ($editingCategory): ?>

                        <a
                            href="<?= e(url('admin/categories.php')) ?>"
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

            <form method="GET" action="<?= e(url('admin/categories.php')) ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-md-9">

                        <label for="search" class="form-label">
                            Search Categories
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Search by category name or description..."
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

    <!-- CATEGORY TABLE -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">

                Categories

                <span class="text-muted fw-normal small">
                    (<?= count($categories) ?>)
                </span>

            </h5>

        </div>

        <div class="card-body">

            <?php if (!empty($categories)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Slug</th>
                                <th>Quotes</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($categories as $category): ?>

                                <tr>

                                    <td>

                                        <strong>
                                            <?= e($category['name']) ?>
                                        </strong>

                                    </td>

                                    <td style="min-width: 180px;">

                                        <?= e($category['description'] ?: 'No description') ?>

                                    </td>

                                    <td>
                                        <code><?= e($category['slug']) ?></code>
                                    </td>

                                    <td>

                                        <span class="badge bg-primary">
                                            <?= number_format((int) $category['quote_count']) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($category['is_active']): ?>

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
                                                href="<?= e(url('admin/categories.php?edit=' . (int) $category['id'])) ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit category"
                                            >
                                                <i class="fas fa-pen"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                action="<?= e(url('admin/categories.php')) ?>"
                                            >

                                                <?= csrfField() ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int) $category['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="<?= $category['is_active'] ? 0 : 1 ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= $category['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                    data-confirm="Are you sure you want to change this category's status?"
                                                    title="Change category status"
                                                >

                                                    <i class="fas <?= $category['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>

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

                    <i class="fas fa-folder-open fs-1 text-muted mb-3"></i>

                    <h5>No Categories Found</h5>

                    <p class="text-muted">
                        No categories match your search.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

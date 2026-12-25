
<?php
/**
 * MOODIFY - ADMIN QUOTE MANAGEMENT
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Manage Quotes';
$admin = currentUser();

$search = trim($_GET['search'] ?? '');
$categoryFilter = (int) ($_GET['category_id'] ?? 0);
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['', 'active', 'inactive'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$categories = getCategories();
$moods = getMoods();

$editingQuote = null;
$selectedMoodIds = [];

function moodifyAdminRedirect($url = 'admin/quotes.php')
{
    redirect($url);
}

// Load a quote for editing.
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);

if ($editId) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM quotes
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);

    $editingQuote = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($editingQuote) {
        $selectedMoodIds = array_map(
            'intval',
            getQuoteMoods($editId)
        );
    } else {
        setFlash('warning', 'The selected quote could not be found.');
        moodifyAdminRedirect();
    }
}

// Handle quote creation and editing.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {
        setFlash('danger', 'Your session has expired. Please try again.');
        moodifyAdminRedirect();
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save_quote') {

        $quoteId = filter_var(
            $_POST['quote_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quoteText = trim($_POST['quote_text'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $source = trim($_POST['source'] ?? '');
        $categoryId = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $isFeatured = isset($_POST['is_daily_featured']) ? 1 : 0;

        $postedMoodIds = $_POST['mood_ids'] ?? [];

        $moodIds = [];

        if (is_array($postedMoodIds)) {
            foreach ($postedMoodIds as $moodId) {
                $validatedMoodId = filter_var(
                    $moodId,
                    FILTER_VALIDATE_INT
                );

                if ($validatedMoodId && $validatedMoodId > 0) {
                    $moodIds[] = (int) $validatedMoodId;
                }
            }
        }

        $moodIds = array_values(array_unique($moodIds));

        if ($quoteText === '') {

            setFlash('danger', 'Please enter the quote text.');
            moodifyAdminRedirect();

        }

        if (mb_strlen($quoteText, 'UTF-8') > 2000) {

            setFlash('danger', 'Quote text must not exceed 2,000 characters.');
            moodifyAdminRedirect();

        }

        if (mb_strlen($author, 'UTF-8') > 150) {

            setFlash('danger', 'Author name must not exceed 150 characters.');
            moodifyAdminRedirect();

        }

        if (mb_strlen($source, 'UTF-8') > 255) {

            setFlash('danger', 'Source must not exceed 255 characters.');
            moodifyAdminRedirect();

        }

        // Validate category.
        if ($categoryId) {

            $categoryCheck = $pdo->prepare("
                SELECT id
                FROM categories
                WHERE id = ?
                LIMIT 1
            ");

            $categoryCheck->execute([$categoryId]);

            if (!$categoryCheck->fetchColumn()) {
                setFlash('danger', 'Please select a valid category.');
                moodifyAdminRedirect();
            }

        } else {

            $categoryId = null;
        }

        // Validate mood selections.
        if (!empty($moodIds)) {

            $placeholders = implode(',', array_fill(0, count($moodIds), '?'));

            $moodCheck = $pdo->prepare("
                SELECT id
                FROM moods
                WHERE id IN ($placeholders)
            ");

            $moodCheck->execute($moodIds);

            $validMoodIds = array_map(
                'intval',
                $moodCheck->fetchAll(PDO::FETCH_COLUMN)
            );

            if (count($validMoodIds) !== count($moodIds)) {
                setFlash('danger', 'One or more selected moods are invalid.');
                moodifyAdminRedirect();
            }

            $moodIds = $validMoodIds;
        }

        try {

            $pdo->beginTransaction();

            if ($quoteId) {

                // Confirm that the quote exists.
                $exists = $pdo->prepare("
                    SELECT id
                    FROM quotes
                    WHERE id = ?
                    LIMIT 1
                ");

                $exists->execute([$quoteId]);

                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('The selected quote does not exist.');
                }

                $stmt = $pdo->prepare("
                    UPDATE quotes
                    SET
                        quote_text = ?,
                        author = ?,
                        source = ?,
                        category_id = ?,
                        is_active = ?,
                        is_daily_featured = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");

                $stmt->execute([
                    $quoteText,
                    $author ?: null,
                    $source ?: null,
                    $categoryId,
                    $isActive,
                    $isFeatured,
                    $quoteId
                ]);

                $message = 'Quote updated successfully.';

                $logAction = 'QUOTE_UPDATED';

                $logDescription = 'Updated quote ID ' . $quoteId;

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO quotes (
                        quote_text,
                        author,
                        source,
                        category_id,
                        is_active,
                        is_daily_featured
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $quoteText,
                    $author ?: null,
                    $source ?: null,
                    $categoryId,
                    $isActive,
                    $isFeatured
                ]);

                $quoteId = (int) $pdo->lastInsertId();

                $message = 'Quote added successfully.';

                $logAction = 'QUOTE_CREATED';

                $logDescription = 'Created quote ID ' . $quoteId;
            }

            // Replace existing mood associations.
            $deleteMoods = $pdo->prepare("
                DELETE FROM quote_moods
                WHERE quote_id = ?
            ");

            $deleteMoods->execute([$quoteId]);

            if (!empty($moodIds)) {

                $insertMood = $pdo->prepare("
                    INSERT INTO quote_moods (quote_id, mood_id)
                    VALUES (?, ?)
                ");

                foreach ($moodIds as $moodId) {
                    $insertMood->execute([
                        $quoteId,
                        $moodId
                    ]);
                }
            }

            logAdminActivity(
                (int) $admin['id'],
                $logAction,
                $logDescription
            );

            $pdo->commit();

            setFlash('success', $message);

            moodifyAdminRedirect();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('MOODIFY quote save error: ' . $e->getMessage());

            setFlash(
                'danger',
                'Unable to save the quote. Please check the information and try again.'
            );

            moodifyAdminRedirect();
        }
    }

    // Activate or deactivate a quote.
    if ($action === 'toggle_status') {

        $quoteId = filter_var(
            $_POST['quote_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = filter_var(
            $_POST['new_status'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$quoteId || !in_array($newStatus, [0, 1], true)) {
            setFlash('danger', 'Invalid quote status request.');
            moodifyAdminRedirect();
        }

        try {

            $stmt = $pdo->prepare("
                UPDATE quotes
                SET is_active = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $newStatus,
                $quoteId
            ]);

            if ($stmt->rowCount() > 0) {

                logAdminActivity(
                    (int) $admin['id'],
                    'QUOTE_STATUS_UPDATED',
                    'Changed quote ID ' . $quoteId .
                    ' active status to ' . $newStatus
                );

                setFlash('success', 'Quote status updated successfully.');

            } else {

                setFlash('info', 'No quote status change was necessary.');
            }

        } catch (PDOException $e) {

            error_log('MOODIFY quote status error: ' . $e->getMessage());

            setFlash('danger', 'Unable to update quote status.');
        }

        moodifyAdminRedirect();
    }
}

// Retrieve quotes.
$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$quotes = [];
$totalQuotes = 0;
$totalPages = 1;

try {

    $where = ['1 = 1'];
    $params = [];

    if ($search !== '') {

        $where[] = '(q.quote_text LIKE ? OR q.author LIKE ?)';

        $term = '%' . $search . '%';

        $params[] = $term;
        $params[] = $term;
    }

    if ($categoryFilter > 0) {
        $where[] = 'q.category_id = ?';
        $params[] = $categoryFilter;
    }

    if ($statusFilter === 'active') {
        $where[] = 'q.is_active = 1';
    } elseif ($statusFilter === 'inactive') {
        $where[] = 'q.is_active = 0';
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM quotes q
        WHERE $whereSql
    ");

    $countStmt->execute($params);

    $totalQuotes = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalQuotes / $perPage));

    $page = min($page, $totalPages);

    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("
        SELECT
            q.*,
            c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c
            ON c.id = q.category_id
        WHERE $whereSql
        ORDER BY q.created_at DESC, q.id DESC
        LIMIT $perPage OFFSET $offset
    ");

    $stmt->execute($params);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('MOODIFY quote listing error: ' . $e->getMessage());

    setFlash('danger', 'Unable to load the quote library.');
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container-fluid py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-quote-right me-2"></i>
                Manage Quotes
            </h1>

            <p class="text-muted mb-0">
                Create, edit and organize motivational quotes.
            </p>

        </div>

        <a href="<?= e(url('admin/index.php')) ?>"
           class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>
            Admin Dashboard
        </a>

    </div>

    <!-- ADD / EDIT QUOTE FORM -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">

                <i class="fas <?= $editingQuote ? 'fa-pen' : 'fa-plus-circle' ?> me-2"></i>

                <?= $editingQuote ? 'Edit Quote' : 'Add New Quote' ?>

            </h5>

        </div>

        <div class="card-body">

            <form method="POST" action="<?= e(url('admin/quotes.php')) ?>">

                <?= csrfField() ?>

                <input type="hidden" name="action" value="save_quote">

                <input
                    type="hidden"
                    name="quote_id"
                    value="<?= (int) ($editingQuote['id'] ?? 0) ?>"
                >

                <div class="mb-3">

                    <label for="quote_text" class="form-label fw-semibold">
                        Quote Text *
                    </label>

                    <textarea
                        name="quote_text"
                        id="quote_text"
                        class="form-control"
                        rows="4"
                        maxlength="2000"
                        placeholder="Enter the motivational quote..."
                        required
                    ><?= e($editingQuote['quote_text'] ?? '') ?></textarea>

                </div>

                <div class="row g-3">

                    <div class="col-md-6">

                        <label for="author" class="form-label">
                            Author
                        </label>

                        <input
                            type="text"
                            name="author"
                            id="author"
                            class="form-control"
                            maxlength="150"
                            placeholder="Author's name"
                            value="<?= e($editingQuote['author'] ?? '') ?>"
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="source" class="form-label">
                            Source
                        </label>

                        <input
                            type="text"
                            name="source"
                            id="source"
                            class="form-control"
                            maxlength="255"
                            placeholder="Book, speech or publication"
                            value="<?= e($editingQuote['source'] ?? '') ?>"
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="category_id" class="form-label">
                            Category
                        </label>

                        <select
                            name="category_id"
                            id="category_id"
                            class="form-select"
                        >

                            <option value="">
                                Select a category
                            </option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= (int) ($editingQuote['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Related Moods
                        </label>

                        <select
                            name="mood_ids[]"
                            class="form-select"
                            multiple
                            size="5"
                        >

                            <?php foreach ($moods as $mood): ?>

                                <option
                                    value="<?= (int) $mood['id'] ?>"
                                    <?= in_array((int) $mood['id'], $selectedMoodIds, true) ? 'selected' : '' ?>
                                >
                                    <?= e($mood['icon']) ?>
                                    <?= e($mood['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Hold Ctrl to select multiple moods.
                        </small>

                    </div>

                </div>

                <div class="d-flex flex-wrap gap-4 mt-3 mb-4">

                    <div class="form-check">

                        <input
                            type="checkbox"
                            name="is_active"
                            id="is_active"
                            class="form-check-input"
                            value="1"
                            <?= !isset($editingQuote['is_active']) || $editingQuote['is_active'] ? 'checked' : '' ?>
                        >

                        <label for="is_active" class="form-check-label">
                            Active
                        </label>

                    </div>

                    <div class="form-check">

                        <input
                            type="checkbox"
                            name="is_daily_featured"
                            id="is_daily_featured"
                            class="form-check-input"
                            value="1"
                            <?= !empty($editingQuote['is_daily_featured']) ? 'checked' : '' ?>
                        >

                        <label for="is_daily_featured" class="form-check-label">
                            Feature as Daily Quote
                        </label>

                    </div>

                </div>

                <button type="submit" class="btn btn-primary">

                    <i class="fas fa-save me-2"></i>

                    <?= $editingQuote ? 'Update Quote' : 'Save Quote' ?>

                </button>

                <?php if ($editingQuote): ?>

                    <a href="<?= e(url('admin/quotes.php')) ?>"
                       class="btn btn-outline-secondary ms-2">
                        Cancel Editing
                    </a>

                <?php endif; ?>

            </form>

        </div>

    </div>

    <!-- SEARCH AND FILTER -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="<?= e(url('admin/quotes.php')) ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-md-5">

                        <label for="search" class="form-label">
                            Search Quotes
                        </label>

                        <input
                            type="search"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Search quote or author..."
                            value="<?= e($search) ?>"
                        >

                    </div>

                    <div class="col-md-3">

                        <label for="filter_category" class="form-label">
                            Category
                        </label>

                        <select
                            name="category_id"
                            id="filter_category"
                            class="form-select"
                        >

                            <option value="0">All Categories</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= $categoryFilter === (int) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <label for="filter_status" class="form-label">
                            Status
                        </label>

                        <select
                            name="status"
                            id="filter_status"
                            class="form-select"
                        >

                            <option value="">All</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i>
                            Filter
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- QUOTE LIST -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                Quote Library
                <span class="text-muted fw-normal small">
                    (<?= number_format($totalQuotes) ?>)
                </span>
            </h5>

        </div>

        <div class="card-body">

            <?php if (!empty($quotes)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>
                                <th>Quote</th>
                                <th>Category</th>
                                <th>Views</th>
                                <th>Status</th>
                                <th>Daily Quote</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($quotes as $quote): ?>

                                <tr>

                                    <td style="min-width: 250px;">

                                        <div class="fw-semibold">
                                            <?= e(mb_strimwidth($quote['quote_text'], 0, 130, '...')) ?>
                                        </div>

                                        <small class="text-muted">
                                            <?= e($quote['author'] ?: 'Unknown author') ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= e($quote['category_name'] ?? 'Uncategorized') ?>
                                    </td>

                                    <td>
                                        <?= number_format((int) $quote['views']) ?>
                                    </td>

                                    <td>

                                        <?php if ($quote['is_active']): ?>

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

                                        <?php if ($quote['is_daily_featured']): ?>

                                            <span class="badge bg-warning text-dark">
                                                Featured
                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted small">
                                                No
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="d-flex gap-2">

                                            <a
                                                href="<?= e(url('admin/quotes.php?edit=' . (int) $quote['id'])) ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit quote"
                                            >
                                                <i class="fas fa-pen"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                action="<?= e(url('admin/quotes.php')) ?>"
                                            >

                                                <?= csrfField() ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="quote_id"
                                                    value="<?= (int) $quote['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="<?= $quote['is_active'] ? 0 : 1 ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= $quote['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                    data-confirm="Are you sure you want to change this quote's status?"
                                                    title="Change status"
                                                >

                                                    <i class="fas <?= $quote['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->

                <?php if ($totalPages > 1): ?>

                    <nav class="mt-4" aria-label="Quote pagination">

                        <ul class="pagination justify-content-center flex-wrap">

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                    <a
                                        class="page-link"
                                        href="<?= e(url('admin/quotes.php?' . http_build_query([
                                            'search' => $search,
                                            'category_id' => $categoryFilter,
                                            'status' => $statusFilter,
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

                    <i class="fas fa-quote-right fs-1 text-muted mb-3"></i>

                    <h5>No Quotes Found</h5>

                    <p class="text-muted">
                        No quotes match your search or filter.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

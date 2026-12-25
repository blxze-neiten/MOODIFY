
<?php
/**
 * =========================================================
 * MOODIFY - QUOTE LIBRARY
 * File: quotes.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

$pageTitle = 'Explore Motivational Quotes';

// =========================================================
// FILTER VALUES
// =========================================================

$search = trim($_GET['search'] ?? '');
$moodId = filter_input(INPUT_GET, 'mood_id', FILTER_VALIDATE_INT);
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, (int) ($page ?: 1));

$perPage = 9;
$offset = ($page - 1) * $perPage;

// Prevent excessively long search queries
$search = mb_substr($search, 0, 100);

// Validate filter IDs
$moodId = $moodId && $moodId > 0 ? $moodId : null;
$categoryId = $categoryId && $categoryId > 0 ? $categoryId : null;

// =========================================================
// LOAD FILTER OPTIONS
// =========================================================

$moods = getMoods();
$categories = getCategories();

// Confirm that selected filters exist
if ($moodId && !getMoodById($moodId)) {
    $moodId = null;
}

if ($categoryId) {
    $validCategory = false;

    foreach ($categories as $category) {
        if ((int) $category['id'] === $categoryId) {
            $validCategory = true;
            break;
        }
    }

    if (!$validCategory) {
        $categoryId = null;
    }
}

// =========================================================
// BUILD QUOTE QUERY
// =========================================================

$where = ['q.is_active = 1'];

$params = [];

if ($search !== '') {
    $where[] = '(q.quote_text LIKE ? OR q.author LIKE ? OR q.source LIKE ?)';
    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($moodId) {
    $where[] = 'EXISTS (
        SELECT 1
        FROM quote_moods qm
        WHERE qm.quote_id = q.id
        AND qm.mood_id = ?
    )';

    $params[] = $moodId;
}

if ($categoryId) {
    $where[] = 'q.category_id = ?';
    $params[] = $categoryId;
}

$whereSql = implode(' AND ', $where);

// =========================================================
// COUNT MATCHING QUOTES
// =========================================================

$countSql = "
    SELECT COUNT(*)
    FROM quotes q
    WHERE {$whereSql}
";

$countStatement = $pdo->prepare($countSql);
$countStatement->execute($params);

$totalQuotes = (int) $countStatement->fetchColumn();

$totalPages = max(1, (int) ceil($totalQuotes / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// =========================================================
// FETCH QUOTES
// =========================================================

$sql = "
    SELECT
        q.*,
        c.name AS category_name
    FROM quotes q

    LEFT JOIN categories c
        ON c.id = q.category_id

    WHERE {$whereSql}

    ORDER BY
        q.is_daily_featured DESC,
        q.created_at DESC,
        q.id DESC

    LIMIT {$perPage}
    OFFSET {$offset}
";

$statement = $pdo->prepare($sql);
$statement->execute($params);

$quotes = $statement->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// PAGE HEADER
// =========================================================

require_once __DIR__ . '/includes/header.php';

?>

<?php showFlash(); ?>


<!-- =====================================================
     QUOTE LIBRARY HERO
===================================================== -->

<section class="page-hero-section">

    <div class="container text-center">

        <span class="section-subtitle">
            WORDS THAT INSPIRE
        </span>

        <h1>Explore Motivational Quotes</h1>

        <p>
            Discover words of wisdom, encouragement, hope,
            strength, and positivity for every moment.
        </p>

    </div>

</section>


<!-- =====================================================
     SEARCH AND FILTERS
===================================================== -->

<section class="section-padding">

    <div class="container">

        <div class="section-heading text-center">

            <h2>Find Your Inspiration</h2>

            <p>
                Search for quotes or narrow your results
                using the available filters.
            </p>

        </div>


        <div class="quote-filter-card">

            <form method="GET"
                  action="<?= e(url('quotes.php')) ?>">

                <div class="row g-3 align-items-end">

                    <!-- SEARCH -->

                    <div class="col-lg-4 col-md-12">

                        <label for="search" class="form-label">
                            Search Quotes
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>

                            <input
                                type="search"
                                name="search"
                                id="search"
                                class="form-control"
                                placeholder="Search words, authors..."
                                value="<?= e($search) ?>"
                                maxlength="100"
                            >

                        </div>

                    </div>


                    <!-- MOOD FILTER -->

                    <div class="col-lg-3 col-md-6">

                        <label for="mood_id" class="form-label">
                            Filter by Mood
                        </label>

                        <select
                            name="mood_id"
                            id="mood_id"
                            class="form-select"
                        >

                            <option value="">
                                All Moods
                            </option>

                            <?php foreach ($moods as $mood): ?>

                                <option
                                    value="<?= (int) $mood['id'] ?>"
                                    <?= (
                                        $moodId === (int) $mood['id']
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= e($mood['icon'] . ' ' . $mood['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- CATEGORY FILTER -->

                    <div class="col-lg-3 col-md-6">

                        <label for="category_id" class="form-label">
                            Filter by Category
                        </label>

                        <select
                            name="category_id"
                            id="category_id"
                            class="form-select"
                        >

                            <option value="">
                                All Categories
                            </option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= (
                                        $categoryId === (int) $category['id']
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= e($category['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- SEARCH BUTTON -->

                    <div class="col-lg-2 col-md-12">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            <i class="fas fa-filter me-2"></i>

                            Apply

                        </button>

                    </div>

                </div>

            </form>


            <!-- CLEAR FILTERS -->

            <?php if (
                $search !== '' ||
                $moodId ||
                $categoryId
            ): ?>

                <div class="mt-3">

                    <a href="<?= e(url('quotes.php')) ?>"
                       class="btn btn-sm btn-outline-secondary">

                        <i class="fas fa-times me-1"></i>

                        Clear All Filters

                    </a>

                </div>

            <?php endif; ?>

        </div>


        <!-- =================================================
             QUOTE RESULTS
        ================================================== -->

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-5 mb-4">

            <div>

                <h3 class="mb-1">
                    <?= (
                        $search !== '' ||
                        $moodId ||
                        $categoryId
                    ) ? 'Search Results' : 'All Quotes' ?>
                </h3>

                <p class="text-muted mb-0">

                    <?= number_format($totalQuotes) ?>

                    <?= $totalQuotes === 1 ? 'quote found' : 'quotes found' ?>

                </p>

            </div>

            <div class="text-muted small">

                Page <?= $page ?> of <?= $totalPages ?>

            </div>

        </div>


        <?php if (!empty($quotes)): ?>

            <div class="row g-4">

                <?php foreach ($quotes as $quote): ?>

                    <div class="col-md-6 col-lg-4">

                        <?php
                        $showCategory = true;
                        $showMoods = false;
                        $showFavorite = true;

                        include __DIR__ . '/includes/quote-card.php';
                        ?>

                    </div>

                <?php endforeach; ?>

            </div>


            <!-- =================================================
                 PAGINATION
            ================================================== -->

            <?php if ($totalPages > 1): ?>

                <nav aria-label="Quote pagination" class="mt-5">

                    <ul class="pagination justify-content-center flex-wrap">

                        <!-- PREVIOUS -->

                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= e(url('quotes.php?' . http_build_query([
                                    'search' => $search,
                                    'mood_id' => $moodId,
                                    'category_id' => $categoryId,
                                    'page' => max(1, $page - 1)
                                ]))) ?>"
                            >

                                <i class="fas fa-chevron-left"></i>

                                Previous

                            </a>

                        </li>


                        <!-- PAGE NUMBERS -->

                        <?php

                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);

                        for ($i = $startPage; $i <= $endPage; $i++):

                        ?>

                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">

                                <a
                                    class="page-link"
                                    href="<?= e(url('quotes.php?' . http_build_query([
                                        'search' => $search,
                                        'mood_id' => $moodId,
                                        'category_id' => $categoryId,
                                        'page' => $i
                                    ]))) ?>"
                                >

                                    <?= $i ?>

                                </a>

                            </li>

                        <?php endfor; ?>


                        <!-- NEXT -->

                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= e(url('quotes.php?' . http_build_query([
                                    'search' => $search,
                                    'mood_id' => $moodId,
                                    'category_id' => $categoryId,
                                    'page' => min($totalPages, $page + 1)
                                ]))) ?>"
                            >

                                Next

                                <i class="fas fa-chevron-right"></i>

                            </a>

                        </li>

                    </ul>

                </nav>

            <?php endif; ?>


        <?php else: ?>


            <!-- NO RESULTS -->

            <div class="empty-state text-center">

                <div class="empty-state-icon">

                    <i class="fas fa-search"></i>

                </div>

                <h3>No Quotes Found</h3>

                <p>
                    We couldn't find quotes matching your search.
                    Try another keyword or remove some filters.
                </p>

                <a href="<?= e(url('quotes.php')) ?>"
                   class="btn btn-primary">

                    <i class="fas fa-redo me-2"></i>

                    View All Quotes

                </a>

            </div>


        <?php endif; ?>

    </div>

</section>


<?php
require_once __DIR__ . '/includes/footer.php';
?>

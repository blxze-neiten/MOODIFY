
<?php
/**
 * =========================================================
 * MOODIFY - MY FAVOURITE QUOTES
 * File: favorites.php
 * =========================================================
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

// Only authenticated users can access favourites.
requireLogin();

$userId = currentUserId();

$pageTitle = 'My Favourite Quotes';

// Pagination settings.
$perPage = 9;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $perPage;

// Count the user's active favourite quotes.
$countStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM favorites f
    INNER JOIN quotes q ON q.id = f.quote_id
    WHERE f.user_id = ?
    AND q.is_active = 1
");

$countStatement->execute([$userId]);

$totalFavorites = (int) $countStatement->fetchColumn();

$totalPages = max(1, (int) ceil($totalFavorites / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Retrieve favourite quotes.
$favoritesStatement = $pdo->prepare("
    SELECT
        q.*,
        c.name AS category_name,
        f.created_at AS favorited_at

    FROM favorites f

    INNER JOIN quotes q
        ON q.id = f.quote_id

    LEFT JOIN categories c
        ON c.id = q.category_id

    WHERE f.user_id = ?
    AND q.is_active = 1

    ORDER BY f.created_at DESC

    LIMIT {$perPage} OFFSET {$offset}
");

$favoritesStatement->execute([$userId]);

$favorites = $favoritesStatement->fetchAll(PDO::FETCH_ASSOC);

// Load header.
require_once __DIR__ . '/includes/header.php';

showFlash();
?>

<section class="container py-5">

    <!-- PAGE HEADING -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <span class="text-uppercase small fw-bold text-muted">
                Your collection
            </span>

            <h1 class="fw-bold mb-2">
                <i class="fas fa-heart text-danger me-2"></i>
                My Favourite Quotes
            </h1>

            <p class="text-muted mb-0">
                Keep the words that inspire you close.
            </p>
        </div>

        <a href="<?= e(url('quotes.php')) ?>"
           class="btn btn-outline-primary">

            <i class="fas fa-search me-2"></i>
            Explore Quotes

        </a>

    </div>

    <!-- FAVOURITE STATISTICS -->
    <div class="row mb-4">

        <div class="col-md-4">

            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body d-flex align-items-center gap-3">

                    <div class="rounded-circle bg-danger bg-opacity-10 p-3">

                        <i class="fas fa-heart text-danger fa-lg"></i>

                    </div>

                    <div>

                        <h3 class="fw-bold mb-0">
                            <?= number_format($totalFavorites) ?>
                        </h3>

                        <small class="text-muted">
                            Saved Favourite Quotes
                        </small>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- FAVOURITE QUOTES -->
    <?php if (!empty($favorites)): ?>

        <div class="d-flex justify-content-between align-items-center mb-3">

            <h4 class="fw-bold mb-0">
                Your Collection
            </h4>

            <span class="text-muted small">
                Page <?= (int) $page ?> of <?= (int) $totalPages ?>
            </span>

        </div>

        <div class="row g-4">

            <?php foreach ($favorites as $quote): ?>

                <div class="col-md-6 col-lg-4">

                    <?php
                    $showCategory = true;
                    $showMoods = true;
                    $showFavorite = true;

                    require __DIR__ . '/includes/quote-card.php';
                    ?>

                    <div class="text-muted small mt-2">

                        <i class="far fa-clock me-1"></i>

                        Saved on
                        <?= e(formatDate($quote['favorited_at'])) ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>

            <nav class="mt-5" aria-label="Favourite quotes pagination">

                <ul class="pagination justify-content-center">

                    <!-- PREVIOUS -->
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                        <a class="page-link"
                           href="<?= e(url('favorites.php?page=' . max(1, $page - 1))) ?>">

                            <i class="fas fa-chevron-left me-1"></i>
                            Previous

                        </a>

                    </li>

                    <!-- PAGE NUMBERS -->
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                            <a class="page-link"
                               href="<?= e(url('favorites.php?page=' . $i)) ?>">

                                <?= $i ?>

                            </a>

                        </li>

                    <?php endfor; ?>

                    <!-- NEXT -->
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                        <a class="page-link"
                           href="<?= e(url('favorites.php?page=' . min($totalPages, $page + 1))) ?>">

                            Next
                            <i class="fas fa-chevron-right ms-1"></i>

                        </a>

                    </li>

                </ul>

            </nav>

        <?php endif; ?>

    <?php else: ?>

        <!-- EMPTY STATE -->
        <div class="card border-0 shadow-sm rounded-4 text-center py-5">

            <div class="card-body">

                <div class="mb-4">

                    <i class="far fa-heart text-muted"
                       style="font-size: 4rem;"></i>

                </div>

                <h3 class="fw-bold mb-3">
                    Your collection is empty
                </h3>

                <p class="text-muted mx-auto mb-4"
                   style="max-width: 480px;">

                    You haven't saved any favourite quotes yet.
                    Explore MOODIFY and save the words that speak
                    to your heart.

                </p>

                <a href="<?= e(url('quotes.php')) ?>"
                   class="btn btn-primary px-4">

                    <i class="fas fa-search me-2"></i>
                    Discover Inspirational Quotes

                </a>

            </div>

        </div>

    <?php endif; ?>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

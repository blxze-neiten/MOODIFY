
<?php
/**
 * =========================================================
 * MOODIFY - INDIVIDUAL QUOTE DETAILS
 * File: quote.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/quotes.php';
require_once __DIR__ . '/includes/flash.php';

// =========================================================
// GET QUOTE ID
// =========================================================

$quoteId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$quoteId || $quoteId < 1) {
    http_response_code(404);
    exit('Quote not found.');
}

// =========================================================
// LOAD QUOTE
// =========================================================

$quote = getQuoteById($quoteId);

if (!$quote || empty($quote['is_active'])) {
    http_response_code(404);
    exit('The requested quote could not be found.');
}

// Increase quote views
incrementQuoteViews($quoteId);

// =========================================================
// LOAD RELATED INFORMATION
// =========================================================

$quoteMoods = getQuoteMoods($quoteId);

$relatedQuotes = [];

if (!empty($quoteMoods)) {

    $relatedMoodIds = [];

    foreach ($quoteMoods as $mood) {
        $relatedMoodIds[] = (int) $mood['id'];
    }

    $relatedMoodIds = array_values(
        array_unique($relatedMoodIds)
    );

    if (!empty($relatedMoodIds)) {
        $relatedQuotes = getQuotesByMoods(
            $relatedMoodIds,
            4
        );
    }
}

// Remove current quote from related results
$relatedQuotes = array_filter(
    $relatedQuotes,
    function ($item) use ($quoteId) {
        return (int) $item['id'] !== (int) $quoteId;
    }
);

$relatedQuotes = array_slice(
    array_values($relatedQuotes),
    0,
    3
);

// Prepare page title
$pageTitle = 'Motivational Quote';

// Load header
require_once __DIR__ . '/includes/header.php';

?>

<?php showFlash(); ?>

<!-- =====================================================
     QUOTE DETAILS
===================================================== -->

<section class="page-hero-section">

    <div class="container text-center">

        <span class="section-subtitle">
            A MOMENT OF INSPIRATION
        </span>

        <h1>Words Worth Remembering</h1>

        <p>
            Take a moment to reflect on these words
            and what they mean to your journey.
        </p>

    </div>

</section>


<section class="section-padding">

    <div class="container">

        <div class="row justify-content-center">

            <div class="col-lg-9">

                <!-- MAIN QUOTE CARD -->

                <div class="quote-detail-card">

                    <div class="quote-detail-icon">
                        <i class="fas fa-quote-left"></i>
                    </div>

                    <!-- QUOTE TEXT -->

                    <blockquote class="quote-detail-text">

                        <?= e($quote['quote_text']) ?>

                    </blockquote>

                    <!-- AUTHOR -->

                    <div class="quote-detail-author">

                        <span class="author-line"></span>

                        <?= e($quote['author'] ?: 'Unknown Author') ?>

                    </div>

                    <!-- SOURCE -->

                    <?php if (!empty($quote['source'])): ?>

                        <p class="quote-source text-muted mt-2">

                            Source:
                            <?= e($quote['source']) ?>

                        </p>

                    <?php endif; ?>

                    <!-- CATEGORY -->

                    <?php if (!empty($quote['category_name'])): ?>

                        <div class="mt-4">

                            <span class="quote-category-badge">

                                <i class="fas fa-tag me-1"></i>

                                <?= e($quote['category_name']) ?>

                            </span>

                        </div>

                    <?php endif; ?>

                    <!-- RELATED MOODS -->

                    <?php if (!empty($quoteMoods)): ?>

                        <div class="quote-detail-moods mt-4">

                            <h6>
                                <i class="fas fa-heart me-2"></i>
                                Related Moods
                            </h6>

                            <div class="d-flex flex-wrap justify-content-center gap-2">

                                <?php foreach ($quoteMoods as $mood): ?>

                                    <a
                                        href="<?= e(url('mood.php?mood=' . urlencode($mood['slug']))) ?>"
                                        class="badge text-decoration-none"
                                    >

                                        <?= e($mood['icon'] ?: '💜') ?>

                                        <?= e($mood['name']) ?>

                                    </a>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                    <!-- ACTION BUTTONS -->

                    <div class="quote-detail-actions mt-5">

                        <?php if (isLoggedIn()): ?>

                            <?php
                            $favorite = isQuoteFavorited(
                                currentUserId(),
                                $quoteId
                            );
                            ?>

                            <button
                                type="button"
                                class="btn <?= $favorite ? 'btn-danger' : 'btn-outline-danger' ?> quote-favorite-btn"
                                data-quote-id="<?= (int) $quoteId ?>"
                                aria-label="Toggle favorite"
                            >

                                <i class="<?= $favorite ? 'fas' : 'far' ?> fa-heart me-2"></i>

                                <?= $favorite ? 'Remove Favorite' : 'Add to Favorites' ?>

                            </button>

                        <?php else: ?>

                            <a
                                href="<?= e(url('login.php')) ?>"
                                class="btn btn-outline-danger"
                            >

                                <i class="far fa-heart me-2"></i>

                                Login to Save

                            </a>

                        <?php endif; ?>

                        <!-- COPY -->

                        <button
                            type="button"
                            class="btn btn-outline-primary copy-quote-btn"
                            data-copy-text="<?= e($quote['quote_text'] . ' — ' . ($quote['author'] ?: 'Unknown Author')) ?>"
                        >

                            <i class="fas fa-copy me-2"></i>

                            Copy Quote

                        </button>

                        <!-- WHATSAPP SHARE -->

                        <a
                            href="https://wa.me/?text=<?= rawurlencode($quote['quote_text'] . ' — ' . ($quote['author'] ?: 'Unknown Author') . ' | ' . url('quote.php?id=' . $quoteId)) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-success"
                        >

                            <i class="fab fa-whatsapp me-2"></i>

                            Share on WhatsApp

                        </a>

                    </div>

                    <!-- QUOTE STATISTICS -->

                    <div class="quote-detail-meta mt-4">

                        <span>

                            <i class="fas fa-eye me-1"></i>

                            <?= number_format((int) ($quote['views'] ?? 0)) ?>

                            views

                        </span>

                    </div>

                </div>

                <!-- BACK TO QUOTES -->

                <div class="text-center mt-4">

                    <a
                        href="<?= e(url('quotes.php')) ?>"
                        class="btn btn-outline-primary"
                    >

                        <i class="fas fa-arrow-left me-2"></i>

                        Back to Quote Library

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =====================================================
     RELATED QUOTES
===================================================== -->

<?php if (!empty($relatedQuotes)): ?>

    <section class="featured-quotes-section section-padding">

        <div class="container">

            <div class="section-heading text-center">

                <span class="section-subtitle">
                    KEEP THE INSPIRATION GOING
                </span>

                <h2>You May Also Like</h2>

                <p>
                    Explore more quotes connected to similar moods.
                </p>

            </div>

            <div class="row g-4">

                <?php foreach ($relatedQuotes as $relatedQuote): ?>

                    <div class="col-md-6 col-lg-4">

                        <?php
                        $quote = $relatedQuote;

                        $showCategory = true;
                        $showMoods = false;
                        $showFavorite = true;

                        include __DIR__ . '/includes/quote-card.php';
                        ?>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

<?php endif; ?>


<?php
require_once __DIR__ . '/includes/footer.php';
?>


<?php
/**
 * =========================================================
 * MOODIFY - REUSABLE QUOTE CARD
 * File: includes/quote-card.php
 * =========================================================
 */

require_once __DIR__ . '/quotes.php';

// Validate the supplied quote.
if (!isset($quote) || !is_array($quote)) {
    return;
}

$quoteId = (int) ($quote['id'] ?? 0);
$quoteText = (string) ($quote['quote_text'] ?? '');
$quoteAuthor = (string) ($quote['author'] ?? 'Unknown Author');

$categoryName = (string) ($quote['category_name'] ?? '');

$showCategory = $showCategory ?? true;
$showMoods = $showMoods ?? false;
$showFavorite = $showFavorite ?? true;

// Do not display an empty quote.
if ($quoteId <= 0 || trim($quoteText) === '') {
    return;
}

// Check whether the current user has favourited this quote.
$isQuoteFavorite = false;

if (isLoggedIn() && $showFavorite) {
    $isQuoteFavorite = isQuoteFavorited(
        currentUserId(),
        $quoteId
    );
}

// Retrieve associated moods when requested.
$quoteMoodsList = [];

if ($showMoods) {
    $quoteMoodsList = getQuoteMoods($quoteId);
}

// Prepare sharing content.
$shareText = $quoteText . ' — ' . $quoteAuthor;
$shareUrl = url('quote.php?id=' . $quoteId);

$whatsappUrl = 'https://wa.me/?text=' . rawurlencode(
    $shareText . ' ' . $shareUrl
);
?>

<article class="quote-card" data-quote-id="<?= e($quoteId) ?>">

    <div class="quote-card-top">

        <span class="quote-decoration">
            <i class="fa-solid fa-quote-left"></i>
        </span>

        <?php if ($showFavorite && isLoggedIn()): ?>

            <button
                type="button"
                class="quote-favorite-btn <?= $isQuoteFavorite ? 'is-favorite' : '' ?>"
                data-quote-id="<?= e($quoteId) ?>"
                aria-label="<?= $isQuoteFavorite ? 'Remove from favourites' : 'Add to favourites' ?>"
                aria-pressed="<?= $isQuoteFavorite ? 'true' : 'false' ?>"
                title="<?= $isQuoteFavorite ? 'Remove from favourites' : 'Add to favourites' ?>"
            >
                <i class="<?= $isQuoteFavorite ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>

        <?php endif; ?>

    </div>

    <blockquote class="quote-text">
        <?= e($quoteText) ?>
    </blockquote>

    <div class="quote-author">

        <span class="author-divider"></span>

        <span><?= e($quoteAuthor) ?></span>

    </div>

    <?php if ($showCategory && $categoryName !== ''): ?>

        <div class="quote-category">
            <i class="fa-solid fa-layer-group"></i>
            <?= e($categoryName) ?>
        </div>

    <?php endif; ?>

    <?php if ($showMoods && !empty($quoteMoodsList)): ?>

        <div class="quote-moods">

            <?php foreach ($quoteMoodsList as $mood): ?>

                <span class="quote-mood-tag">
                    <?= e($mood['icon'] ?? '😊') ?>
                    <?= e($mood['name'] ?? 'Mood') ?>
                </span>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="quote-card-footer">

        <a
            href="<?= e(url('quote.php?id=' . $quoteId)) ?>"
            class="quote-read-more"
        >
            Read More
            <i class="fa-solid fa-arrow-right"></i>
        </a>

        <div class="quote-share-actions">

            <a
                href="<?= e($whatsappUrl) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="quote-share-btn whatsapp-share"
                aria-label="Share quote on WhatsApp"
                title="Share on WhatsApp"
            >
                <i class="fa-brands fa-whatsapp"></i>
            </a>

            <button
                type="button"
                class="quote-share-btn copy-quote-btn"
                data-copy-text="<?= e($shareText . ' ' . $shareUrl) ?>"
                aria-label="Copy quote"
                title="Copy quote"
            >
                <i class="fa-regular fa-copy"></i>
            </button>

        </div>

    </div>

</article>


<?php
/**
 * =========================================================
 * MOODIFY - MOOD SELECTION AND RECOMMENDATIONS
 * File: mood.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

$pageTitle = 'How Are You Feeling Today?';

$error = '';
$selectedMood = null;
$recommendedQuotes = [];

// Retrieve all active moods.
$moods = getMoods();

// Organize moods into display categories.
// These are presentation categories, not database records.
$moodCategories = [
    'Happy & Positive' => [
        'happy', 'excited', 'loved', 'grateful', 'blessed',
        'hopeful', 'peaceful', 'confident', 'optimistic', 'appreciated'
    ],

    'Sad & Emotional' => [
        'sad', 'heartbroken', 'lonely', 'crying', 'empty',
        'depressed', 'disappointed', 'hurt', 'sensitive', 'regretful'
    ],

    'Emo & Dark Moods' => [
        'emo', 'broken', 'emotionally-numb', 'emotionless',
        'detached', 'lost', 'misunderstood', 'dark-thoughts',
        'overthinking', 'abandoned'
    ],

    'Love & Relationships' => [
        'in-love', 'crushing', 'missing-someone', 'betrayed',
        'rejected', 'romantic', 'healing-from-love', 'unloved',
        'nostalgic', 'attached'
    ],

    'Focus & Ambition' => [
        'focused', 'motivated', 'ambitious', 'studious',
        'disciplined', 'determined', 'productive', 'creative',
        'growing', 'unstoppable'
    ],

    'Stress & Difficult Emotions' => [
        'anxious', 'angry', 'overwhelmed', 'stressed',
        'frustrated', 'afraid', 'worried', 'confused',
        'insecure', 'burnt-out'
    ],

    'Self-Discovery & Healing' => [
        'healing', 'finding-myself', 'reflective', 'forgiving',
        'starting-over', 'transforming', 'calm', 'letting-go',
        'becoming-better', 'self-loving'
    ],

    'Everyday Moods' => [
        'tired', 'sleepy', 'neutral', 'curious', 'chill',
        'playful', 'quiet', 'drained', 'weird', 'unmotivated'
    ]
];

// Group the actual database records.
$groupedMoods = [];
$categorizedSlugs = [];

foreach ($moodCategories as $categoryName => $slugs) {
    $groupedMoods[$categoryName] = [];

    foreach ($slugs as $slug) {
        $categorizedSlugs[$slug] = true;
    }
}

// Put each database mood into its category.
foreach ($moods as $mood) {
    $slug = (string) ($mood['slug'] ?? '');

    $assigned = false;

    foreach ($moodCategories as $categoryName => $slugs) {
        if (in_array($slug, $slugs, true)) {
            $groupedMoods[$categoryName][] = $mood;
            $assigned = true;
            break;
        }
    }

    // Preserve any future moods that do not have a category yet.
    if (!$assigned) {
        $groupedMoods['More Moods'][] = $mood;
    }
}

// Get mood selected through URL.
$moodSlug = trim($_GET['mood'] ?? '');

if ($moodSlug !== '') {
    $selectedMood = getMoodBySlug($moodSlug);
}

// Process mood selection.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        $error = 'Your session has expired. Please refresh the page and try again.';

    } else {

        $moodId = filter_input(INPUT_POST, 'mood_id', FILTER_VALIDATE_INT);
        $notes = trim($_POST['notes'] ?? '');

        if (!$moodId) {

            $error = 'Please select a valid mood.';

        } elseif (strlen($notes) > 1000) {

            $error = 'Your reflection cannot exceed 1000 characters.';

        } else {

            $selectedMood = getMoodById($moodId);

            if (!$selectedMood) {

                $error = 'The selected mood is unavailable.';

            } elseif (isLoggedIn()) {

                $result = recordMood(
                    currentUserId(),
                    $moodId,
                    $notes
                );

                if ($result) {

                    setFlash(
                        'success',
                        'Your mood has been recorded. Here are some quotes for you.'
                    );

                    redirect(
                        url('mood.php?mood=' . urlencode($selectedMood['slug']))
                    );

                } else {

                    $error = 'We could not save your mood. Please try again.';
                }

            } else {

                // Visitors can explore without saving mood history.
                $recommendedQuotes = getQuotesByMood($moodId, 12);
            }
        }
    }
}

// Load recommendations for a selected mood.
if ($selectedMood && empty($recommendedQuotes)) {

    $recommendedQuotes = getQuotesByMood(
        (int) $selectedMood['id'],
        12
    );
}

require_once __DIR__ . '/includes/header.php';

?>

<?php showFlash(); ?>


<!-- =====================================================
     MOOD PAGE HERO
===================================================== -->

<section class="page-hero-section">

    <div class="container text-center">

        <span class="section-subtitle">
            YOUR FEELINGS MATTER
        </span>

        <h1>How are you feeling today?</h1>

        <p>
            Every emotion tells a story. Choose the mood that
            describes how you feel, and discover words that
            might help you through the moment.
        </p>

    </div>

</section>


<!-- =====================================================
     MOOD SELECTION
===================================================== -->

<section class="mood-section section-padding">

    <div class="container">

        <div class="section-heading text-center">

            <h2>Explore Your Emotions</h2>

            <p>
                From happiness and love to heartbreak, ambition
                and healing, there is room for every emotion here.
            </p>

            <p class="text-muted">
                <?= count($moods) ?> moods available
            </p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i class="fas fa-exclamation-circle me-2"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <form method="POST"
              action="<?= e(url('mood.php')) ?>"
              id="moodForm">

            <?= csrfField() ?>


            <!-- MOOD SEARCH -->

            <div class="row justify-content-center mb-4">

                <div class="col-lg-7">

                    <label for="moodSearch" class="form-label">
                        Find a mood
                    </label>

                    <div class="input-group">

                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>

                        <input
                            type="search"
                            id="moodSearch"
                            class="form-control"
                            placeholder="Search happy, heartbroken, focused, emotionless..."
                            autocomplete="off"
                        >

                    </div>

                    <small class="text-muted">
                        Search by mood name or description.
                    </small>

                </div>

            </div>


            <!-- MOOD CARDS -->

            <?php foreach ($groupedMoods as $categoryName => $categoryMoods): ?>

                <?php if (!empty($categoryMoods)): ?>

                    <div class="mood-category-group mb-5">

                        <div class="section-heading mb-3">

                            <h3>
                                <?= e($categoryName) ?>
                            </h3>

                            <p class="text-muted">
                                Explore moods in this category.
                            </p>

                        </div>


                        <div class="row g-3 mood-grid">

                            <?php foreach ($categoryMoods as $mood): ?>

                                <?php
                                $isSelected = (
                                    $selectedMood &&
                                    (int) $selectedMood['id'] === (int) $mood['id']
                                );

                                $moodDescription = $mood['description']
                                    ?: 'Explore quotes for this mood.';
                                ?>

                                <div
                                    class="col-6 col-md-4 col-lg-3 mood-item"
                                    data-mood-search="<?= e(strtolower(
                                        $mood['name'] . ' ' . $moodDescription
                                    )) ?>"
                                >

                                    <label
                                        class="mood-card mood-select-card <?= $isSelected ? 'selected' : '' ?>"
                                        style="--mood-color: <?= e($mood['color'] ?: '#8B5CF6') ?>;"
                                    >

                                        <input
                                            type="radio"
                                            name="mood_id"
                                            value="<?= (int) $mood['id'] ?>"
                                            class="mood-radio"
                                            <?= $isSelected ? 'checked' : '' ?>
                                            required
                                        >

                                        <div class="mood-icon">
                                            <?= e($mood['icon'] ?: '💜') ?>
                                        </div>

                                        <h5>
                                            <?= e($mood['name']) ?>
                                        </h5>

                                        <p>
                                            <?= e($moodDescription) ?>
                                        </p>

                                        <span class="mood-card-link">
                                            Select Mood
                                            <i class="fas fa-arrow-right ms-1"></i>
                                        </span>

                                    </label>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endif; ?>

            <?php endforeach; ?>


            <div id="noMoodResults"
                 class="alert alert-info text-center"
                 style="display: none;">

                <i class="fas fa-search me-2"></i>

                No moods match your search. Try another word.

            </div>


            <!-- OPTIONAL REFLECTION -->

            <div class="row justify-content-center mt-4">

                <div class="col-lg-8">

                    <?php if (isLoggedIn()): ?>

                        <div class="mb-3">

                            <label for="notes" class="form-label">

                                <i class="fas fa-pen me-2"></i>

                                Would you like to share more about how you feel?

                                <span class="text-muted">(Optional)</span>

                            </label>

                            <textarea
                                name="notes"
                                id="notes"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Write a little reflection about your day..."
                            ></textarea>

                            <small class="form-text text-muted">
                                Your reflection will be saved in your private mood history.
                            </small>

                        </div>

                    <?php endif; ?>


                    <div class="text-center">

                        <button
                            type="submit"
                            class="btn btn-primary btn-lg"
                        >

                            <i class="fas fa-heart me-2"></i>

                            Find Quotes for My Mood

                        </button>

                    </div>

                </div>

            </div>

        </form>

    </div>

</section>


<!-- =====================================================
     MOOD RECOMMENDATIONS
===================================================== -->

<?php if ($selectedMood): ?>

    <section class="featured-quotes-section section-padding">

        <div class="container">

            <div class="section-heading text-center">

                <span class="section-subtitle">
                    SELECTED MOOD
                </span>

                <h2>
                    <?= e($selectedMood['icon'] ?: '💜') ?>
                    Quotes for <?= e($selectedMood['name']) ?>
                </h2>

                <p>
                    Here are some words selected to connect
                    with how you are feeling.
                </p>

            </div>


            <?php if (!empty($recommendedQuotes)): ?>

                <div class="row g-4">

                    <?php foreach ($recommendedQuotes as $quote): ?>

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

            <?php else: ?>

                <div class="alert alert-info text-center">

                    <i class="fas fa-info-circle me-2"></i>

                    We do not have quotes for this mood yet.
                    Please explore other moods.

                </div>

            <?php endif; ?>


            <div class="text-center mt-5">

                <a href="<?= e(url('quotes.php')) ?>"
                   class="btn btn-outline-primary">

                    Explore All Quotes

                    <i class="fas fa-arrow-right ms-2"></i>

                </a>

            </div>

        </div>

    </section>

<?php endif; ?>


<!-- =====================================================
     SUPPORTIVE MESSAGE
===================================================== -->

<section class="why-moodify-section section-padding">

    <div class="container">

        <div class="text-center">

            <div class="feature-icon mx-auto mb-3">
                <i class="fas fa-heart"></i>
            </div>

            <h2>Whatever you're feeling, it is okay.</h2>

            <p class="mx-auto" style="max-width: 700px;">

                You do not have to feel positive all the time.
                Give yourself room to grow, rest, learn, and heal.
                Take things one step at a time.

            </p>

            <?php if (isLoggedIn()): ?>

                <a href="<?= e(url('mood-history.php')) ?>"
                   class="btn btn-primary mt-3">

                    <i class="fas fa-history me-2"></i>

                    View My Mood History

                </a>

            <?php else: ?>

                <a href="<?= e(url('register.php')) ?>"
                   class="btn btn-primary mt-3">

                    <i class="fas fa-user-plus me-2"></i>

                    Create an Account

                </a>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =====================================================
     MOOD SEARCH JAVASCRIPT
===================================================== -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('moodSearch');
    const moodItems = document.querySelectorAll('.mood-item');
    const categoryGroups = document.querySelectorAll('.mood-category-group');
    const noResults = document.getElementById('noMoodResults');

    if (!searchInput) {
        return;
    }

    searchInput.addEventListener('input', function () {

        const searchTerm = this.value.trim().toLowerCase();

        let visibleCount = 0;

        moodItems.forEach(function (item) {

            const searchableText = item.dataset.moodSearch || '';

            const matches = searchableText.includes(searchTerm);

            item.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount++;
            }

        });

        categoryGroups.forEach(function (group) {

            const visibleItems = group.querySelectorAll(
                '.mood-item:not([style*="display: none"])'
            );

            group.style.display = visibleItems.length > 0 ? '' : 'none';

        });

        noResults.style.display = visibleCount === 0 ? 'block' : 'none';

    });

    // Highlight the selected mood when a user clicks a card.
    document.querySelectorAll('.mood-radio').forEach(function (radio) {

        radio.addEventListener('change', function () {

            document.querySelectorAll('.mood-select-card').forEach(function (card) {
                card.classList.remove('selected');
            });

            this.closest('.mood-select-card').classList.add('selected');

        });

    });

});
</script>


<?php
require_once __DIR__ . '/includes/footer.php';
?>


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

// Get all active moods
$moods = getMoods();

// Get mood selected through URL
$moodSlug = trim($_GET['mood'] ?? '');

if ($moodSlug !== '') {
    $selectedMood = getMoodBySlug($moodSlug);
}

// Process mood selection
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

                // Visitors can explore recommendations without saving history.
                $recommendedQuotes = getQuotesByMood($moodId, 12);
            }
        }
    }
}


// Load recommendations for a mood selected through the URL.
if ($selectedMood && empty($recommendedQuotes)) {

    $recommendedQuotes = getQuotesByMood(
        (int) $selectedMood['id'],
        12
    );
}


// Load page header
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

        <h1>
            How are you feeling today?
        </h1>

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

            <h2>Choose Your Mood</h2>

            <p>
                There is no right or wrong feeling.
                Choose what best describes your current state.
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


            <!-- Mood cards -->

            <div class="row g-3 mood-grid">

                <?php foreach ($moods as $mood): ?>

                    <div class="col-6 col-md-4 col-lg-3">

                        <label
                            class="mood-card mood-select-card
                            <?= (
                                $selectedMood &&
                                (int) $selectedMood['id'] === (int) $mood['id']
                            ) ? 'selected' : '' ?>"
                        >

                            <input
                                type="radio"
                                name="mood_id"
                                value="<?= (int) $mood['id'] ?>"
                                class="mood-radio"
                                <?= (
                                    $selectedMood &&
                                    (int) $selectedMood['id'] === (int) $mood['id']
                                ) ? 'checked' : '' ?>
                                required
                            >

                            <div class="mood-icon">

                                <?= e($mood['icon'] ?: '💜') ?>

                            </div>

                            <h5>
                                <?= e($mood['name']) ?>
                            </h5>

                            <p>
                                <?= e($mood['description'] ?: 'Explore quotes for this mood.') ?>
                            </p>

                            <span class="mood-card-link">
                                Select Mood
                                <i class="fas fa-arrow-right ms-1"></i>
                            </span>

                        </label>

                    </div>

                <?php endforeach; ?>

            </div>


            <!-- Optional reflection -->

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


<?php
require_once __DIR__ . '/includes/footer.php';
?>

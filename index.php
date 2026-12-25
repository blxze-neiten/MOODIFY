
<?php
/**
 * =========================================================
 * MOODIFY - HOMEPAGE
 * File: index.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

// Page information
$pageTitle = 'Your Daily Dose of Inspiration';

// Load homepage data
$dailyQuote = getDailyQuote();
$moods = getMoods();
$featuredQuotes = getFeaturedQuotes(6);

// Load header
require_once __DIR__ . '/includes/header.php';
?>

<?php showFlash(); ?>

<!-- =====================================================
     HERO SECTION
===================================================== -->

<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">

            <div class="col-lg-7">
                <span class="hero-badge">
                    <i class="fas fa-sun"></i>
                    YOUR DAILY DOSE OF INSPIRATION
                </span>

                <h1 class="hero-title mt-3">
                    Every day is a new chance to
                    <span>become better.</span>
                </h1>

                <p class="hero-description">
                    Your feelings matter. Your journey matters.
                    Discover meaningful quotes, find motivation,
                    and take a positive step forward every day.
                </p>

                <div class="hero-actions">

                    <a href="<?= e(url('mood.php')) ?>"
                       class="btn btn-primary btn-lg">
                        <i class="fas fa-heart me-2"></i>
                        Explore Your Mood
                    </a>

                    <a href="<?= e(url('quotes.php')) ?>"
                       class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-book-open me-2"></i>
                        Explore Quotes
                    </a>

                </div>

                <div class="hero-small-text mt-4">
                    <i class="fas fa-check-circle me-2"></i>
                    A little inspiration can make a big difference.
                </div>
            </div>

            <div class="col-lg-5 mt-5 mt-lg-0">
                <div class="hero-visual">
                    <div class="hero-icon-circle">
                        <i class="fas fa-brain"></i>
                    </div>

                    <div class="hero-floating-card">
                        <i class="fas fa-heart text-danger"></i>
                        <span>Your feelings matter.</span>
                    </div>

                    <div class="hero-floating-card second">
                        <i class="fas fa-star text-warning"></i>
                        <span>Keep believing in yourself.</span>
                    </div>

                    <div class="hero-decoration">
                        <i class="fas fa-sparkles"></i>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- =====================================================
     DAILY QUOTE SECTION
===================================================== -->

<section class="daily-quote-section section-padding">
    <div class="container">

        <div class="section-heading text-center">
            <span class="section-subtitle">
                A FRESH DOSE OF INSPIRATION
            </span>

            <h2>Today's Motivation</h2>

            <p>
                A reminder to help you approach today with hope
                and a positive mindset.
            </p>
        </div>

        <?php if ($dailyQuote): ?>

            <div class="daily-quote-box">

                <div class="daily-quote-icon">
                    <i class="fas fa-quote-left"></i>
                </div>

                <div class="daily-quote-content">

                    <p class="daily-quote-text">
                        <?= e($dailyQuote['quote_text']) ?>
                    </p>

                    <div class="daily-quote-author">
                        <span class="author-line"></span>

                        <?= e($dailyQuote['author'] ?: 'Unknown Author') ?>
                    </div>

                    <?php if (!empty($dailyQuote['category_name'])): ?>
                        <span class="quote-category-badge">
                            <?= e($dailyQuote['category_name']) ?>
                        </span>
                    <?php endif; ?>

                    <div class="daily-quote-actions mt-4">

                        <button
                            type="button"
                            class="btn btn-primary copy-quote-btn"
                            data-copy-text="<?= e($dailyQuote['quote_text'] . ' — ' . ($dailyQuote['author'] ?: 'Unknown Author')) ?>"
                        >
                            <i class="fas fa-copy me-2"></i>
                            Copy Quote
                        </button>

                        <a
                            href="https://wa.me/?text=<?= rawurlencode($dailyQuote['quote_text'] . ' — ' . ($dailyQuote['author'] ?: 'Unknown Author')) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-success"
                        >
                            <i class="fab fa-whatsapp me-2"></i>
                            Share
                        </a>

                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="alert alert-info text-center">
                Today's motivational quote is currently unavailable.
                Please check back later.
            </div>

        <?php endif; ?>

    </div>
</section>


<!-- =====================================================
     MOOD SELECTION SECTION
===================================================== -->

<section class="mood-section section-padding">
    <div class="container">

        <div class="section-heading text-center">

            <span class="section-subtitle">
                YOUR EMOTIONS MATTER
            </span>

            <h2>How are you feeling today?</h2>

            <p>
                Select the mood that best describes how you feel.
                MOODIFY will help you discover quotes that connect
                with your emotions.
            </p>

        </div>

        <div class="row g-3 mood-grid">

            <?php if (!empty($moods)): ?>

                <?php foreach ($moods as $mood): ?>

                    <div class="col-6 col-md-4 col-lg-3">

                        <a
                            href="<?= e(url('mood.php?mood=' . urlencode($mood['slug']))) ?>"
                            class="mood-card"
                        >

                            <div class="mood-icon">
                                <?= e($mood['icon'] ?: '💜') ?>
                            </div>

                            <h5>
                                <?= e($mood['name']) ?>
                            </h5>

                            <?php if (!empty($mood['description'])): ?>

                                <p>
                                    <?= e($mood['description']) ?>
                                </p>

                            <?php else: ?>

                                <p>
                                    Explore quotes for this mood.
                                </p>

                            <?php endif; ?>

                            <span class="mood-card-link">
                                Explore
                                <i class="fas fa-arrow-right ms-1"></i>
                            </span>

                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No moods are currently available.
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <div class="text-center mt-4">

            <a href="<?= e(url('mood.php')) ?>"
               class="btn btn-outline-primary">
                Explore All Moods
                <i class="fas fa-arrow-right ms-2"></i>
            </a>

        </div>

    </div>
</section>


<!-- =====================================================
     FEATURED QUOTES SECTION
===================================================== -->

<section class="featured-quotes-section section-padding">
    <div class="container">

        <div class="section-heading text-center">

            <span class="section-subtitle">
                WORDS THAT INSPIRE
            </span>

            <h2>Featured Quotes</h2>

            <p>
                Discover words of wisdom, encouragement,
                strength, and positivity.
            </p>

        </div>

        <div class="row g-4">

            <?php if (!empty($featuredQuotes)): ?>

                <?php foreach ($featuredQuotes as $quote): ?>

                    <div class="col-md-6 col-lg-4">

                        <?php
                        $showCategory = true;
                        $showMoods = false;
                        $showFavorite = true;

                        include __DIR__ . '/includes/quote-card.php';
                        ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">

                    <div class="alert alert-info text-center">
                        No featured quotes are available right now.
                    </div>

                </div>

            <?php endif; ?>

        </div>

        <div class="text-center mt-5">

            <a href="<?= e(url('quotes.php')) ?>"
               class="btn btn-primary">
                Discover More Quotes
                <i class="fas fa-arrow-right ms-2"></i>
            </a>

        </div>

    </div>
</section>


<!-- =====================================================
     WHY MOODIFY SECTION
===================================================== -->

<section class="why-moodify-section section-padding">
    <div class="container">

        <div class="section-heading text-center">

            <span class="section-subtitle">
                MORE THAN JUST QUOTES
            </span>

            <h2>Why Choose MOODIFY?</h2>

            <p>
                Small moments of inspiration can help you
                build a healthier and more positive mindset.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-3">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>

                    <h5>Daily Motivation</h5>

                    <p>
                        Discover a fresh motivational quote
                        every day to inspire your journey.
                    </p>

                </div>

            </div>

            <div class="col-md-6 col-lg-3">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-heart"></i>
                    </div>

                    <h5>Mood-Based Quotes</h5>

                    <p>
                        Find meaningful quotes based on
                        your current feelings and emotions.
                    </p>

                </div>

            </div>

            <div class="col-md-6 col-lg-3">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-bookmark"></i>
                    </div>

                    <h5>Save Your Favourites</h5>

                    <p>
                        Keep the quotes you love and revisit
                        them whenever you need encouragement.
                    </p>

                </div>

            </div>

            <div class="col-md-6 col-lg-3">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>

                    <h5>Track Your Journey</h5>

                    <p>
                        Reflect on your moods and monitor
                        your personal motivation journey.
                    </p>

                </div>

            </div>

        </div>

    </div>
</section>


<!-- =====================================================
     CALL TO ACTION SECTION
===================================================== -->

<section class="cta-section section-padding">
    <div class="container">

        <div class="cta-content text-center">

            <div class="cta-icon">
                <i class="fas fa-seedling"></i>
            </div>

            <h2>
                Your journey to a better mindset starts here.
            </h2>

            <p>
                Create your free account and make MOODIFY
                part of your daily routine.
            </p>

            <?php if (!isLoggedIn()): ?>

                <a href="<?= e(url('register.php')) ?>"
                   class="btn btn-light btn-lg">

                    <i class="fas fa-user-plus me-2"></i>
                    Get Started Today

                </a>

            <?php else: ?>

                <a href="<?= e(url('dashboard.php')) ?>"
                   class="btn btn-light btn-lg">

                    <i class="fas fa-tachometer-alt me-2"></i>
                    Visit Your Dashboard

                </a>

            <?php endif; ?>

        </div>

    </div>
</section>


<?php
// Load footer
require_once __DIR__ . '/includes/footer.php';
?>

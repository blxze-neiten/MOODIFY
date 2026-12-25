
<?php
/**
 * =========================================================
 * MOODIFY - USER DASHBOARD
 * File: dashboard.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

// Only logged-in users can access this page.
requireLogin();

$userId = currentUserId();
$user = currentUser();

$pageTitle = 'My Dashboard';

// ---------------------------------------------------------
// USER INFORMATION
// ---------------------------------------------------------

$firstName = 'Friend';

if (!empty($user['full_name'])) {
    $nameParts = explode(' ', trim($user['full_name']));
    $firstName = $nameParts[0];
} elseif (!empty($user['username'])) {
    $firstName = $user['username'];
}

// ---------------------------------------------------------
// DAILY QUOTE
// ---------------------------------------------------------

$dailyQuote = getDailyQuote();

// ---------------------------------------------------------
// MOOD STATISTICS
// ---------------------------------------------------------

$statsStatement = $pdo->prepare("
    SELECT
        COUNT(*) AS total_checkins,
        COUNT(DISTINCT mood_id) AS different_moods
    FROM mood_history
    WHERE user_id = ?
");

$statsStatement->execute([$userId]);

$moodStats = $statsStatement->fetch(PDO::FETCH_ASSOC);

// ---------------------------------------------------------
// FAVOURITE STATISTICS
// ---------------------------------------------------------

$favouriteCountStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM favorites f
    INNER JOIN quotes q ON q.id = f.quote_id
    WHERE f.user_id = ?
    AND q.is_active = 1
");

$favouriteCountStatement->execute([$userId]);

$favouriteCount = (int) $favouriteCountStatement->fetchColumn();

// ---------------------------------------------------------
// MOOD STREAKS
// ---------------------------------------------------------

$currentStreak = getCurrentStreak($userId);
$longestStreak = getLongestStreak($userId);

// ---------------------------------------------------------
// LATEST MOOD
// ---------------------------------------------------------

$latestMood = getLatestMood($userId);

// ---------------------------------------------------------
// MOST SELECTED MOODS
// ---------------------------------------------------------

$mostSelectedMoods = getMostSelectedMoods($userId, 4);

// ---------------------------------------------------------
// RECENT MOOD HISTORY
// ---------------------------------------------------------

$recentMoodStatement = $pdo->prepare("
    SELECT
        mh.id,
        mh.notes,
        mh.recorded_at,
        m.name AS mood_name,
        m.icon AS mood_icon,
        m.color AS mood_color

    FROM mood_history mh

    INNER JOIN moods m
        ON m.id = mh.mood_id

    WHERE mh.user_id = ?

    ORDER BY mh.recorded_at DESC

    LIMIT 5
");

$recentMoodStatement->execute([$userId]);

$recentMoods = $recentMoodStatement->fetchAll(PDO::FETCH_ASSOC);

// ---------------------------------------------------------
// RECENT FAVOURITE QUOTES
// ---------------------------------------------------------

$favouriteStatement = $pdo->prepare("
    SELECT
        q.*,
        c.name AS category_name

    FROM favorites f

    INNER JOIN quotes q
        ON q.id = f.quote_id

    LEFT JOIN categories c
        ON c.id = q.category_id

    WHERE f.user_id = ?
    AND q.is_active = 1

    ORDER BY f.created_at DESC

    LIMIT 3
");

$favouriteStatement->execute([$userId]);

$recentFavorites = $favouriteStatement->fetchAll(PDO::FETCH_ASSOC);

// ---------------------------------------------------------
// RECENT DAILY ACTIVITY
// ---------------------------------------------------------

$activityStatement = $pdo->prepare("
    SELECT activity_date
    FROM daily_activity
    WHERE user_id = ?
    ORDER BY activity_date DESC
    LIMIT 7
");

$activityStatement->execute([$userId]);

$recentActivity = $activityStatement->fetchAll(PDO::FETCH_COLUMN);

// ---------------------------------------------------------
// LOAD HEADER
// ---------------------------------------------------------

require_once __DIR__ . '/includes/header.php';

showFlash();
?>

<section class="container py-5">

    <!-- ================================================
         WELCOME SECTION
    ================================================= -->

    <div class="dashboard-heading mb-4">

        <div>

            <span class="text-uppercase small fw-bold text-muted">
                Your personal space
            </span>

            <h1 class="fw-bold mt-2 mb-2">
                Welcome back, <?= e($firstName) ?>!
                <span>👋</span>
            </h1>

            <p class="text-muted mb-0">
                Take a moment for yourself. Every day is another
                opportunity to grow, heal and become stronger.
            </p>

        </div>

        <div class="d-flex flex-wrap gap-2">

            <a href="<?= e(url('mood.php')) ?>"
               class="btn btn-primary">

                <i class="fas fa-heart me-2"></i>
                Check In With Your Mood

            </a>

            <a href="<?= e(url('quotes.php')) ?>"
               class="btn btn-outline-primary">

                <i class="fas fa-quote-right me-2"></i>
                Explore Quotes

            </a>

        </div>

    </div>

    <!-- ================================================
         DAILY MOTIVATION
    ================================================= -->

    <?php if ($dailyQuote): ?>

        <div class="daily-quote-box mb-5">

            <div class="row align-items-center g-3">

                <div class="col-lg-9">

                    <span class="text-uppercase small fw-bold">
                        <i class="fas fa-sun me-2"></i>
                        Your Daily Inspiration
                    </span>

                    <blockquote class="my-3">

                        <h3 class="fw-bold">
                            “<?= e($dailyQuote['quote_text']) ?>”
                        </h3>

                    </blockquote>

                    <p class="mb-0">
                        — <?= e($dailyQuote['author'] ?: 'Unknown') ?>
                    </p>

                </div>

                <div class="col-lg-3 text-lg-end">

                    <a href="<?= e(url('quote.php?id=' . (int) $dailyQuote['id'])) ?>"
                       class="btn btn-light">

                        Read Full Quote
                        <i class="fas fa-arrow-right ms-2"></i>

                    </a>

                </div>

            </div>

        </div>

    <?php else: ?>

        <div class="alert alert-info mb-5">
            Your daily inspiration will appear here when quotes
            are available.
        </div>

    <?php endif; ?>

    <!-- ================================================
         DASHBOARD STATISTICS
    ================================================= -->

    <div class="row g-3 mb-5">

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <span class="text-muted small">
                            Mood Check-ins
                        </span>

                        <i class="fas fa-heart text-danger"></i>

                    </div>

                    <h2 class="fw-bold mt-3 mb-1">
                        <?= number_format((int) ($moodStats['total_checkins'] ?? 0)) ?>
                    </h2>

                    <small class="text-muted">
                        Total recorded moods
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <span class="text-muted small">
                            Favourite Quotes
                        </span>

                        <i class="fas fa-bookmark text-warning"></i>

                    </div>

                    <h2 class="fw-bold mt-3 mb-1">
                        <?= number_format($favouriteCount) ?>
                    </h2>

                    <small class="text-muted">
                        Quotes you have saved
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <span class="text-muted small">
                            Current Streak
                        </span>

                        <i class="fas fa-fire text-danger"></i>

                    </div>

                    <h2 class="fw-bold mt-3 mb-1">
                        <?= number_format((int) $currentStreak) ?>
                        <small class="fs-6">days</small>
                    </h2>

                    <small class="text-muted">
                        Keep showing up
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <span class="text-muted small">
                            Different Moods
                        </span>

                        <i class="fas fa-smile text-success"></i>

                    </div>

                    <h2 class="fw-bold mt-3 mb-1">
                        <?= number_format((int) ($moodStats['different_moods'] ?? 0)) ?>
                    </h2>

                    <small class="text-muted">
                        Emotions explored
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- ================================================
         MOOD OVERVIEW
    ================================================= -->

    <div class="row g-4 mb-5">

        <div class="col-lg-6">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <h4 class="fw-bold mb-0">
                            Your Latest Mood
                        </h4>

                        <a href="<?= e(url('mood-history.php')) ?>"
                           class="small text-decoration-none">

                            View History

                        </a>

                    </div>

                    <?php if ($latestMood): ?>

                        <div class="d-flex align-items-center gap-3">

                            <div class="rounded-circle p-3"
                                 style="background-color: <?= e($latestMood['mood_color'] ?? '#eeeeee') ?>20;">

                                <span style="font-size: 2.5rem;">
                                    <?= e($latestMood['mood_icon'] ?? '😊') ?>
                                </span>

                            </div>

                            <div>

                                <h3 class="fw-bold mb-1">
                                    <?= e($latestMood['mood_name']) ?>
                                </h3>

                                <p class="text-muted mb-0">
                                    <?= e(formatDate($latestMood['recorded_at'])) ?>
                                </p>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="text-center py-4">

                            <i class="fas fa-smile text-muted mb-3"
                               style="font-size: 3rem;"></i>

                            <h5 class="fw-bold">
                                How are you feeling today?
                            </h5>

                            <p class="text-muted">
                                Record your first mood and start
                                understanding your emotions.
                            </p>

                            <a href="<?= e(url('mood.php')) ?>"
                               class="btn btn-primary">

                                Record Your Mood

                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <div class="col-lg-6">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body p-4">

                    <h4 class="fw-bold mb-4">
                        <i class="fas fa-star text-warning me-2"></i>
                        Your Most Selected Moods
                    </h4>

                    <?php if (!empty($mostSelectedMoods)): ?>

                        <?php foreach ($mostSelectedMoods as $mood): ?>

                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <div class="d-flex align-items-center gap-2">

                                    <span style="font-size: 1.5rem;">
                                        <?= e($mood['icon'] ?? '😊') ?>
                                    </span>

                                    <span class="fw-semibold">
                                        <?= e($mood['name']) ?>
                                    </span>

                                </div>

                                <span class="badge bg-light text-dark">
                                    <?= number_format((int) ($mood['total'] ?? 0)) ?>
                                    check-ins
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            Your most selected moods will appear
                            here after you record your moods.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <!-- ================================================
         RECENT ACTIVITY
    ================================================= -->

    <div class="row g-4 mb-5">

        <div class="col-lg-7">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <h4 class="fw-bold mb-0">
                            Recent Mood Check-ins
                        </h4>

                        <a href="<?= e(url('mood-history.php')) ?>"
                           class="small text-decoration-none">

                            See All

                        </a>

                    </div>

                    <?php if (!empty($recentMoods)): ?>

                        <?php foreach ($recentMoods as $entry): ?>

                            <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">

                                <div class="rounded-circle p-2"
                                     style="background-color: <?= e($entry['mood_color'] ?? '#eeeeee') ?>20;">

                                    <span style="font-size: 1.5rem;">
                                        <?= e($entry['mood_icon'] ?? '😊') ?>
                                    </span>

                                </div>

                                <div class="flex-grow-1">

                                    <div class="fw-semibold">
                                        <?= e($entry['mood_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e(formatDate($entry['recorded_at'])) ?>
                                    </small>

                                    <?php if (!empty($entry['notes'])): ?>

                                        <p class="small text-muted mt-2 mb-0">
                                            <?= e($entry['notes']) ?>
                                        </p>

                                    <?php endif; ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted">
                            You haven't recorded any moods yet.
                            Your check-ins will appear here.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- ACTIVITY STREAK -->
        <div class="col-lg-5">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body p-4">

                    <h4 class="fw-bold mb-3">
                        <i class="fas fa-fire text-danger me-2"></i>
                        Your Progress
                    </h4>

                    <div class="text-center py-3">

                        <div class="display-4 fw-bold">
                            <?= number_format((int) $currentStreak) ?>
                        </div>

                        <p class="text-muted mb-1">
                            Current consecutive-day streak
                        </p>

                        <span class="badge bg-warning text-dark">
                            Personal best:
                            <?= number_format((int) $longestStreak) ?> days
                        </span>

                    </div>

                    <hr>

                    <h6 class="fw-bold mb-3">
                        Recent Active Days
                    </h6>

                    <?php if (!empty($recentActivity)): ?>

                        <?php foreach ($recentActivity as $activityDate): ?>

                            <div class="d-flex align-items-center justify-content-between mb-2">

                                <span class="text-muted small">
                                    <?= e(formatDate($activityDate)) ?>
                                </span>

                                <span class="text-success">
                                    <i class="fas fa-check-circle"></i>
                                    Active
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="text-muted small">
                            Your daily activity will appear here.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <!-- ================================================
         SAVED FAVOURITES
    ================================================= -->

    <div class="mb-5">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <h4 class="fw-bold mb-0">
                <i class="fas fa-heart text-danger me-2"></i>
                Your Favourite Quotes
            </h4>

            <a href="<?= e(url('favorites.php')) ?>"
               class="text-decoration-none">

                View All
                <i class="fas fa-arrow-right ms-1"></i>

            </a>

        </div>

        <?php if (!empty($recentFavorites)): ?>

            <div class="row g-4">

                <?php foreach ($recentFavorites as $quote): ?>

                    <div class="col-md-6 col-lg-4">

                        <?php
                        $showCategory = true;
                        $showMoods = false;
                        $showFavorite = true;

                        require __DIR__ . '/includes/quote-card.php';
                        ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body text-center py-5">

                    <i class="far fa-heart text-muted mb-3"
                       style="font-size: 3rem;"></i>

                    <h5 class="fw-bold">
                        No favourite quotes yet
                    </h5>

                    <p class="text-muted">
                        Save quotes that inspire you and they
                        will appear here.
                    </p>

                    <a href="<?= e(url('quotes.php')) ?>"
                       class="btn btn-outline-primary">

                        Explore Quotes

                    </a>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <!-- ================================================
         QUICK ACTIONS
    ================================================= -->

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body p-4">

            <h4 class="fw-bold mb-4">
                Quick Actions
            </h4>

            <div class="row g-3">

                <div class="col-md-4">

                    <a href="<?= e(url('mood.php')) ?>"
                       class="btn btn-light border w-100 py-3">

                        <i class="fas fa-heart text-danger me-2"></i>
                        Record Your Mood

                    </a>

                </div>

                <div class="col-md-4">

                    <a href="<?= e(url('quotes.php')) ?>"
                       class="btn btn-light border w-100 py-3">

                        <i class="fas fa-quote-right text-primary me-2"></i>
                        Explore Quotes

                    </a>

                </div>

                <div class="col-md-4">

                    <a href="<?= e(url('mood-history.php')) ?>"
                       class="btn btn-light border w-100 py-3">

                        <i class="fas fa-chart-line text-success me-2"></i>
                        View Mood History

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

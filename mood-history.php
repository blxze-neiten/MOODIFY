
<?php
/**
 * =========================================================
 * MOODIFY - MOOD HISTORY
 * File: mood-history.php
 * =========================================================
 */

require_once __DIR__ . '/includes/moods.php';
require_once __DIR__ . '/includes/flash.php';

// Require login.
requireLogin();

$userId = currentUserId();

$pageTitle = 'My Mood History';

// Pagination.
$perPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $perPage;

// Count mood records.
$countStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM mood_history
    WHERE user_id = ?
");

$countStatement->execute([$userId]);

$totalRecords = (int) $countStatement->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Retrieve mood history.
$historyStatement = $pdo->prepare("
    SELECT
        mh.id,
        mh.notes,
        mh.recorded_at,
        m.name AS mood_name,
        m.slug AS mood_slug,
        m.icon AS mood_icon,
        m.color AS mood_color

    FROM mood_history mh

    INNER JOIN moods m
        ON m.id = mh.mood_id

    WHERE mh.user_id = ?

    ORDER BY mh.recorded_at DESC

    LIMIT {$perPage} OFFSET {$offset}
");

$historyStatement->execute([$userId]);

$moodHistory = $historyStatement->fetchAll(PDO::FETCH_ASSOC);

// Mood statistics.
$statisticsStatement = $pdo->prepare("
    SELECT
        COUNT(*) AS total_entries,
        COUNT(DISTINCT mood_id) AS different_moods

    FROM mood_history

    WHERE user_id = ?
");

$statisticsStatement->execute([$userId]);

$moodStatistics = $statisticsStatement->fetch(PDO::FETCH_ASSOC);

// Most frequently selected moods.
$mostSelectedMoods = getMostSelectedMoods($userId, 5);

// Latest recorded mood.
$latestMood = getLatestMood($userId);

// Activity streaks.
$currentStreak = getCurrentStreak($userId);
$longestStreak = getLongestStreak($userId);

// Load header.
require_once __DIR__ . '/includes/header.php';

showFlash();
?>

<section class="container py-5">

    <!-- PAGE HEADER -->
    <div class="mb-4">

        <span class="text-uppercase small fw-bold text-muted">
            Your emotional journey
        </span>

        <h1 class="fw-bold mb-2">
            <i class="fas fa-chart-line me-2 text-primary"></i>
            My Mood History
        </h1>

        <p class="text-muted mb-0">
            Understand your emotional patterns and celebrate
            your personal growth.
        </p>

    </div>

    <!-- STATISTICS -->
    <div class="row g-3 mb-5">

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="text-muted small mb-2">
                        Total Check-ins
                    </div>

                    <h2 class="fw-bold mb-0">
                        <?= number_format((int) ($moodStatistics['total_entries'] ?? 0)) ?>
                    </h2>

                    <small class="text-muted">
                        Recorded moods
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="text-muted small mb-2">
                        Different Moods
                    </div>

                    <h2 class="fw-bold mb-0">
                        <?= number_format((int) ($moodStatistics['different_moods'] ?? 0)) ?>
                    </h2>

                    <small class="text-muted">
                        Emotions explored
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="text-muted small mb-2">
                        Current Streak
                    </div>

                    <h2 class="fw-bold mb-0">
                        <?= number_format((int) $currentStreak) ?>
                        <small class="fs-6">days</small>
                    </h2>

                    <small class="text-muted">
                        Consecutive check-ins
                    </small>

                </div>

            </div>

        </div>

        <div class="col-6 col-lg-3">

            <div class="card border-0 shadow-sm rounded-4 h-100">

                <div class="card-body">

                    <div class="text-muted small mb-2">
                        Longest Streak
                    </div>

                    <h2 class="fw-bold mb-0">
                        <?= number_format((int) $longestStreak) ?>
                        <small class="fs-6">days</small>
                    </h2>

                    <small class="text-muted">
                        Personal record
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- LATEST MOOD -->
    <?php if ($latestMood): ?>

        <div class="card border-0 shadow-sm rounded-4 mb-5">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="fas fa-heart text-danger me-2"></i>
                    Your Latest Mood
                </h5>

                <div class="d-flex align-items-center gap-3">

                    <div class="rounded-circle p-3"
                         style="background-color: <?= e($latestMood['mood_color'] ?? '#eee') ?>20;">

                        <span style="font-size: 2rem;">
                            <?= e($latestMood['mood_icon'] ?? '😊') ?>
                        </span>

                    </div>

                    <div>

                        <h4 class="fw-bold mb-1">
                            <?= e($latestMood['mood_name'] ?? 'Not recorded') ?>
                        </h4>

                        <p class="text-muted mb-0">

                            Recorded
                            <?= e(formatDate($latestMood['recorded_at'] ?? '')) ?>

                        </p>

                    </div>

                </div>

            </div>

        </div>

    <?php endif; ?>

    <!-- MOST SELECTED MOODS -->
    <?php if (!empty($mostSelectedMoods)): ?>

        <div class="card border-0 shadow-sm rounded-4 mb-5">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    <i class="fas fa-star text-warning me-2"></i>
                    Your Most Selected Moods
                </h5>

                <div class="row g-3">

                    <?php foreach ($mostSelectedMoods as $mood): ?>

                        <div class="col-6 col-md-4 col-lg-2">

                            <div class="text-center p-3 rounded-4"
                                 style="background-color: <?= e($mood['color'] ?? '#eeeeee') ?>20;">

                                <div style="font-size: 2rem;">
                                    <?= e($mood['icon'] ?? '😊') ?>
                                </div>

                                <div class="fw-semibold mt-2">
                                    <?= e($mood['name']) ?>
                                </div>

                                <small class="text-muted">
                                    <?= number_format((int) ($mood['total'] ?? 0)) ?>
                                    check-ins
                                </small>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    <?php endif; ?>

    <!-- MOOD HISTORY TABLE -->
    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">

                <div>

                    <h4 class="fw-bold mb-1">
                        Your Mood Timeline
                    </h4>

                    <p class="text-muted mb-0">
                        A record of your previous mood check-ins.
                    </p>

                </div>

                <a href="<?= e(url('mood.php')) ?>"
                   class="btn btn-primary">

                    <i class="fas fa-plus me-2"></i>
                    Record Mood

                </a>

            </div>

            <?php if (!empty($moodHistory)): ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>

                            <tr>
                                <th>Mood</th>
                                <th>Reflection</th>
                                <th>Date</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($moodHistory as $entry): ?>

                                <tr>

                                    <td>

                                        <div class="d-flex align-items-center gap-2">

                                            <span style="font-size: 1.6rem;">
                                                <?= e($entry['mood_icon'] ?? '😊') ?>
                                            </span>

                                            <span class="fw-semibold">
                                                <?= e($entry['mood_name']) ?>
                                            </span>

                                        </div>

                                    </td>

                                    <td>

                                        <?php if (!empty($entry['notes'])): ?>

                                            <span>
                                                <?= nl2br(e($entry['notes'])) ?>
                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                No reflection added
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <span class="text-muted">
                                            <?= e(formatDate($entry['recorded_at'])) ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>

                    <nav class="mt-4" aria-label="Mood history pagination">

                        <ul class="pagination justify-content-center">

                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                                <a class="page-link"
                                   href="<?= e(url('mood-history.php?page=' . max(1, $page - 1))) ?>">

                                    Previous

                                </a>

                            </li>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                    <a class="page-link"
                                       href="<?= e(url('mood-history.php?page=' . $i)) ?>">

                                        <?= $i ?>

                                    </a>

                                </li>

                            <?php endfor; ?>

                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                                <a class="page-link"
                                   href="<?= e(url('mood-history.php?page=' . min($totalPages, $page + 1))) ?>">

                                    Next

                                </a>

                            </li>

                        </ul>

                    </nav>

                <?php endif; ?>

            <?php else: ?>

                <div class="text-center py-5">

                    <i class="fas fa-calendar-alt text-muted mb-3"
                       style="font-size: 3.5rem;"></i>

                    <h5 class="fw-bold">
                        No mood history yet
                    </h5>

                    <p class="text-muted">
                        Start recording your moods to build your
                        personal emotional timeline.
                    </p>

                    <a href="<?= e(url('mood.php')) ?>"
                       class="btn btn-primary mt-2">

                        <i class="fas fa-heart me-2"></i>
                        Check In With Your Mood

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

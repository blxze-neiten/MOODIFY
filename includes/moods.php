<?php
declare(strict_types=1);

/**
 * ==========================================================
 * MOODIFY - MOOD MANAGEMENT & PERSONALIZATION
 * ==========================================================
 */

require_once __DIR__ . '/quotes.php';

// ==========================================================
// 1. GET MOOD BY ID
// ==========================================================

function getMoodById(int $moodId): ?array
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, name, slug, description, icon, color
         FROM moods
         WHERE id = ?
         AND is_active = 1
         LIMIT 1"
    );

    $stmt->execute([$moodId]);

    $mood = $stmt->fetch();

    return $mood ?: null;
}

// ==========================================================
// 2. GET MOOD BY SLUG
// ==========================================================

function getMoodBySlug(string $slug): ?array
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, name, slug, description, icon, color
         FROM moods
         WHERE slug = ?
         AND is_active = 1
         LIMIT 1"
    );

    $stmt->execute([trim($slug)]);

    $mood = $stmt->fetch();

    return $mood ?: null;
}

// ==========================================================
// 3. RECORD USER MOOD
// ==========================================================

function recordMood(
    int $moodId,
    string $notes = ''
): array {
    global $pdo;

    if (!isLoggedIn()) {
        return [
            'success' => false,
            'message' => 'Please log in to record your mood.'
        ];
    }

    $mood = getMoodById($moodId);

    if (!$mood) {
        return [
            'success' => false,
            'message' => 'Please select a valid mood.'
        ];
    }

    $notes = trim($notes);

    if (mb_strlen($notes) > 500) {
        return [
            'success' => false,
            'message' => 'Your mood note cannot exceed 500 characters.'
        ];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO mood_history
             (user_id, mood_id, notes)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            currentUserId(),
            $moodId,
            $notes !== '' ? $notes : null
        ]);

        // Save the selected mood as the user's preference.
        $stmt = $pdo->prepare(
            "INSERT INTO user_preferences
             (user_id, preferred_mood_id)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE
             preferred_mood_id = VALUES(preferred_mood_id)"
        );

        $stmt->execute([
            currentUserId(),
            $moodId
        ]);

        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Your mood has been recorded. Here are some quotes for you!',
            'mood' => $mood
        ];

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'MOODIFY MOOD RECORD ERROR: ' . $e->getMessage()
        );

        return [
            'success' => false,
            'message' => 'Unable to save your mood. Please try again.'
        ];
    }
}

// ==========================================================
// 4. GET USER MOOD HISTORY
// ==========================================================

function getMoodHistory(int $limit = 30): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [];
    }

    $limit = max(1, min($limit, 200));

    $stmt = $pdo->prepare(
        "SELECT
            mh.id,
            mh.notes,
            mh.recorded_at,
            m.id AS mood_id,
            m.name AS mood_name,
            m.slug AS mood_slug,
            m.icon AS mood_icon,
            m.color AS mood_color

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         ORDER BY mh.recorded_at DESC

         LIMIT {$limit}"
    );

    $stmt->execute([currentUserId()]);

    return $stmt->fetchAll();
}

// ==========================================================
// 5. GET LATEST USER MOOD
// ==========================================================

function getLatestMood(): ?array
{
    global $pdo;

    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT
            mh.id,
            mh.notes,
            mh.recorded_at,
            m.id AS mood_id,
            m.name,
            m.slug,
            m.icon,
            m.color

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         ORDER BY mh.recorded_at DESC

         LIMIT 1"
    );

    $stmt->execute([currentUserId()]);

    $mood = $stmt->fetch();

    return $mood ?: null;
}

// ==========================================================
// 6. GET MOST SELECTED MOODS
// ==========================================================

function getMostSelectedMoods(int $limit = 5): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [];
    }

    $limit = max(1, min($limit, 20));

    $stmt = $pdo->prepare(
        "SELECT
            m.id,
            m.name,
            m.slug,
            m.icon,
            m.color,
            COUNT(mh.id) AS total_selections

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         GROUP BY
            m.id,
            m.name,
            m.slug,
            m.icon,
            m.color

         ORDER BY
            total_selections DESC,
            m.name ASC

         LIMIT {$limit}"
    );

    $stmt->execute([currentUserId()]);

    return $stmt->fetchAll();
}

// ==========================================================
// 7. GET PERSONALIZED RECOMMENDATIONS
// ==========================================================

function getPersonalizedQuotes(int $limit = 12): array
{
    if (!isLoggedIn()) {
        return [];
    }

    $limit = max(1, min($limit, 100));

    $latestMood = getLatestMood();

    if ($latestMood) {
        return getQuotesByMood(
            (int) $latestMood['mood_id'],
            $limit
        );
    }

    $preferredMood = getUserPreference('preferred_mood_id');

    if ($preferredMood !== null) {
        return getQuotesByMood(
            (int) $preferredMood,
            $limit
        );
    }

    return getFeaturedQuotes($limit);
}

// ==========================================================
// 8. GET MOOD STATISTICS
// ==========================================================

function getMoodStatistics(): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [
            'total_entries' => 0,
            'unique_moods' => 0,
            'most_common_mood' => null
        ];
    }

    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_entries,
            COUNT(DISTINCT mood_id) AS unique_moods

         FROM mood_history

         WHERE user_id = ?"
    );

    $stmt->execute([currentUserId()]);

    $statistics = $stmt->fetch();

    $stmt = $pdo->prepare(
        "SELECT
            m.name

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         GROUP BY m.id, m.name

         ORDER BY COUNT(*) DESC

         LIMIT 1"
    );

    $stmt->execute([currentUserId()]);

    $mostCommon = $stmt->fetchColumn();

    return [
        'total_entries' => (int) ($statistics['total_entries'] ?? 0),
        'unique_moods' => (int) ($statistics['unique_moods'] ?? 0),
        'most_common_mood' => $mostCommon ?: null
    ];
}

// ==========================================================
// 9. GET DAILY ACTIVITY RECORDS
// ==========================================================

function getDailyActivity(): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT activity_date

         FROM daily_activity

         WHERE user_id = ?

         ORDER BY activity_date DESC

         LIMIT 365"
    );

    $stmt->execute([currentUserId()]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ==========================================================
// 10. GET CURRENT DAILY STREAK
// ==========================================================

function getCurrentStreak(): int
{
    $dates = getDailyActivity();

    if (empty($dates)) {
        return 0;
    }

    $dateSet = array_flip($dates);

    $todayDate = new DateTimeImmutable('today');

    $yesterday = $todayDate->modify('-1 day');

    if (
        !isset($dateSet[$todayDate->format('Y-m-d')]) &&
        !isset($dateSet[$yesterday->format('Y-m-d')])
    ) {
        return 0;
    }

    $cursor = isset($dateSet[$todayDate->format('Y-m-d')])
        ? $todayDate
        : $yesterday;

    $streak = 0;

    while (isset($dateSet[$cursor->format('Y-m-d')])) {
        $streak++;

        $cursor = $cursor->modify('-1 day');
    }

    return $streak;
}

// ==========================================================
// 11. GET LONGEST DAILY STREAK
// ==========================================================

function getLongestStreak(): int
{
    $dates = getDailyActivity();

    if (empty($dates)) {
        return 0;
    }

    $dates = array_unique($dates);

    sort($dates);

    $longest = 0;
    $current = 0;
    $previousDate = null;

    foreach ($dates as $date) {
        $currentDate = new DateTimeImmutable($date);

        if ($previousDate === null) {
            $current = 1;
        } else {
            $difference = (int) $previousDate
                ->diff($currentDate)
                ->format('%a');

            if ($difference === 1) {
                $current++;
            } else {
                $current = 1;
            }
        }

        $longest = max($longest, $current);

        $previousDate = $currentDate;
    }

    return $longest;
}

// ==========================================================
// 12. GET TOTAL ACTIVE DAYS
// ==========================================================

function getTotalActiveDays(): int
{
    global $pdo;

    if (!isLoggedIn()) {
        return 0;
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)

         FROM daily_activity

         WHERE user_id = ?"
    );

    $stmt->execute([currentUserId()]);

    return (int) $stmt->fetchColumn();
}

// ==========================================================
// 13. GET MOOD HISTORY FOR A SPECIFIC DATE
// ==========================================================

function getMoodHistoryByDate(string $date): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [];
    }

    $parsedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    if (
        !$parsedDate ||
        $parsedDate->format('Y-m-d') !== $date
    ) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT
            mh.id,
            mh.notes,
            mh.recorded_at,
            m.name,
            m.icon,
            m.color

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         AND DATE(mh.recorded_at) = ?

         ORDER BY mh.recorded_at DESC"
    );

    $stmt->execute([
        currentUserId(),
        $date
    ]);

    return $stmt->fetchAll();
}

// ==========================================================
// 14. DELETE MOOD HISTORY ENTRY
// ==========================================================

function deleteMoodHistory(int $historyId): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [
            'success' => false,
            'message' => 'Please log in first.'
        ];
    }

    $stmt = $pdo->prepare(
        "DELETE FROM mood_history

         WHERE id = ?

         AND user_id = ?"
    );

    $stmt->execute([
        $historyId,
        currentUserId()
    ]);

    if ($stmt->rowCount() === 0) {
        return [
            'success' => false,
            'message' => 'Mood history entry was not found.'
        ];
    }

    return [
        'success' => true,
        'message' => 'Mood history entry deleted successfully.'
    ];
}

// ==========================================================
// 15. GET WEEKLY MOOD SUMMARY
// ==========================================================

function getWeeklyMoodSummary(): array
{
    global $pdo;

    if (!isLoggedIn()) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT
            m.name AS mood_name,
            m.color AS mood_color,
            COUNT(mh.id) AS total

         FROM mood_history mh

         INNER JOIN moods m
            ON m.id = mh.mood_id

         WHERE mh.user_id = ?

         AND mh.recorded_at >= DATE_SUB(
            NOW(),
            INTERVAL 7 DAY
         )

         GROUP BY
            m.id,
            m.name,
            m.color

         ORDER BY total DESC"
    );

    $stmt->execute([currentUserId()]);

    return $stmt->fetchAll();
}

// ==========================================================
// END OF MOODIFY MOOD MANAGEMENT SYSTEM
// ==========================================================

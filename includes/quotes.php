<?php
declare(strict_types=1);

/**
 * ==========================================================
 * MOODIFY - QUOTE MANAGEMENT SYSTEM
 * Daily Quotes, Mood Recommendations and Favorites
 * ==========================================================
 */

require_once __DIR__ . '/functions.php';


/**
 * Get the daily featured quote.
 */
function getDailyQuote(?int $userId = null): ?array
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT q.*, c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c ON q.category_id = c.id
        WHERE q.is_active = 1
        ORDER BY q.is_daily_featured DESC, q.id DESC
        LIMIT 1
    ");

    $stmt->execute();

    $quote = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quote) {
        return null;
    }

    $quote['moods'] = getQuoteMoods((int) $quote['id']);

    if ($userId !== null) {
        $quote['is_favorite'] = isQuoteFavorited(
            $userId,
            (int) $quote['id']
        );
    }

    return $quote;
}


/**
 * Get a quote using its ID.
 */
function getQuoteById(int $quoteId, ?int $userId = null): ?array
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT q.*, c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c ON q.category_id = c.id
        WHERE q.id = ?
        AND q.is_active = 1
        LIMIT 1
    ");

    $stmt->execute([$quoteId]);

    $quote = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quote) {
        return null;
    }

    $quote['moods'] = getQuoteMoods($quoteId);

    if ($userId !== null) {
        $quote['is_favorite'] = isQuoteFavorited(
            $userId,
            $quoteId
        );
    }

    return $quote;
}


/**
 * Get moods associated with a quote.
 */
function getQuoteMoods(int $quoteId): array
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT m.id, m.name, m.slug, m.icon, m.color
        FROM moods m
        INNER JOIN quote_moods qm ON qm.mood_id = m.id
        WHERE qm.quote_id = ?
        AND m.is_active = 1
        ORDER BY m.name ASC
    ");

    $stmt->execute([$quoteId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Get quotes associated with a particular mood.
 */
function getQuotesByMood(
    int $moodId,
    int $limit = 12,
    ?int $userId = null
): array {
    $pdo = getPDO();

    $limit = max(1, min($limit, 100));

    $stmt = $pdo->prepare("
        SELECT
            q.*,
            c.name AS category_name
        FROM quotes q
        INNER JOIN quote_moods qm ON qm.quote_id = q.id
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE qm.mood_id = ?
        AND q.is_active = 1
        ORDER BY q.is_daily_featured DESC, RAND()
        LIMIT $limit
    ");

    $stmt->execute([$moodId]);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Get quotes associated with multiple moods.
 */
function getQuotesByMoods(
    array $moodIds,
    int $limit = 12,
    ?int $userId = null
): array {
    $moodIds = array_values(array_unique(array_filter(
        array_map('intval', $moodIds),
        fn($id) => $id > 0
    )));

    if (empty($moodIds)) {
        return [];
    }

    $pdo = getPDO();

    $limit = max(1, min($limit, 100));

    $placeholders = implode(',', array_fill(0, count($moodIds), '?'));

    $sql = "
        SELECT
            q.*,
            c.name AS category_name,
            COUNT(DISTINCT qm.mood_id) AS matching_moods
        FROM quotes q
        INNER JOIN quote_moods qm ON qm.quote_id = q.id
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE q.is_active = 1
        AND qm.mood_id IN ($placeholders)
        GROUP BY q.id
        ORDER BY matching_moods DESC, q.is_daily_featured DESC
        LIMIT $limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($moodIds);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Search quotes by text, author or source.
 */
function searchQuotes(
    string $keyword,
    ?int $moodId = null,
    ?int $categoryId = null,
    int $limit = 20,
    int $offset = 0,
    ?int $userId = null
): array {
    $pdo = getPDO();

    $conditions = ['q.is_active = 1'];
    $params = [];

    if (trim($keyword) !== '') {
        $conditions[] = "(
            q.quote_text LIKE ?
            OR q.author LIKE ?
            OR q.source LIKE ?
        )";

        $search = '%' . trim($keyword) . '%';

        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    if ($moodId !== null && $moodId > 0) {
        $conditions[] = "
            EXISTS (
                SELECT 1
                FROM quote_moods qm
                WHERE qm.quote_id = q.id
                AND qm.mood_id = ?
            )
        ";

        $params[] = $moodId;
    }

    if ($categoryId !== null && $categoryId > 0) {
        $conditions[] = 'q.category_id = ?';
        $params[] = $categoryId;
    }

    $limit = max(1, min($limit, 100));
    $offset = max(0, $offset);

    $where = implode(' AND ', $conditions);

    $sql = "
        SELECT q.*, c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE $where
        ORDER BY q.is_daily_featured DESC, q.created_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Count quotes matching search filters.
 */
function countSearchQuotes(
    string $keyword = '',
    ?int $moodId = null,
    ?int $categoryId = null
): int {
    $pdo = getPDO();

    $conditions = ['q.is_active = 1'];
    $params = [];

    if (trim($keyword) !== '') {
        $conditions[] = "(
            q.quote_text LIKE ?
            OR q.author LIKE ?
            OR q.source LIKE ?
        )";

        $search = '%' . trim($keyword) . '%';

        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    if ($moodId !== null && $moodId > 0) {
        $conditions[] = "
            EXISTS (
                SELECT 1
                FROM quote_moods qm
                WHERE qm.quote_id = q.id
                AND qm.mood_id = ?
            )
        ";

        $params[] = $moodId;
    }

    if ($categoryId !== null && $categoryId > 0) {
        $conditions[] = 'q.category_id = ?';
        $params[] = $categoryId;
    }

    $where = implode(' AND ', $conditions);

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM quotes q
        WHERE $where
    ");

    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}


/**
 * Get a random active quote.
 */
function getRandomQuote(?int $moodId = null): ?array
{
    $pdo = getPDO();

    if ($moodId !== null && $moodId > 0) {
        $stmt = $pdo->prepare("
            SELECT q.*, c.name AS category_name
            FROM quotes q
            INNER JOIN quote_moods qm ON qm.quote_id = q.id
            LEFT JOIN categories c ON c.id = q.category_id
            WHERE q.is_active = 1
            AND qm.mood_id = ?
            ORDER BY RAND()
            LIMIT 1
        ");

        $stmt->execute([$moodId]);
    } else {
        $stmt = $pdo->query("
            SELECT q.*, c.name AS category_name
            FROM quotes q
            LEFT JOIN categories c ON c.id = q.category_id
            WHERE q.is_active = 1
            ORDER BY RAND()
            LIMIT 1
        ");
    }

    $quote = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quote) {
        return null;
    }

    $quote['moods'] = getQuoteMoods((int) $quote['id']);

    return $quote;
}


/**
 * Increment quote views.
 */
function incrementQuoteViews(int $quoteId): void
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        UPDATE quotes
        SET views = views + 1
        WHERE id = ?
        AND is_active = 1
    ");

    $stmt->execute([$quoteId]);
}


/**
 * Check whether a user has favorited a quote.
 */
function isQuoteFavorited(int $userId, int $quoteId): bool
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM favorites
        WHERE user_id = ?
        AND quote_id = ?
    ");

    $stmt->execute([$userId, $quoteId]);

    return (int) $stmt->fetchColumn() > 0;
}


/**
 * Add or remove a quote from favorites.
 *
 * Returns true if the quote is now a favorite.
 */
function toggleFavorite(int $userId, int $quoteId): bool
{
    $pdo = getPDO();

    if (isQuoteFavorited($userId, $quoteId)) {
        $stmt = $pdo->prepare("
            DELETE FROM favorites
            WHERE user_id = ?
            AND quote_id = ?
        ");

        $stmt->execute([$userId, $quoteId]);

        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO favorites (user_id, quote_id)
        VALUES (?, ?)
    ");

    $stmt->execute([$userId, $quoteId]);

    return true;
}


/**
 * Get a user's favorite quotes.
 */
function getUserFavorites(
    int $userId,
    int $limit = 20,
    int $offset = 0
): array {
    $pdo = getPDO();

    $limit = max(1, min($limit, 100));
    $offset = max(0, $offset);

    $stmt = $pdo->prepare("
        SELECT
            q.*,
            c.name AS category_name,
            f.created_at AS favorited_at
        FROM favorites f
        INNER JOIN quotes q ON q.id = f.quote_id
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE f.user_id = ?
        AND q.is_active = 1
        ORDER BY f.created_at DESC
        LIMIT $limit OFFSET $offset
    ");

    $stmt->execute([$userId]);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);
        $quote['is_favorite'] = true;
    }

    unset($quote);

    return $quotes;
}


/**
 * Count a user's favorite quotes.
 */
function countUserFavorites(int $userId): int
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM favorites f
        INNER JOIN quotes q ON q.id = f.quote_id
        WHERE f.user_id = ?
        AND q.is_active = 1
    ");

    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}


/**
 * Get featured quotes.
 */
function getFeaturedQuotes(
    int $limit = 6,
    ?int $userId = null
): array {
    $pdo = getPDO();

    $limit = max(1, min($limit, 50));

    $stmt = $pdo->query("
        SELECT q.*, c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE q.is_active = 1
        AND q.is_daily_featured = 1
        ORDER BY q.created_at DESC
        LIMIT $limit
    ");

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Get popular quotes.
 */
function getPopularQuotes(
    int $limit = 10,
    ?int $userId = null
): array {
    $pdo = getPDO();

    $limit = max(1, min($limit, 50));

    $stmt = $pdo->query("
        SELECT q.*, c.name AS category_name
        FROM quotes q
        LEFT JOIN categories c ON c.id = q.category_id
        WHERE q.is_active = 1
        ORDER BY q.views DESC, q.created_at DESC
        LIMIT $limit
    ");

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Get related quotes, excluding the current quote.
 */
function getRelatedQuotes(
    int $quoteId,
    int $limit = 4,
    ?int $userId = null
): array {
    $pdo = getPDO();

    $limit = max(1, min($limit, 20));

    $stmt = $pdo->prepare("
        SELECT DISTINCT q.*, c.name AS category_name
        FROM quotes q
        INNER JOIN quote_moods qm ON qm.quote_id = q.id
        WHERE qm.mood_id IN (
            SELECT mood_id
            FROM quote_moods
            WHERE quote_id = ?
        )
        AND q.id != ?
        AND q.is_active = 1
        ORDER BY q.is_daily_featured DESC, RAND()
        LIMIT $limit
    ");

    $stmt->execute([$quoteId, $quoteId]);

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($quotes as &$quote) {
        $quote['moods'] = getQuoteMoods((int) $quote['id']);

        if ($userId !== null) {
            $quote['is_favorite'] = isQuoteFavorited(
                $userId,
                (int) $quote['id']
            );
        }
    }

    unset($quote);

    return $quotes;
}


/**
 * Get quote statistics.
 */
function getQuoteStatistics(): array
{
    $pdo = getPDO();

    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total_quotes,
            SUM(is_active = 1) AS active_quotes,
            SUM(is_active = 0) AS inactive_quotes,
            SUM(is_daily_featured = 1) AS featured_quotes,
            COALESCE(SUM(views), 0) AS total_views
        FROM quotes
    ");

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
        'total_quotes' => 0,
        'active_quotes' => 0,
        'inactive_quotes' => 0,
        'featured_quotes' => 0,
        'total_views' => 0
    ];
}


/**
 * Get the most viewed quotes.
 */
function getMostViewedQuotes(int $limit = 5): array
{
    $pdo = getPDO();

    $limit = max(1, min($limit, 50));

    $stmt = $pdo->query("
        SELECT id, quote_text, author, views
        FROM quotes
        WHERE is_active = 1
        ORDER BY views DESC
        LIMIT $limit
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
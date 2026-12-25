
<?php
/**
 * MOODIFY - AJAX FAVOURITES HANDLER
 */

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/quotes.php';

// Always return JSON.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

// User must be logged in.
if (!isLoggedIn()) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please log in to manage your favourites.'
    ]);

    exit;
}

// Verify CSRF token sent through the request header.
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Your session has expired. Refresh the page and try again.'
    ]);

    exit;
}

// Read JSON request data.
$requestData = json_decode(file_get_contents('php://input'), true);

if (!is_array($requestData)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data.'
    ]);

    exit;
}

$quoteId = filter_var(
    $requestData['quote_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$quoteId || $quoteId < 1) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Please select a valid quote.'
    ]);

    exit;
}

try {

    $userId = currentUserId();

    // Confirm that the quote exists and is active.
    $quote = getQuoteById($quoteId);

    if (!$quote || empty($quote['is_active'])) {
        http_response_code(404);

        echo json_encode([
            'success' => false,
            'message' => 'This quote is unavailable.'
        ]);

        exit;
    }

    // Check the current favourite status.
    $currentlyFavorite = isFavorite($userId, $quoteId);

    if ($currentlyFavorite) {

        // Remove the quote from favourites.
        removeFavorite($userId, $quoteId);

        $isFavoriteNow = false;
        $message = 'Quote removed from your favourites.';

    } else {

        // Add the quote to favourites.
        addFavorite($userId, $quoteId);

        $isFavoriteNow = true;
        $message = 'Quote added to your favourites.';
    }

    echo json_encode([
        'success' => true,
        'is_favorite' => $isFavoriteNow,
        'message' => $message
    ]);

} catch (Throwable $e) {

    error_log('MOODIFY AJAX favourite error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to update your favourites. Please try again.'
    ]);
}

exit;

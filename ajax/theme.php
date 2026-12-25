
<?php
/**
 * MOODIFY - AJAX THEME HANDLER
 * Saves the user's preferred appearance.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

// A user must be logged in to save a permanent preference.
if (!isLoggedIn()) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please log in to save your theme preference.'
    ]);

    exit;
}

// Verify CSRF token.
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Your session has expired. Refresh the page and try again.'
    ]);

    exit;
}

// Read JSON request.
$requestData = json_decode(file_get_contents('php://input'), true);

if (!is_array($requestData)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data.'
    ]);

    exit;
}

// Accept only supported themes.
$allowedThemes = ['light', 'dark', 'system'];

$theme = strtolower(trim($requestData['theme'] ?? ''));

if (!in_array($theme, $allowedThemes, true)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Please select a valid theme.'
    ]);

    exit;
}

try {

    $userId = currentUserId();

    // Create or update the user's theme preference.
    $stmt = $pdo->prepare("
        INSERT INTO user_preferences
            (user_id, theme)
        VALUES
            (?, ?)
        ON DUPLICATE KEY UPDATE
            theme = VALUES(theme)
    ");

    $stmt->execute([
        $userId,
        $theme
    ]);

    echo json_encode([
        'success' => true,
        'theme' => $theme,
        'message' => 'Theme preference saved successfully.'
    ]);

} catch (Throwable $e) {

    error_log('MOODIFY AJAX theme error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to save your theme preference. Please try again.'
    ]);
}

exit;

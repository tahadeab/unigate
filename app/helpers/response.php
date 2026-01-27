<?php
/**
 * Response Helper Functions
 * For API/AJAX responses
 */

declare(strict_types=1);

/**
 * Send JSON response
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send success JSON response
 */
function jsonSuccess(string $message, array $data = [], int $statusCode = 200): void {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ], $statusCode);
}

/**
 * Send error JSON response
 */
function jsonError(string $message, array $errors = [], int $statusCode = 400): void {
    jsonResponse([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $statusCode);
}

/**
 * Send 404 response
 */
function notFound(string $message = 'Page not found'): void {
    http_response_code(404);
    echo "<h1>404 - Not Found</h1><p>$message</p>";
    exit;
}

/**
 * Send 403 Forbidden response
 */
function forbidden(string $message = 'Access denied'): void {
    http_response_code(403);
    echo "<h1>403 - Forbidden</h1><p>$message / غير مسموح</p>";
    exit;
}

/**
 * Send 500 Internal Server Error
 */
function serverError(string $message = 'Internal server error'): void {
    http_response_code(500);
    if (APP_DEBUG) {
        echo "<h1>500 - Server Error</h1><p>$message</p>";
    } else {
        echo  "<h1>500 - Server Error</h1><p>Something went wrong. Please try again later.</p>";
    }
    exit;
}

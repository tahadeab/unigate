<?php
/**
 * Global Helper Functions
 * Commonly used utility functions across the application
 */

declare(strict_types=1);

/**
 * Escape HTML output
 */
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Get current URL path
 */
function currentPath(): string {
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
}

/**
 * Check if request is POST
 */
function isPost(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Check if request is GET
 */
function isGet(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

/**
 * Get POST data
 */
function post(string $key, $default = null) {
    return $_POST[$key] ?? $default;
}

/**
 * Get GET data
 */
function get(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

/**
 * Set flash message in session
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged-in user ID
 */
function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function currentUserRole(): ?string {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Format date for display (Arabic-friendly)
 */
function formatDate(string $date, string $format = 'Y-m-d'): string {
    return date($format, strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime(string $datetime): string {
    return date('Y-m-d H:i', strtotime($datetime));
}

/**
 * Generate random token
 */
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Get (or create) the current session CSRF token.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

/**
 * Abort the request when the submitted CSRF token is missing or invalid.
 */
function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(419);
        echo APP_DEBUG ? 'Invalid CSRF token.' : 'Invalid request. Please refresh and try again.';
        exit;
    }
}

/**
 * Validate email
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Sanitize filename for uploads
 */
function sanitizeFilename(string $filename): string {
    $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
    return $filename;
}

/**
 * Get file extension
 */
function getFileExtension(string $filename): string {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Check if file extension is allowed
 */
function isAllowedFileType(string $filename, array $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx']): bool {
    $ext = getFileExtension($filename);
    return in_array($ext, $allowed, true);
}

/**
 * Get user IP address
 */
function getUserIP(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

/**
 * Get user agent
 */
function getUserAgent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

/**
 * Log activity
 */
function logActivity(string $action, ?int $userId = null): void {
    try {
        $pdo = db();
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, ip_address, user_agent)
            VALUES (:user_id, :action, :ip, :ua)
        ");
        $stmt->execute([
            ':user_id' => $userId ?? currentUserId(),
            ':action' => $action,
            ':ip' => getUserIP(),
            ':ua' => substr(getUserAgent(), 0, 255)
        ]);
    } catch (Exception $e) {
        // Silent fail for logging
        if (APP_DEBUG) {
            error_log('Failed to log activity: ' . $e->getMessage());
        }
    }
}

/**
 * Pluralize text simple helper (for counts)
 */
function pluralize(int $count, string $singular, string $plural): string {
    return $count === 1 ? $singular : $plural;
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . $suffix;
}

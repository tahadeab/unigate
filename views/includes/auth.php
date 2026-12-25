<?php
/**
 * Compatibility bootstrap for view scripts.
 * Loads application services and exposes legacy view helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/functions.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/middleware/RBACMiddleware.php';

$GLOBALS['pdo'] = db();

if (!function_exists('current_user')) {
    function current_user(): ?array {
        return AuthMiddleware::getCurrentUser();
    }
}

if (!function_exists('require_role')) {
    function require_role(string|array $roles): array {
        $user = AuthMiddleware::requireAuth();
        $userRole = AuthMiddleware::getUserRole((int)$user['id']) ?? currentUserRole();
        $allowed = is_array($roles) ? $roles : [$roles];
        if ($userRole === 'professor' && in_array('teacher', $allowed, true)) {
            return $user;
        }
        if ($userRole === null || !in_array($userRole, $allowed, true)) {
            forbidden();
        }
        return $user;
    }
}

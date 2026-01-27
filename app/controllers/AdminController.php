<?php
/**
 * Admin Controller
 * Handles admin dashboard and management pages
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AdminController {
    
    public static function dashboard(): void {
        $user = AuthMiddleware::getCurrentUser();
        require_once VIEWS_PATH . '/admin/dashboard.php';
    }
    
    public static function manageUsers(): void {
        require_once VIEWS_PATH . '/admin/manage-users.php';
    }
    
    public static function manageCourses(): void {
        require_once VIEWS_PATH . '/admin/manage-courses.php';
    }
}

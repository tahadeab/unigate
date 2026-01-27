<?php
/**
 * Student Controller
 * Handles student dashboard and course views
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class StudentController {
    
    public static function dashboard(): void {
        $user = AuthMiddleware::getCurrentUser();
        require_once VIEWS_PATH . '/student/dashboard.php';
    }
    
    public static function courses(): void {
        require_once VIEWS_PATH . '/student/courses.php';
    }
    
    public static function grades(): void {
        require_once VIEWS_PATH . '/student/grades.php';
    }
}

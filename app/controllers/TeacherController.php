<?php
/**
 * Teacher Controller
 * Handles teacher/professor dashboard and course management
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class TeacherController {
    
    public static function dashboard(): void {
        $user = AuthMiddleware::getCurrentUser();
        require_once VIEWS_PATH . '/teacher/dashboard.php';
    }
    
    public static function myCourses(): void {
        require_once VIEWS_PATH . '/teacher/my-courses.php';
    }
    
    public static function grades(): void {
        require_once VIEWS_PATH . '/teacher/grades.php';
    }
}

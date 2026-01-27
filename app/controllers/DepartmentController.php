<?php
/**
 * Department Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class DepartmentController {
    
    public static function index(): void {
        require_once VIEWS_PATH . '/departments/index.php';
    }
}

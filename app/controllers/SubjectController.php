<?php
/**
 * Subject Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class SubjectController {
    
    public static function index(): void {
        require_once VIEWS_PATH . '/subjects/index.php';
    }
}

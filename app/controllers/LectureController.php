<?php
/**
 * Lecture Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class LectureController {
    
    public static function index(): void {
        require_once VIEWS_PATH . '/lectures/index.php';
    }
}

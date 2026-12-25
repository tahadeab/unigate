<?php
/**
 * Main Router / Entry Point
 * Routes requests to appropriate controllers
 */

declare(strict_types=1);

// When using `php -S`, serve existing static files (CSS/JS/assets) directly.
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $candidate = realpath(__DIR__ . $requested);
    if ($candidate !== false && str_starts_with($candidate, __DIR__) && is_file($candidate)
        && !str_ends_with($candidate, '.php')) {
        return false;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Load core files
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/functions.php';
require_once __DIR__ . '/app/helpers/response.php';

// Get current path
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Remove base path if running in a configured subdirectory
$basePath = rtrim((string)parse_url(APP_URL, PHP_URL_PATH), '/');
if ($basePath !== '' && str_starts_with($uri, $basePath)) {
    $uri = substr($uri, strlen($basePath));
}

// Clean up URI
$uri = $uri ?: '/';
$uri = rtrim($uri, '/') ?: '/';

// ===============================================
// ROUTING
// ===============================================

// Root/Landing Page
if ($uri === '/' || $uri === '') {
    require_once __DIR__ . '/views/landing/index.php';
    exit;
}

// Authentication Routes
if (str_starts_with($uri, '/auth')) {
    require_once __DIR__ . '/app/controllers/AuthController.php';
    
    switch ($uri) {
        case '/auth/login':
            if ($method === 'POST') {
                AuthController::login();
            } else {
                AuthController::showLogin();
            }
            break;
            
        case '/auth/register':
            if ($method === 'POST') {
                AuthController::register();
            } else {
                AuthController::showRegister();
            }
            break;
            
        case '/auth/logout':
            AuthController::logout();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Admin Routes
if (strpos($uri, '/admin') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/controllers/AdminController.php';
    
    $user = AuthMiddleware::requireRole('admin');
    
    switch ($uri) {
        case '/admin':
        case '/admin/dashboard':
            AdminController::dashboard();
            break;
            
        case '/admin/manage-users':
            AdminController::manageUsers();
            break;
            
        case '/admin/manage-courses':
            AdminController::manageCourses();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Teacher/Professor Routes
if (strpos($uri, '/teacher') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/controllers/TeacherController.php';
    
    AuthMiddleware::requireAuth();
    $role = currentUserRole();
    
    if ($role !== 'teacher' && $role !== 'professor') {
        forbidden();
    }
    
    switch ($uri) {
        case '/teacher':
        case '/teacher/dashboard':
            TeacherController::dashboard();
            break;
            
        case '/teacher/my-courses':
            TeacherController::myCourses();
            break;
            
        case '/teacher/grades':
            TeacherController::grades();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Student Routes
if (strpos($uri, '/student') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/controllers/StudentController.php';
    
    $user = AuthMiddleware::requireRole('student');
    
    switch ($uri) {
        case '/student':
        case '/student/dashboard':
            StudentController::dashboard();
            break;
            
        case '/student/courses':
            StudentController::courses();
            break;
            
        case '/student/grades':
            StudentController::grades();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Departments Routes
if (strpos($uri, '/departments') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/middleware/RBACMiddleware.php';
    require_once __DIR__ . '/app/controllers/DepartmentController.php';
    
    AuthMiddleware::requireAuth();
    RBACMiddleware::requirePermission('manage-departments');
    
    switch ($uri) {
        case '/departments':
            DepartmentController::index();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Subjects Routes
if (strpos($uri, '/subjects') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/middleware/RBACMiddleware.php';
    require_once __DIR__ . '/app/controllers/SubjectController.php';
    
    AuthMiddleware::requireAuth();
    RBACMiddleware::requirePermission('manage-subjects');
    
    switch ($uri) {
        case '/subjects':
            SubjectController::index();
            break;
            
        default:
            notFound();
    }
    exit;
}

// Lectures Routes
if (strpos($uri, '/lectures') === 0) {
    require_once __DIR__ . '/app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/app/middleware/RBACMiddleware.php';
    require_once __DIR__ . '/app/controllers/LectureController.php';
    
    AuthMiddleware::requireAuth();
    
    switch ($uri) {
        case '/lectures':
            LectureController::index();
            break;
            
        default:
            notFound();
    }
    exit;
}

//404 - Not Found
notFound('The requested page was not found');

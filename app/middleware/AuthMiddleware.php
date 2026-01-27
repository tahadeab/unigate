<?php
/**
 * Authentication Middleware
 * Ensures user is logged in before accessing protected routes
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/response.php';

class AuthMiddleware {
    
    /**
     * Require user to be logged in
     * Redirects to login if not authenticated
     */
    public static function requireAuth(): array {
        if (!isLoggedIn()) {
            setFlash('warning', 'Please login to access this page / يرجى تسجيل الدخول');
            redirect(APP_URL . '/auth/login');
        }
        
        $user = self::getCurrentUser();
        if (!$user) {
            // Session exists but user not found in database
            session_destroy();
            redirect(APP_URL . '/auth/login');
        }
        
        return $user;
    }
    
    /**
     * Require user to have specific role
     */
    public static function requireRole(string $role): array {
        $user = self::requireAuth();
        
        $userRole = self::getUserRole($user['id']);
        if ($userRole !== $role) {
            forbidden("Access denied. Required role: $role /  غير مسموح");
        }
        
        return $user;
    }
    
    /**
     * Get current authenticated user
     */
    public static function getCurrentUser(): ?array {
        if (!isLoggedIn()) {
            return null;
        }
        
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT id, email, name, phone, department_id, is_email_verified, status
            FROM users
            WHERE id = :id AND deleted_at IS NULL AND status = 'active'
        ");
        $stmt->execute([':id' => currentUserId()]);
        $user = $stmt->fetch();
        
        return $user ?: null;
    }
    
    /**
     * Get user's primary role
     */
    public static function getUserRole(int $userId): ?string {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT r.name
            FROM roles r
            JOIN user_role ur ON ur.role_id = r.id
            WHERE ur.user_id = :user_id
            ORDER BY 
                CASE r.name
                    WHEN 'admin' THEN 1
                    WHEN 'professor' THEN 2
                    WHEN 'teacher' THEN 3
                    WHEN 'student' THEN 4
                    ELSE 5
                END
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        
        return $row ? $row['name'] : null;
    }
    
    /**
     * Check if user is guest (not logged in)
     */
    public static function isGuest(): bool {
        return !isLoggedIn();
    }
    
    /**
     * Redirect if already logged in
     */
    public static function redirectIfAuthenticated(): void {
        if (isLoggedIn()) {
            $role = currentUserRole();
            self::redirectByRole($role);
        }
    }
    
    /**
     * Redirect user based on their role
     */
    public static function redirectByRole(?string $role): void {
        $role = strtolower($role ?? 'student');
        
        $redirectMap = [
            'admin' => APP_URL . '/admin/dashboard',
            'professor' => APP_URL . '/teacher/dashboard',
            'teacher' => APP_URL . '/teacher/dashboard',
            'student' => APP_URL . '/student/dashboard',
        ];
        
        $url = $redirectMap[$role] ?? APP_URL . '/student/dashboard';
        redirect($url);
    }
}

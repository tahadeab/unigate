<?php
/**
 * RBAC Middleware
 * Role-Based Access Control - permission checking
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/AuthMiddleware.php';

class RBACMiddleware {
    
    private static ?array $permissionCache = null;
    
    /**
     * Check if current user has permission
     */
    public static function can(string $permission): bool {
        if (!isLoggedIn()) {
            return false;
        }
        
        $permissions = self::getUserPermissions(currentUserId());
        return in_array($permission, $permissions, true);
    }
    
    /**
     * Require user to have specific permission
     */
    public static function requirePermission(string $permission): void {
        AuthMiddleware::requireAuth();
        
        if (!self::can($permission)) {
            forbidden("You don't have permission: $permission / ليس لديك صلاحية");
        }
    }
    
    /**
     * Check if user has any of the given permissions
     */
    public static function canAny(array $permissions): bool {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if user has all of the given permissions
     */
    public static function canAll(array $permissions): bool {
        foreach ($permissions as $permission) {
            if (!self::can($permission)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Get all permissions for a user
     */
    public static function getUserPermissions(?int $userId = null): array {
        $userId = $userId ?? currentUserId();
        if (!$userId) {
            return [];
        }
        
        // Check cache
        if (self::$permissionCache !== null && isset(self::$permissionCache[$userId])) {
            return self::$permissionCache[$userId];
        }
        
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.name
            FROM permissions p
            JOIN role_permission rp ON rp.permission_id = p.id
            JOIN user_role ur ON ur.role_id = rp.role_id
            WHERE ur.user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        
        $permissions = [];
        while ($row = $stmt->fetch()) {
            $permissions[] = $row['name'];
        }
        
        // Cache results
        if (self::$permissionCache === null) {
            self::$permissionCache = [];
        }
        self::$permissionCache[$userId] = $permissions;
        
        return $permissions;
    }
    
    /**
     * Get user's roles
     */
    public static function getUserRoles(?int $userId = null): array {
        $userId = $userId ?? currentUserId();
        if (!$userId) {
            return [];
        }
        
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT r.name, r.label
            FROM roles r
            JOIN user_role ur ON ur.role_id = r.id
            WHERE ur.user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Check if user has specific role
     */
    public static function hasRole(string $role, ?int $userId = null): bool {
        $userId = $userId ?? currentUserId();
        if (!$userId) {
            return false;
        }
        
        $roles = self::getUserRoles($userId);
        foreach ($roles as $r) {
            if ($r['name'] === $role) {
                return true;
            }
        }
        return false;
    }
}

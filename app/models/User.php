<?php
/**
 * User Model
 * Handles user data and authentication logic
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';

class User {
    
    /**
     * Find user by ID
     */
    public static function findById(int $id): ?array {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT id, email, name, phone, department_id, is_email_verified, status, created_at
            FROM users
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        
        return $user ?: null;
    }
    
    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?array {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT id, email, password_hash, name, phone, department_id, is_email_verified, status, created_at
            FROM users
            WHERE email = :email AND deleted_at IS NULL
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        
        return $user ?: null;
    }
    
    /**
     * Create new user
     */
    public static function create(array $data): array {
        $pdo = db();
        
        // Check if email already exists
        if (self::findByEmail($data['email'])) {
            return ['error' => 'Email already exists / البريد الإلكتروني موجود مسبقاً'];
        }
        
        // Hash password
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO users (email, password_hash, name, phone, department_id, status)
                VALUES (:email, :password_hash, :name, :phone, :department_id, 'active')
            ");
            
            $stmt->execute([
                ':email' => $data['email'],
                ':password_hash' => $passwordHash,
                ':name' => $data['name'],
                ':phone' => $data['phone'] ?? null,
                ':department_id' => $data['department_id'] ?? null
            ]);
            
            $userId = (int)$pdo->lastInsertId();
            
            // Assign default role (student)
            $roleId = self::getRoleIdByName($data['role'] ?? 'student');
            if ($roleId) {
                $stmt = $pdo->prepare("INSERT INTO user_role (user_id, role_id) VALUES (:user_id, :role_id)");
                $stmt->execute([':user_id' => $userId, ':role_id' => $roleId]);
            }
            
            $pdo->commit();
            
            return ['success' => true, 'user_id' => $userId];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('User creation error: ' . $e->getMessage());
            return ['error' => 'Failed to create user / فشل إنشاء المستخدم'];
        }
    }
    
    /**
     * Update user
     */
    public static function update(int $id, array $data): bool {
        $pdo = db();
        
        $fields = [];
        $params = [':id' => $id];
        
        if (isset($data['name'])) {
            $fields[] = "name = :name";
            $params[':name'] = $data['name'];
        }
        
        if (isset($data['phone'])) {
            $fields[] = "phone = :phone";
            $params[':phone'] = $data['phone'];
        }
        
        if (isset($data['department_id'])) {
            $fields[] = "department_id = :department_id";
            $params[':department_id'] = $data['department_id'];
        }
        
        if (isset($data['status'])) {
            $fields[] = "status = :status";
            $params[':status'] = $data['status'];
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id AND deleted_at IS NULL";
        $stmt = $pdo->prepare($sql);
        
        return $stmt->execute($params);
    }
    
    /**
     * Delete user (soft delete)
     */
    public static function delete(int $id): bool {
        $pdo = db();
        $stmt = $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    /**
     * Change password
     */
    public static function changePassword(int $userId, string $newPassword): bool {
        $pdo = db();
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        return $stmt->execute([':hash' => $passwordHash, ':id' => $userId]);
    }
    
    /**
     * Get user's role
     */
    public static function getRole(int $userId): ?string {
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
     * Get all users
     */
    public static function getAll(int $limit = 100, int $offset = 0): array {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT id, email, name, phone, department_id, status, created_at
            FROM users
            WHERE deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get role ID by name
     */
    private static function getRoleIdByName(string $roleName): ?int {
        $pdo = db();
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = :name");
        $stmt->execute([':name' => $roleName]);
        $row = $stmt->fetch();
        
        return $row ? (int)$row['id'] : null;
    }
}

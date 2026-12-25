<?php
/**
 * Authentication Controller
 * Handles login, register, logout, and password reset
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    
    /**
     * Show login form
     */
    public static function showLogin(): void {
        // Redirect if already logged in
        AuthMiddleware::redirectIfAuthenticated();
        
        require_once VIEWS_PATH . '/auth/login.php';
    }
    
    /**
     * Process login
     */
    public static function login(): void {
        if (!isPost()) {
            redirect(APP_URL . '/auth/login');
        }
        verifyCsrf();
        
        $email = trim(post('email', ''));
        $password = post('password', '');
        $remember = !empty(post('remember'));
        
        // Validation
        if (empty($email) || empty($password)) {
            setFlash('error', 'Email and password are required / البريد وكلمة المرور مطلوبة');
            redirect(APP_URL . '/auth/login');
        }
        
        // Rate limiting check
        if (self::tooManyAttempts()) {
            setFlash('error', 'Too many login attempts. Try again later / محاولات كثيرة، حاول لاحقاً');
            redirect(APP_URL . '/auth/login');
        }
        
        // Find user
        $user = User::findByEmail($email);
        
        if (!$user || !User::verifyPassword($password, $user['password_hash'])) {
            self::recordAttempt();
            setFlash('error', 'Invalid credentials / بيانات خاطئة');
            redirect(APP_URL . '/auth/login');
        }
        
        // Check if email is verified
        if (!$user['is_email_verified']) {
            setFlash('warning', 'Please verify your email first / يرجى تفعيل البريد الإلكتروني');
            redirect(APP_URL . '/auth/login');
        }
        
        // Check if account is active
        if ($user['status'] !== 'active') {
            setFlash('error', 'Account is inactive / الحساب غير نشط');
            redirect(APP_URL . '/auth/login');
        }
        
        // Login successful - create session
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['name'];
        
        // Get and store user role
        $role = User::getRole($user['id']);
        $_SESSION['user_role'] = $role ?? 'student';
        
        // Handle remember me
        if ($remember) {
            self::createRememberToken($user['id']);
        }
        
        // Log activity
        logActivity('User logged in', $user['id']);
        
        // Redirect based on role
        AuthMiddleware::redirectByRole($_SESSION['user_role']);
    }
    
    /**
     * Show registration form
     */
    public static function showRegister(): void {
        AuthMiddleware::redirectIfAuthenticated();
        
        require_once VIEWS_PATH . '/auth/register.php';
    }
    
    /**
     * Process registration
     */
    public static function register(): void {
        if (!isPost()) {
            redirect(APP_URL . '/auth/register');
        }
        verifyCsrf();
        
        $name = trim(post('name', ''));
        $email = trim(post('email', ''));
        $phone = trim(post('phone', ''));
        $password = post('password', '');
        $confirmPassword = post('confirm_password', '');
        
        // Validation
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Name is required / الاسم مطلوب';
        }
        
        if (empty($email) || !isValidEmail($email)) {
            $errors[] = 'Valid email is required / بريد إلكتروني صحيح مطلوب';
        }
        
        if (empty($password) || strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters / كلمة المرور 6 أحرف على الأقل';
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match / كلمات المرور غير متطابقة';
        }
        
        if (!empty($errors)) {
            setFlash('error', implode('<br>', $errors));
            redirect(APP_URL . '/auth/register');
        }
        
        // Create user
        $result = User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'role' => 'student' // Default role
        ]);
        
        if (isset($result['error'])) {
            setFlash('error', $result['error']);
            redirect(APP_URL . '/auth/register');
        }
        
        // Auto-verify email for now (in production, send verification email)
        $pdo = db();
        $stmt = $pdo->prepare("UPDATE users SET is_email_verified = 1 WHERE id = :id");
        $stmt->execute([':id' => $result['user_id']]);
        
        logActivity('User registered', $result['user_id']);
        
        setFlash('success', 'Registration successful! Please login / تم التسجيل بنجاح');
        redirect(APP_URL . '/auth/login');
    }
    
    /**
     * Logout
     */
    public static function logout(): void {
        if (!isPost()) {
            redirect(APP_URL . '/');
        }
        verifyCsrf();

        $userId = currentUserId();

        // Clear remember token
        if ($userId) {
            $pdo = db();
            $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
            $stmt->execute([':id' => $userId]);

            logActivity('User logged out', $userId);
        }

        // Clear remember-me cookie
        setcookie('remember_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => SESSION_SECURE,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        // Destroy session
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        redirect(APP_URL . '/auth/login');
    }
    
    /**
     * Check if too many login attempts
     */
    private static function tooManyAttempts(): bool {
        $ip = getUserIP();
        $pdo = db();
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM login_attempts
            WHERE ip_address = :ip
            AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $stmt->execute([':ip' => $ip]);
        $row = $stmt->fetch();
        
        return $row && $row['count'] >= 5;
    }
    
    /**
     * Record login attempt
     */
    private static function recordAttempt(): void {
        $ip = getUserIP();
        $pdo = db();
        
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address) VALUES (:ip)");
        $stmt->execute([':ip' => $ip]);
    }
    
    /**
     * Create remember me token
     */
    private static function createRememberToken(int $userId): void {
        $token = generateToken(32);
        $pdo = db();
        
        $stmt = $pdo->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
        $stmt->execute([':token' => $token, ':id' => $userId]);
        
        setcookie('remember_token', $token, [
            'expires' => time() + (30 * 24 * 60 * 60), // 30 days
            'path' => '/',
            'secure' => SESSION_SECURE,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
}

<?php
declare(strict_types=1);

/**
 * healthcheck.php
 * Self-contained CLI health-checker & bootstrapper for a PHP + MySQL lecture platform.
 */

// -----------------------------
// Bootstrap & Console Helpers
// -----------------------------

$startTime = microtime(true);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

// Enable ANSI colors on Windows where possible
if (DIRECTORY_SEPARATOR === '\\') {
    if (function_exists('sapi_windows_vt100_support')) {
        @sapi_windows_vt100_support(STDOUT, true);
        @sapi_windows_vt100_support(STDERR, true);
    }
}

const COLOR_RESET = "\033[0m";
const COLOR_GREEN = "\033[32m";
const COLOR_RED   = "\033[31m";
const COLOR_YELLOW = "\033[33m";
const SYMBOL_OK = "✓";
const SYMBOL_FAIL = "✗";
const SYMBOL_WARN = "⚠";

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function status_line(string $status, string $message, string $color): void
{
    out(sprintf("%s%s%s %s", $color, $status, COLOR_RESET, $message));
}

function ok(string $message): void
{
    status_line(SYMBOL_OK, $message, COLOR_GREEN);
}

function fail(string $message): void
{
    status_line(SYMBOL_FAIL, $message, COLOR_RED);
}

function warn(string $message): void
{
    status_line(SYMBOL_WARN, $message, COLOR_YELLOW);
}

function hard_fail(string $message, int $code = 1): void
{
    fail($message);
    $elapsed = microtime(true) - $GLOBALS['startTime'];
    out(sprintf("Elapsed: %.3f seconds", $elapsed));
    exit($code);
}

// -----------------------------
// 1. Environment Checks
// -----------------------------

out("=== PHP / Environment Checks ===");

if (PHP_VERSION_ID < 80000) {
    hard_fail("PHP 8.0 or higher is required. Current: " . PHP_VERSION);
}
ok("PHP version OK: " . PHP_VERSION);

if (!extension_loaded('pdo') || !extension_loaded('pdo_mysql')) {
    hard_fail("Required extension 'pdo_mysql' is not loaded.");
}
ok("PDO and pdo_mysql extensions are loaded.");

// -----------------------------
// 2. Paths & Permissions
// -----------------------------

out(PHP_EOL . "=== Filesystem Structure & Permissions ===");

$rootDir = realpath(__DIR__);
if ($rootDir === false) {
    hard_fail("Unable to resolve project root directory.");
}

$paths = [
    'env_file'        => $rootDir . DIRECTORY_SEPARATOR . '.env',
    'backend_dir'     => $rootDir . DIRECTORY_SEPARATOR . 'backend',
    'config_dir'      => $rootDir . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'config',
    'config_file'     => $rootDir . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php',
    'uploads_dir'     => $rootDir . DIRECTORY_SEPARATOR . 'uploads',
    'logs_dir'        => $rootDir . DIRECTORY_SEPARATOR . 'logs',
    'sql_dir'         => $rootDir . DIRECTORY_SEPARATOR . 'sql',
    'schema_file'     => $rootDir . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema.sql',
    'seed_file'       => $rootDir . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'seed.sql',
];

$dirTargets = [
    $paths['backend_dir'],
    $paths['config_dir'],
    $paths['uploads_dir'],
    $paths['logs_dir'],
    $paths['sql_dir'],
];

foreach ($dirTargets as $dir) {
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true)) {
            hard_fail("Failed to create directory: {$dir}");
        }
        ok("Created directory: {$dir}");
    } else {
        ok("Directory exists: {$dir}");
    }

    // Set permissions 755 where possible (no-op on Windows)
    if (DIRECTORY_SEPARATOR !== '\\') {
        if (!@chmod($dir, 0755)) {
            warn("Unable to chmod 755 for directory: {$dir}");
        } else {
            ok("Directory permissions set to 755: {$dir}");
        }
    }
}

// Ensure uploads & logs are writable
foreach (['uploads_dir', 'logs_dir'] as $key) {
    $dir = $paths[$key];
    if (!is_writable($dir)) {
        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($dir, 0755);
        }
    }
    if (!is_writable($dir)) {
        hard_fail("Directory not writable: {$dir}");
    }
    ok("Directory writable: {$dir}");
}

// -----------------------------
// 3. .env Creation / Load
// -----------------------------

out(PHP_EOL . "=== .env File ===");

if (!file_exists($paths['env_file'])) {
    $defaultJwtSecret = bin2hex(random_bytes(32));
    $envTemplate = <<<ENV
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=unigate
DB_USER=root
DB_PASS=

APP_URL=http://localhost
APP_ENV=local
APP_DEBUG=true

MAIL_HOST=localhost
MAIL_PORT=1025
MAIL_USER=null
MAIL_PASS=null

BCRYPT_COST=12
JWT_SECRET={$defaultJwtSecret}

ENV;
    if (file_put_contents($paths['env_file'], $envTemplate) === false) {
        hard_fail("Failed to write .env file: {$paths['env_file']}");
    }
    ok("Created .env file with default template.");
} else {
    ok(".env file exists.");
}

// Set permissions 644 on files where possible
function ensure_file_permissions(string $file): void
{
    if (DIRECTORY_SEPARATOR === '\\') {
        return;
    }
    if (file_exists($file) && is_file($file)) {
        if (!@chmod($file, 0644)) {
            warn("Unable to chmod 644 for file: {$file}");
        } else {
            ok("File permissions set to 644: {$file}");
        }
    }
}
ensure_file_permissions($paths['env_file']);

// Load .env
$env = @parse_ini_file($paths['env_file'], false, INI_SCANNER_TYPED);
if ($env === false) {
    hard_fail("Failed to parse .env file. Check syntax.");
}

$requiredEnv = [
    'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS',
    'APP_URL', 'APP_ENV', 'APP_DEBUG',
    'MAIL_HOST', 'MAIL_PORT', 'MAIL_USER', 'MAIL_PASS',
    'BCRYPT_COST', 'JWT_SECRET',
];

foreach ($requiredEnv as $key) {
    if (!array_key_exists($key, $env) || $env[$key] === null || $env[$key] === '') {
        warn("ENV key missing or empty: {$key}");
    }
}

$bcryptCost = isset($env['BCRYPT_COST']) && (int)$env['BCRYPT_COST'] >= 4 ? (int)$env['BCRYPT_COST'] : 12;
$jwtSecret = (string)($env['JWT_SECRET'] ?? 'changeme');

// -----------------------------
// 4. config.php Creation
// -----------------------------

out(PHP_EOL . "=== backend/config/config.php ===");

if (!file_exists($paths['config_file'])) {
    $configPhp = <<<'PHP'
<?php
declare(strict_types=1);

$envPath = __DIR__ . '/../../.env';
if (!is_file($envPath)) {
    throw new RuntimeException('.env file not found at ' . $envPath);
}
$env = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
if ($env === false) {
    throw new RuntimeException('Failed to parse .env file.');
}

define('UPLOAD_DIR', __DIR__ . '/../../uploads');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);
define('BCRYPT_COST', isset($env['BCRYPT_COST']) ? (int)$env['BCRYPT_COST'] : 12);
define('JWT_SECRET', isset($env['JWT_SECRET']) ? (string)$env['JWT_SECRET'] : 'changeme');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $envPath = __DIR__ . '/../../.env';
    $env = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
    if ($env === false) {
        throw new RuntimeException('Failed to parse .env file.');
    }

    $host = $env['DB_HOST'] ?? '127.0.0.1';
    $port = (int)($env['DB_PORT'] ?? 3306);
    $name = $env['DB_NAME'] ?? 'unigate';
    $user = $env['DB_USER'] ?? 'root';
    $pass = $env['DB_PASS'] ?? '';

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

PHP;
    if (file_put_contents($paths['config_file'], $configPhp) === false) {
        hard_fail("Failed to write config.php: {$paths['config_file']}");
    }
    ok("Created backend/config/config.php.");
} else {
    ok("config.php exists.");
}
ensure_file_permissions($paths['config_file']);

// -----------------------------
// 5. SQL Files (schema.sql, seed.sql)
// -----------------------------

out(PHP_EOL . "=== SQL Files ===");

$schemaSql = <<<'SQL'
-- Schema for lecture platform (MySQL 8+, InnoDB, utf8mb4)

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permission (
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permission_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_role_permission_permission
        FOREIGN KEY (permission_id) REFERENCES permissions(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    code VARCHAR(50) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NULL,
    department_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_users_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_users_role_department ON users (role_id, department_id);

CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id INT UNSIGNED NULL,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    status ENUM('active','archived') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_subjects_code UNIQUE (code),
    CONSTRAINT fk_subjects_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_subjects_department ON subjects (department_id);

CREATE TABLE IF NOT EXISTS lectures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    professor_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    scheduled_at DATETIME NULL,
    status ENUM('draft','published','cancelled') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lectures_subject
        FOREIGN KEY (subject_id) REFERENCES subjects(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lectures_professor
        FOREIGN KEY (professor_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_lectures_subject_status ON lectures (subject_id, status);

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_activity_logs_user_created_at ON activity_logs (user_id, created_at);
SQL;

$seedSql = <<<'SQL'
-- Seed data for lecture platform

INSERT IGNORE INTO roles (name) VALUES
('guest'),
('student'),
('professor'),
('admin');

INSERT IGNORE INTO permissions (name) VALUES
('manage-users'),
('manage-departments'),
('manage-subjects'),
('manage-lectures'),
('view-reports');
SQL;

if (!file_exists($paths['schema_file'])) {
    if (file_put_contents($paths['schema_file'], $schemaSql) === false) {
        hard_fail("Failed to write schema.sql: {$paths['schema_file']}");
    }
    ok("Created sql/schema.sql");
} else {
    ok("schema.sql exists.");
}
ensure_file_permissions($paths['schema_file']);

if (!file_exists($paths['seed_file'])) {
    if (file_put_contents($paths['seed_file'], $seedSql) === false) {
        hard_fail("Failed to write seed.sql: {$paths['seed_file']}");
    }
    ok("Created sql/seed.sql");
} else {
    ok("seed.sql exists.");
}
ensure_file_permissions($paths['seed_file']);

// -----------------------------
// 6. Database Bootstrap
// -----------------------------

out(PHP_EOL . "=== Database Bootstrap ===");

$dbHost = (string)($env['DB_HOST'] ?? '127.0.0.1');
$dbPort = (int)($env['DB_PORT'] ?? 3306);
$dbName = (string)($env['DB_NAME'] ?? 'unigate');
$dbUser = (string)($env['DB_USER'] ?? 'root');
$dbPass = (string)($env['DB_PASS'] ?? '');

try {
    // Create database if not exists (connect without DB name)
    $dsnServer = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, $dbPort);
    $pdoServer = new PDO($dsnServer, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdoServer->exec(
        'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbName) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    ok("Database ensured: {$dbName}");

    // Connect to the database
    $dsnDb = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    $pdo = new PDO($dsnDb, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    ok("Connected to database: {$dbName}");

} catch (Throwable $e) {
    hard_fail("Database connection or creation failed: " . $e->getMessage());
}

// Apply schema SQL (idempotent)
try {
    $pdo->beginTransaction();
    foreach (explode(";\n", $schemaSql) as $stmt) {
        $trim = trim($stmt);
        if ($trim === '' || strpos($trim, '--') === 0) {
            continue;
        }
        $pdo->exec($stmt . ';');
    }
    $pdo->commit();
    ok("Schema applied successfully.");
} catch (Throwable $e) {
    $pdo->rollBack();
    hard_fail("Applying schema failed: " . $e->getMessage());
}

// Ensure deleted_at column exists in users (soft-delete)
try {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'deleted_at'");
    $stmt->execute();
    if ($stmt->fetch() === false) {
        $pdo->exec("ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL AFTER updated_at");
        ok("Added users.deleted_at column for soft-deletes.");
    } else {
        ok("users.deleted_at column already exists.");
    }
} catch (Throwable $e) {
    hard_fail("Failed to ensure users.deleted_at column: " . $e->getMessage());
}

// -----------------------------
// 7. Seed Data & RBAC
// -----------------------------

out(PHP_EOL . "=== RBAC & Seed Data ===");

try {
    // Seed roles
    $roles = ['guest', 'student', 'professor', 'admin'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO roles (name) VALUES (:name)");
    foreach ($roles as $role) {
        $stmt->execute([':name' => $role]);
    }
    ok("Roles seeded (idempotent).");

    // Seed permissions
    $permissions = [
        'manage-users',
        'manage-departments',
        'manage-subjects',
        'manage-lectures',
        'view-reports',
    ];
    $stmtPerm = $pdo->prepare("INSERT IGNORE INTO permissions (name) VALUES (:name)");
    foreach ($permissions as $perm) {
        $stmtPerm->execute([':name' => $perm]);
    }
    ok("Permissions seeded (idempotent).");

    // Fetch role IDs
    $roleIds = [];
    $rs = $pdo->query("SELECT id, name FROM roles");
    foreach ($rs as $row) {
        $roleIds[$row['name']] = (int)$row['id'];
    }

    // Fetch permission IDs
    $permIds = [];
    $ps = $pdo->query("SELECT id, name FROM permissions");
    foreach ($ps as $row) {
        $permIds[$row['name']] = (int)$row['id'];
    }

    // Role-permission assignments
    $rolePermMap = [
        'admin' => [
            'manage-users',
            'manage-departments',
            'manage-subjects',
            'manage-lectures',
            'view-reports',
        ],
        'professor' => [
            'manage-lectures',
            'view-reports',
        ],
        'student' => [
            'view-reports',
        ],
        // guest => no special permissions
    ];

    $stmtRp = $pdo->prepare("
        INSERT IGNORE INTO role_permission (role_id, permission_id)
        VALUES (:role_id, :permission_id)
    ");

    foreach ($rolePermMap as $roleName => $permList) {
        if (!isset($roleIds[$roleName])) {
            continue;
        }
        $roleId = $roleIds[$roleName];
        foreach ($permList as $permName) {
            if (!isset($permIds[$permName])) {
                continue;
            }
            $stmtRp->execute([
                ':role_id' => $roleId,
                ':permission_id' => $permIds[$permName],
            ]);
        }
    }
    ok("Role-permission mappings seeded (idempotent).");

    // Seed admin user
    $adminEmail = 'admin@site.com';
    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $stmtCheck->execute([':email' => $adminEmail]);
    $admin = $stmtCheck->fetch();

    if ($admin === false) {
        $adminRoleId = $roleIds['admin'] ?? null;
        $passwordHash = password_hash('12345678', PASSWORD_BCRYPT, ['cost' => $bcryptCost]);

        $stmtInsert = $pdo->prepare("
            INSERT INTO users (role_id, department_id, name, email, password, status, created_at)
            VALUES (:role_id, NULL, :name, :email, :password, 'active', NOW())
        ");
        $stmtInsert->execute([
            ':role_id'  => $adminRoleId,
            ':name'     => 'Administrator',
            ':email'    => $adminEmail,
            ':password' => $passwordHash,
        ]);
        ok("Admin user created: {$adminEmail} / 12345678");
    } else {
        ok("Admin user already exists: {$adminEmail}");
    }

} catch (Throwable $e) {
    hard_fail("Seeding data failed: " . $e->getMessage());
}

// -----------------------------
// 8. Final Sanity Checks & Report
// -----------------------------

out(PHP_EOL . "=== Final Sanity Checks ===");

try {
    // Check that foreign key checks are enabled
    $rs = $pdo->query("SELECT @@FOREIGN_KEY_CHECKS AS fk");
    $row = $rs->fetch();
    if ($row && (int)$row['fk'] === 1) {
        ok("Foreign key checks are enabled.");
    } else {
        warn("Foreign key checks are not enabled (@@FOREIGN_KEY_CHECKS != 1).");
    }
} catch (Throwable $e) {
    warn("Unable to verify foreign key checks: " . $e->getMessage());
}

// Summary
$elapsed = microtime(true) - $startTime;
out(PHP_EOL . "=== Healthcheck Complete ===");
ok("All checks and bootstrapping steps completed.");
out(sprintf("Elapsed: %.3f seconds", $elapsed));

exit(0);
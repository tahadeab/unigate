<?php
/**
 * Database Setup Script
 * Creates database, runs schema, and seeds data
 * Run from command line: php database-setup.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    die("This script must be run from command line\n");
}

echo "\n=== UniGate Database Setup ===\n\n";

// Load environment: real environment variables take precedence over .env
$envPath = __DIR__ . '/.env';
$env = [];
if (file_exists($envPath)) {
    $parsedEnv = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
    if ($parsedEnv === false) {
        die("ERROR: Failed to parse .env file\n");
    }
    $env = $parsedEnv;
}

$envValue = static function (string $key, $default) use ($env) {
    if (array_key_exists($key, $env)) {
        return $env[$key];
    }
    $value = getenv($key);
    return $value === false ? $default : $value;
};

$dbHost = (string)$envValue('DB_HOST', '127.0.0.1');
$dbPort = (int)$envValue('DB_PORT', 3306);
$dbName = (string)$envValue('DB_NAME', 'unigate');
$dbUser = (string)$envValue('DB_USER', 'root');
$dbPass = (string)$envValue('DB_PASS', '');

echo "Database Settings:\n";
echo "  Host: $dbHost:$dbPort\n";
echo "  Database: $dbName\n";
echo "  User: $dbUser\n\n";

try {
    // Connect to MySQL server (without database)
    $dsn = "mysql:host=$dbHost;port=$dbPort;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbName' created/verified\n";
    
    // Connect to the database
    $pdo->exec("USE `$dbName`");
    echo "✓ Switched to database '$dbName'\n\n";
    
    // Run schema.sql
    echo "Running schema.sql...\n";
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    if (!$schema) {
        throw new Exception("Failed to read schema.sql");
    }
    
    // Strip comment lines, split by semicolons and execute each statement
    $splitStatements = static function (string $sql): array {
        $lines = preg_split('/\R/', $sql) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            if (str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $clean[] = $line;
        }
        $joined = implode("\n", $clean);
        return array_values(array_filter(array_map('trim', explode(';', $joined)), static fn (string $s): bool => $s !== ''));
    };
    foreach ($splitStatements($schema) as $stmt) {
        $pdo->exec($stmt);
    }
    echo "✓ Schema created successfully\n\n";
    
    // Run seeds.sql
    echo "Running seeds.sql...\n";
    $seeds = file_get_contents(__DIR__ . '/database/seeds.sql');
    if (!$seeds) {
        throw new Exception("Failed to read seeds.sql");
    }
    
    foreach ($splitStatements($seeds) as $stmt) {
        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            // Ignore duplicate entry errors for IGNORE statements
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
    }
    echo "✓ Seed data inserted successfully\n\n";
    
    // Verify tables
    echo "Verifying tables...\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ Found " . count($tables) . " tables: " . implode(', ', $tables) . "\n\n";
    
    // Check admin user
    $admin = $pdo->query("SELECT email FROM users WHERE email = 'admin@unigate.com'")->fetch();
    if ($admin) {
        echo "✓ Admin user exists: admin@unigate.com\n";
        echo "  Default password: password123\n\n";
    }
    
    echo "=== Setup Complete! ===\n\n";
    echo "You can now access UniGate at: " . ($env['APP_URL'] ?? 'http://localhost/UniGate') . "\n\n ";
    echo "Test accounts:\n";
    echo "  Admin: admin@unigate.com / password123\n";
    echo "  Student: student@unigate.com / student123\n";
    echo "  Professor: professor@unigate.com / professor123\n\n";
    
} catch (PDOException $e) {
    echo "\n✗ Database error: " . $e->getMessage() . "\n\n";
    exit(1);
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n\n";
    exit(1);
}

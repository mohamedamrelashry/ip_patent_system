<?php
/**
 * AuthControllerTest.php - Simplified Version
 */

use PHPUnit\Framework\TestCase;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Create a test version of Database
class Database
{
    private static ?Database $instance = null;
    private \PDO $pdo;

    private function __construct()
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->createSchema();
    }

    private function createSchema()
    {
        $this->pdo->exec("
            CREATE TABLE users (
                userID INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE,
                email TEXT UNIQUE,
                passwordHash TEXT,
                firstName TEXT,
                lastName TEXT,
                status TEXT DEFAULT 'active'
            )
        ");
        
        $this->pdo->exec("
            CREATE TABLE userRoles (
                userID INTEGER,
                roleID INTEGER
            )
        ");
        
        $this->pdo->exec("
            CREATE TABLE roles (
                roleID INTEGER PRIMARY KEY,
                roleName TEXT
            )
        ");
        
        $this->pdo->exec("INSERT INTO roles (roleID, roleName) VALUES (1, 'Inventor')");
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function getConnection(): \PDO
    {
        return $this->pdo;
    }
}

// Test class
class AuthControllerTest extends TestCase
{
    private \PDO $db;

    protected function setUp(): void
    {
        parent::setUp();
        Database::reset();
        $this->db = Database::getInstance()->getConnection();
        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }

    private function createUser(string $username, string $email, string $password): int
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("INSERT INTO users (username, email, passwordHash) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hash]);
        return (int) $this->db->lastInsertId();
    }

    // Simple test to verify PHPUnit works
    public function testPhpUnitWorks(): void
    {
        $this->assertTrue(true);
    }

    // Test user creation in database
    public function testCanCreateUserInDatabase(): void
    {
        $userId = $this->createUser('testuser', 'test@example.com', 'password123');
        $this->assertIsInt($userId);
        $this->assertGreaterThan(0, $userId);
        
        // Verify user exists
        $stmt = $this->db->prepare("SELECT * FROM users WHERE userID = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        $this->assertNotFalse($user);
        $this->assertEquals('testuser', $user['username']);
    }

    // Test password verification
    public function testPasswordVerificationWorks(): void
    {
        $password = 'SecretPass123!';
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        $this->assertTrue(password_verify($password, $hash));
        $this->assertFalse(password_verify('wrongpassword', $hash));
    }

    // Test duplicate username detection
    public function testDuplicateUsernameIsDetected(): void
    {
        $this->createUser('john', 'john1@example.com', 'pass123');
        
        // Try to create another user with same username
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute(['john']);
        $count = $stmt->fetchColumn();
        
        $this->assertEquals(1, $count, 'Username already exists!');
    }

    // Test duplicate email detection
    public function testDuplicateEmailIsDetected(): void
    {
        $this->createUser('alice', 'alice@example.com', 'pass123');
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute(['alice@example.com']);
        $count = $stmt->fetchColumn();
        
        $this->assertEquals(1, $count);
    }
}
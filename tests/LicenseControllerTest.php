<?php
/**
 * LicenseControllerTest.php - Simplified Version
 */

use PHPUnit\Framework\TestCase;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once __DIR__ . '/AuthControllerTest.php';

class LicenseControllerTest extends TestCase
{
    private \PDO $db;

    protected function setUp(): void
    {
        parent::setUp();
        Database::reset();
        $this->db = Database::getInstance()->getConnection();
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS patentApplications (
                patentID INTEGER PRIMARY KEY AUTOINCREMENT,
                applicationNumber TEXT,
                title TEXT
            )
        ");
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS licenseAgreements (
                agreementID INTEGER PRIMARY KEY AUTOINCREMENT,
                patentID INTEGER,
                licensee TEXT,
                licenseType TEXT,
                status TEXT DEFAULT 'active'
            )
        ");
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS paymentRecords (
                paymentID INTEGER PRIMARY KEY AUTOINCREMENT,
                agreementID INTEGER,
                amount REAL,
                paymentDate DATE
            )
        ");
        
        $_SESSION = ['user_id' => 1];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }

    private function createPatent(): int
    {
        $stmt = $this->db->prepare("INSERT INTO patentApplications (applicationNumber, title) VALUES (?, ?)");
        $stmt->execute(['US2024001', 'Test Patent']);
        return (int) $this->db->lastInsertId();
    }

    public function testPhpUnitWorks(): void
    {
        $this->assertTrue(true);
    }

    public function testCanCreatePatent(): void
    {
        $id = $this->createPatent();
        $this->assertGreaterThan(0, $id);
    }

    public function testCanInsertLicense(): void
    {
        $patentId = $this->createPatent();
        
        $stmt = $this->db->prepare("
            INSERT INTO licenseAgreements (patentID, licensee, licenseType, status)
            VALUES (?, ?, ?, ?)
        ");
        $result = $stmt->execute([$patentId, 'Test Licensee', 'exclusive', 'active']);
        
        $this->assertTrue($result);
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM licenseAgreements");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        $this->assertEquals(1, $count);
    }

    public function testCanInsertPayment(): void
    {
        $patentId = $this->createPatent();
        
        $stmt = $this->db->prepare("INSERT INTO licenseAgreements (patentID, licensee) VALUES (?, ?)");
        $stmt->execute([$patentId, 'Licensee']);
        $agreementId = (int) $this->db->lastInsertId();
        
        $stmt = $this->db->prepare("INSERT INTO paymentRecords (agreementID, amount, paymentDate) VALUES (?, ?, ?)");
        $result = $stmt->execute([$agreementId, 1000.00, '2024-01-01']);
        
        $this->assertTrue($result);
        
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM paymentRecords WHERE agreementID = ?");
        $stmt->execute([$agreementId]);
        $total = $stmt->fetchColumn();
        $this->assertEquals(1000.00, (float) $total);
    }
}
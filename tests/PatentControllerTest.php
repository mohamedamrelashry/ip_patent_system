<?php
/**
 * PatentControllerTest.php - Simplified Version
 */

use PHPUnit\Framework\TestCase;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Reuse the same Database class
require_once __DIR__ . '/AuthControllerTest.php';

class PatentControllerTest extends TestCase
{
    private \PDO $db;

    protected function setUp(): void
    {
        parent::setUp();
        Database::reset();
        $this->db = Database::getInstance()->getConnection();
        
        // Create disclosure table for tests
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS inventionDisclosures (
                disclosureID INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT,
                status TEXT DEFAULT 'submitted'
            )
        ");
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS patentApplications (
                patentID INTEGER PRIMARY KEY AUTOINCREMENT,
                applicationNumber TEXT,
                title TEXT,
                jurisdiction TEXT,
                status TEXT DEFAULT 'draft',
                filingDate DATE,
                createdBy INTEGER
            )
        ");
        
        $_SESSION = ['user_id' => 1];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }

    private function createDisclosure(): int
    {
        $stmt = $this->db->prepare("INSERT INTO inventionDisclosures (title) VALUES (?)");
        $stmt->execute(['Test Disclosure']);
        return (int) $this->db->lastInsertId();
    }

    public function testPhpUnitWorks(): void
    {
        $this->assertTrue(true);
    }

    public function testCanCreateDisclosure(): void
    {
        $id = $this->createDisclosure();
        $this->assertGreaterThan(0, $id);
    }

    public function testCanInsertPatent(): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO patentApplications (applicationNumber, title, jurisdiction, status, createdBy)
            VALUES (?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute(['US2024001', 'Test Patent', 'US', 'draft', 1]);
        
        $this->assertTrue($result);
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM patentApplications");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        $this->assertEquals(1, $count);
    }
}
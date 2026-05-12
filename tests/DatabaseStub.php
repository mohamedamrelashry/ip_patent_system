<?php
/**
 * DatabaseStub.php
 * 
 * In-memory SQLite database stub for testing
 * Used by all test files instead of the real MySQL database
 */

class Database
{
    private static ?Database $instance = null;
    private \PDO $pdo;

    private function __construct()
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $this->createSchema();
    }

    private function createSchema(): void
    {
        // Users table
        $this->pdo->exec("
            CREATE TABLE users (
                userID      INTEGER PRIMARY KEY AUTOINCREMENT,
                username    TEXT UNIQUE NOT NULL,
                email       TEXT UNIQUE NOT NULL,
                passwordHash TEXT NOT NULL,
                firstName   TEXT,
                lastName    TEXT,
                department  TEXT,
                phone       TEXT,
                status      TEXT DEFAULT 'active',
                lastLogin   DATETIME,
                created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Roles table
        $this->pdo->exec("
            CREATE TABLE roles (
                roleID   INTEGER PRIMARY KEY,
                roleName TEXT NOT NULL
            )
        ");

        // UserRoles table
        $this->pdo->exec("
            CREATE TABLE userRoles (
                userID  INTEGER,
                roleID  INTEGER,
                PRIMARY KEY (userID, roleID)
            )
        ");

        // Permissions table
        $this->pdo->exec("
            CREATE TABLE permissions (
                permissionID   INTEGER PRIMARY KEY,
                permissionName TEXT NOT NULL
            )
        ");

        // RolePermissions table
        $this->pdo->exec("
            CREATE TABLE rolePermissions (
                roleID       INTEGER,
                permissionID INTEGER,
                PRIMARY KEY (roleID, permissionID)
            )
        ");

        // Invention Disclosures table
        $this->pdo->exec("
            CREATE TABLE inventionDisclosures (
                disclosureID INTEGER PRIMARY KEY AUTOINCREMENT,
                title        TEXT NOT NULL,
                description  TEXT,
                status       TEXT DEFAULT 'draft',
                submittedBy  INTEGER,
                submittedAt  DATETIME,
                reviewedBy   INTEGER,
                reviewedAt   DATETIME,
                ipcID        INTEGER,
                timestampHash TEXT,
                created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Patent Applications table
        $this->pdo->exec("
            CREATE TABLE patentApplications (
                patentID          INTEGER PRIMARY KEY AUTOINCREMENT,
                applicationNumber TEXT NOT NULL,
                title             TEXT NOT NULL,
                abstract          TEXT,
                jurisdiction      TEXT,
                status            TEXT DEFAULT 'draft',
                priorityDate      DATE,
                filingDate        DATE,
                grantDate         DATE,
                expirationDate    DATE,
                disclosureID      INTEGER,
                createdBy         INTEGER,
                created_at        DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Claims table
        $this->pdo->exec("
            CREATE TABLE claims (
                claimID     INTEGER PRIMARY KEY AUTOINCREMENT,
                patentID    INTEGER,
                claimNumber INTEGER,
                claimText   TEXT,
                isIndependent INTEGER DEFAULT 0
            )
        ");

        // License Agreements table
        $this->pdo->exec("
            CREATE TABLE licenseAgreements (
                agreementID       INTEGER PRIMARY KEY AUTOINCREMENT,
                patentID          INTEGER,
                licensee          TEXT NOT NULL,
                territory         TEXT,
                licenseType       TEXT,
                startDate         DATE,
                expirationDate    DATE,
                royaltyRate       REAL,
                royaltyBasis      TEXT,
                status            TEXT DEFAULT 'active',
                allowsSublicensing INTEGER DEFAULT 0,
                minimumRoyalty    REAL,
                notes             TEXT,
                created_at        DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Payment Records table
        $this->pdo->exec("
            CREATE TABLE paymentRecords (
                paymentID     INTEGER PRIMARY KEY AUTOINCREMENT,
                agreementID   INTEGER NOT NULL,
                amount        REAL NOT NULL,
                paymentDate   DATE NOT NULL,
                paymentMethod TEXT,
                transactionID TEXT,
                created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Deadlines table
        $this->pdo->exec("
            CREATE TABLE deadlines (
                deadlineID   INTEGER PRIMARY KEY AUTOINCREMENT,
                patentID     INTEGER,
                deadlineType TEXT,
                dueDate      DATE,
                description  TEXT,
                status       TEXT DEFAULT 'pending',
                completedDate DATE
            )
        ");

        // Seed roles
        $this->pdo->exec("
            INSERT OR IGNORE INTO roles (roleID, roleName) VALUES 
            (1, 'Inventor'),
            (2, 'Patent Attorney'),
            (3, 'IP Manager'),
            (4, 'Admin')
        ");

        // Seed permissions
        $this->pdo->exec("
            INSERT OR IGNORE INTO permissions (permissionID, permissionName) VALUES 
            (1, 'VIEW_PATENT'),
            (2, 'CREATE_PATENT'),
            (3, 'EDIT_PATENT'),
            (4, 'DELETE_PATENT'),
            (5, 'SUBMIT_DISCLOSURE'),
            (6, 'VIEW_DISCLOSURE'),
            (7, 'MANAGE_LICENSES'),
            (8, 'MANAGE_DEADLINES'),
            (9, 'ADMIN_ACCESS')
        ");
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
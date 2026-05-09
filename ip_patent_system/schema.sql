-- ===================================== 
-- IP & PATENT TRACKING SYSTEM DATABASE
-- ===================================== 
-- Created: 2026-05-01
-- Updated: 2026-05-07
-- Purpose: Comprehensive patent and IP management system
-- Includes all 42 functional requirements

-- ===================================== 
-- USERS & AUTHENTICATION
-- ===================================== 
CREATE TABLE IF NOT EXISTS users (
  userID INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) UNIQUE NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  passwordHash VARCHAR(255) NOT NULL,
  firstName VARCHAR(100),
  lastName VARCHAR(100),
  department VARCHAR(100),
  phone VARCHAR(20),
  organization VARCHAR(255),
  entitySize ENUM('large', 'small', 'micro') DEFAULT 'large',
  twofa_secret VARCHAR(255) NULL,
  twofa_enabled BOOLEAN DEFAULT FALSE,
  status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  lastLogin TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- ROLES & PERMISSIONS
-- ===================================== 
CREATE TABLE IF NOT EXISTS roles (
  roleID INT AUTO_INCREMENT PRIMARY KEY,
  roleName VARCHAR(50) UNIQUE NOT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  permissionID INT AUTO_INCREMENT PRIMARY KEY,
  permissionName VARCHAR(100) UNIQUE NOT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS userRoles (
  userID INT NOT NULL,
  roleID INT NOT NULL,
  assignedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (userID, roleID),
  FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE CASCADE,
  FOREIGN KEY (roleID) REFERENCES roles(roleID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rolePermissions (
  roleID INT NOT NULL,
  permissionID INT NOT NULL,
  PRIMARY KEY (roleID, permissionID),
  FOREIGN KEY (roleID) REFERENCES roles(roleID) ON DELETE CASCADE,
  FOREIGN KEY (permissionID) REFERENCES permissions(permissionID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- CORE PATENT MANAGEMENT TABLES
-- ===================================== 
CREATE TABLE IF NOT EXISTS ipcTaxonomy (
  ipcID INT AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(100) NOT NULL,
  subCategory VARCHAR(100),
  level INT,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventionDisclosures (
  disclosureID INT AUTO_INCREMENT PRIMARY KEY,
  ipcID INT,
  title VARCHAR(255) NOT NULL,
  description LONGTEXT,
  status ENUM('draft', 'submitted', 'under_review', 'approved', 'rejected') DEFAULT 'draft',
  submittedBy INT NOT NULL,
  submittedAt TIMESTAMP NULL,
  reviewedBy INT,
  reviewedAt TIMESTAMP NULL,
  reviewComments LONGTEXT,
  firstToFileDate DATE,
  timestampHash VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (ipcID) REFERENCES ipcTaxonomy(ipcID) ON DELETE SET NULL,
  FOREIGN KEY (submittedBy) REFERENCES users(userID) ON DELETE RESTRICT,
  FOREIGN KEY (reviewedBy) REFERENCES users(userID) ON DELETE SET NULL,
  INDEX idx_status (status),
  INDEX idx_submittedBy (submittedBy),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventors (
  inventorID INT AUTO_INCREMENT PRIMARY KEY,
  userID INT,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  department VARCHAR(255),
  organization VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL,
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS disclosureContributions (
  contributionID INT AUTO_INCREMENT PRIMARY KEY,
  disclosureID INT NOT NULL,
  inventorID INT NOT NULL,
  percentage FLOAT DEFAULT 0,
  role VARCHAR(100),
  FOREIGN KEY (disclosureID) REFERENCES inventionDisclosures(disclosureID) ON DELETE CASCADE,
  FOREIGN KEY (inventorID) REFERENCES inventors(inventorID) ON DELETE CASCADE,
  UNIQUE KEY unique_disclosure_inventor (disclosureID, inventorID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FR-A02: Prior Art Mapping
CREATE TABLE IF NOT EXISTS priorArtMapping (
  mappingID INT AUTO_INCREMENT PRIMARY KEY,
  disclosureID INT NOT NULL,
  patentID INT NOT NULL,
  notes LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (disclosureID) REFERENCES inventionDisclosures(disclosureID) ON DELETE CASCADE,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  UNIQUE KEY unique_mapping (disclosureID, patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patentApplications (
  patentID INT AUTO_INCREMENT PRIMARY KEY,
  applicationNumber VARCHAR(100) UNIQUE NOT NULL,
  title VARCHAR(255) NOT NULL,
  abstract LONGTEXT,
  jurisdiction VARCHAR(100) NOT NULL,
  status ENUM('draft', 'filed', 'pending', 'examination', 'allowed', 'granted', 'rejected', 'abandoned', 'lapsed') DEFAULT 'draft',
  priorityDate DATE,
  filingDate DATE,
  grantDate DATE,
  expirationDate DATE,
  priorityApplicationNumber VARCHAR(100),
  priorityPatentID INT,
  disclosureID INT,
  createdBy INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (disclosureID) REFERENCES inventionDisclosures(disclosureID) ON DELETE SET NULL,
  FOREIGN KEY (createdBy) REFERENCES users(userID) ON DELETE RESTRICT,
  INDEX idx_status (status),
  INDEX idx_jurisdiction (jurisdiction),
  INDEX idx_applicationNumber (applicationNumber),
  INDEX idx_priorityApplicationNumber (priorityApplicationNumber),
  INDEX idx_filingDate (filingDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS claims (
  claimID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  claimNumber INT NOT NULL,
  claimText LONGTEXT NOT NULL,
  isIndependent BOOLEAN DEFAULT FALSE,
  scope VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  UNIQUE KEY unique_patent_claim (patentID, claimNumber),
  INDEX idx_patentID (patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dependentClaims (
  depClaimID INT AUTO_INCREMENT PRIMARY KEY,
  parentClaimID INT NOT NULL,
  claimNumber INT NOT NULL,
  claimText LONGTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parentClaimID) REFERENCES claims(claimID) ON DELETE CASCADE,
  INDEX idx_parentClaimID (parentClaimID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS officeActions (
  responseID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  actionDate DATE NOT NULL,
  actionType VARCHAR(100) NOT NULL,
  rejectionReason LONGTEXT,
  responseDeadline DATE,
  responseSubmitted BOOLEAN DEFAULT FALSE,
  responseDate DATE,
  responseText LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_patentID (patentID),
  INDEX idx_actionDate (actionDate),
  INDEX idx_responseDeadline (responseDeadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FR-B06: Examiner Interviews
CREATE TABLE IF NOT EXISTS examinerInterviews (
  interviewID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  examinerName VARCHAR(255) NOT NULL,
  proposedDate DATE NOT NULL,
  status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
  notes LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_patentID (patentID),
  INDEX idx_proposedDate (proposedDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- LICENSING & REVENUE TABLES
-- ===================================== 
CREATE TABLE IF NOT EXISTS licenseAgreements (
  agreementID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  licensee VARCHAR(255) NOT NULL,
  territory VARCHAR(255) NOT NULL,
  licenseType ENUM('exclusive', 'non_exclusive', 'sole') NOT NULL,
  startDate DATE NOT NULL,
  expirationDate DATE NOT NULL,
  royaltyRate DECIMAL(5, 2),
  royaltyBasis VARCHAR(100),
  status ENUM('draft', 'active', 'suspended', 'terminated', 'expired') DEFAULT 'draft',
  allowsSublicensing BOOLEAN DEFAULT FALSE,
  minimumRoyalty DECIMAL(12, 2),
  notes LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_expirationDate (expirationDate),
  INDEX idx_patentID (patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paymentRecords (
  paymentID INT AUTO_INCREMENT PRIMARY KEY,
  agreementID INT,
  patentID INT,
  paymentDate DATE NOT NULL,
  amount DECIMAL(12, 2) NOT NULL,
  currency VARCHAR(10) DEFAULT 'USD',
  paymentMethod VARCHAR(100),
  transactionID VARCHAR(255),
  notes LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (agreementID) REFERENCES licenseAgreements(agreementID) ON DELETE CASCADE,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_paymentDate (paymentDate),
  INDEX idx_transactionID (transactionID),
  INDEX idx_patentID (patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FR-D07: Revenue Distribution Rules
CREATE TABLE IF NOT EXISTS revenueDistributionRules (
  ruleID INT AUTO_INCREMENT PRIMARY KEY,
  agreementID INT,
  patentID INT,
  beneficiaryType ENUM('organization', 'inventor', 'third_party') NOT NULL,
  beneficiaryID INT,
  distributionType ENUM('percentage', 'fixed') NOT NULL,
  percentage DECIMAL(5,2),
  fixedAmount DECIMAL(12,2),
  isDefault BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (agreementID) REFERENCES licenseAgreements(agreementID) ON DELETE CASCADE,
  INDEX idx_agreementID (agreementID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FR-D07: Revenue Distributions
CREATE TABLE IF NOT EXISTS revenueDistributions (
  distributionID INT AUTO_INCREMENT PRIMARY KEY,
  agreementID INT NOT NULL,
  beneficiaryType VARCHAR(50) NOT NULL,
  beneficiaryID INT,
  amount DECIMAL(12,4) NOT NULL,
  paymentDate DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (agreementID) REFERENCES licenseAgreements(agreementID) ON DELETE CASCADE,
  INDEX idx_agreementID (agreementID),
  INDEX idx_paymentDate (paymentDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- DEADLINE & ALERT TABLES
-- ===================================== 
CREATE TABLE IF NOT EXISTS deadlines (
  deadlineID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  deadlineType ENUM('annuity', 'renewal', 'office_action_response', 'filing', 'other') NOT NULL,
  dueDate DATE NOT NULL,
  description LONGTEXT,
  assignedTo INT,
  status ENUM('pending', 'completed', 'missed') DEFAULT 'pending',
  completedDate DATE,
  notes LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  FOREIGN KEY (assignedTo) REFERENCES users(userID) ON DELETE SET NULL,
  INDEX idx_dueDate (dueDate),
  INDEX idx_status (status),
  INDEX idx_patentID (patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alerts (
  alertID INT AUTO_INCREMENT PRIMARY KEY,
  deadlineID INT NOT NULL,
  userID INT NOT NULL,
  alertType ENUM('email', 'in_app', 'both') DEFAULT 'both',
  daysBeforeDue INT NOT NULL,
  sent BOOLEAN DEFAULT FALSE,
  sentAt TIMESTAMP NULL,
  acknowledged BOOLEAN DEFAULT FALSE,
  acknowledgedAt TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (deadlineID) REFERENCES deadlines(deadlineID) ON DELETE CASCADE,
  FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE CASCADE,
  INDEX idx_sent (sent),
  INDEX idx_userID (userID),
  INDEX idx_deadlineID (deadlineID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- FILE STORAGE & EVIDENCE TABLES
-- ===================================== 
CREATE TABLE IF NOT EXISTS fileAttachments (
  fileID INT AUTO_INCREMENT PRIMARY KEY,
  recordType VARCHAR(100) NOT NULL,
  recordID INT NOT NULL,
  fileName VARCHAR(255) NOT NULL,
  fileKey VARCHAR(255) NOT NULL,
  fileUrl TEXT NOT NULL,
  fileSize INT,
  mimeType VARCHAR(100),
  version INT DEFAULT 1,
  uploadedBy INT NOT NULL,
  uploadedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (uploadedBy) REFERENCES users(userID) ON DELETE RESTRICT,
  INDEX idx_recordType_recordID (recordType, recordID),
  INDEX idx_fileKey (fileKey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evidenceVault (
  evidenceID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT UNIQUE NOT NULL,
  version INT DEFAULT 1,
  digitalFingerprint VARCHAR(255),
  integrityHash VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_patentID (patentID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- AUDIT & ACTIVITY TABLES
-- ===================================== 
CREATE TABLE IF NOT EXISTS auditTrail (
  auditID INT AUTO_INCREMENT PRIMARY KEY,
  userID INT,
  action VARCHAR(255) NOT NULL,
  entityType VARCHAR(100) NOT NULL,
  entityID INT NOT NULL,
  oldValues JSON,
  newValues JSON,
  ipAddress VARCHAR(45),
  userAgent TEXT,
  eventTime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL,
  INDEX idx_eventTime (eventTime),
  INDEX idx_entityType_entityID (entityType, entityID),
  INDEX idx_userID (userID),
  INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- LITIGATION & REINSTATEMENT TABLES
-- ===================================== 

-- FR-E07: Litigations
CREATE TABLE IF NOT EXISTS litigations (
  litigationID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  caseNumber VARCHAR(100) NOT NULL,
  caseType VARCHAR(100) NOT NULL,
  jurisdiction VARCHAR(100) NOT NULL,
  filingDate DATE NOT NULL,
  parties JSON,
  status VARCHAR(50) DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  INDEX idx_patentID (patentID),
  INDEX idx_caseNumber (caseNumber),
  INDEX idx_filingDate (filingDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FR-C07: Reinstatement Requests
CREATE TABLE IF NOT EXISTS reinstatementRequests (
  requestID INT AUTO_INCREMENT PRIMARY KEY,
  patentID INT NOT NULL,
  reason LONGTEXT NOT NULL,
  requestedBy INT NOT NULL,
  status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  requestDate DATE NOT NULL,
  responseDate DATE,
  responseComments LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patentID) REFERENCES patentApplications(patentID) ON DELETE CASCADE,
  FOREIGN KEY (requestedBy) REFERENCES users(userID) ON DELETE CASCADE,
  INDEX idx_patentID (patentID),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================== 
-- INSERT DEFAULT ROLES
-- ===================================== 
INSERT IGNORE INTO roles (roleID, roleName, description) VALUES
(1, 'Inventor', 'Can submit invention disclosures and view their own patents'),
(2, 'Patent Attorney', 'Can manage patent applications and prosecution'),
(3, 'IP Manager', 'Can manage all patents, licenses, and deadlines'),
(4, 'Admin', 'Full system access and administration');

-- ===================================== 
-- INSERT DEFAULT PERMISSIONS
-- ===================================== 
INSERT IGNORE INTO permissions (permissionID, permissionName, description) VALUES
(1, 'CREATE_PATENT', 'Can create new patent applications'),
(2, 'VIEW_PATENT', 'Can view patent applications'),
(3, 'EDIT_PATENT', 'Can edit patent applications'),
(4, 'DELETE_PATENT', 'Can delete patent applications'),
(5, 'SUBMIT_DISCLOSURE', 'Can submit invention disclosures'),
(6, 'VIEW_DISCLOSURE', 'Can view invention disclosures'),
(7, 'REVIEW_DISCLOSURE', 'Can review invention disclosures'),
(8, 'MANAGE_LICENSES', 'Can manage licensing agreements'),
(9, 'RESPOND_OFFICE_ACTION', 'Can respond to office actions'),
(10, 'VIEW_ANALYTICS', 'Can view portfolio analytics'),
(11, 'MANAGE_DEADLINES', 'Can manage deadlines and alerts'),
(12, 'ADMIN_ACCESS', 'Full administrative access'),
(13, 'MANAGE_USERS', 'Can manage users and roles'),
(14, 'VIEW_AUDIT_TRAIL', 'Can view audit trail'),
(15, 'MANAGE_ANNUITY', 'Can manage annuity payments and deadlines'),
(16, 'VIEW_REPORTS', 'Can view and generate reports'),
(17, 'MANAGE_INVENTORS', 'Can manage inventor records'),
(18, 'UPLOAD_EVIDENCE', 'Can upload evidence documents'),
(19, 'DELETE_DOCUMENTS', 'Can delete documents from the system'),
(20, 'EXPORT_DATA', 'Can export patent data'),
(21, 'MANAGE_SYSTEM', 'Can manage system configuration');

-- ===================================== 
-- ASSIGN PERMISSIONS TO ROLES
-- ===================================== 

-- Inventor permissions (roleID = 1)
INSERT IGNORE INTO rolePermissions (roleID, permissionID) VALUES
(1, 5),   -- SUBMIT_DISCLOSURE
(1, 6),   -- VIEW_DISCLOSURE
(1, 2),   -- VIEW_PATENT
(1, 18);  -- UPLOAD_EVIDENCE

-- Patent Attorney permissions (roleID = 2)
INSERT IGNORE INTO rolePermissions (roleID, permissionID) VALUES
(2, 1),   -- CREATE_PATENT
(2, 2),   -- VIEW_PATENT
(2, 3),   -- EDIT_PATENT
(2, 9),   -- RESPOND_OFFICE_ACTION
(2, 6),   -- VIEW_DISCLOSURE
(2, 15),  -- MANAGE_ANNUITY
(2, 16);  -- VIEW_REPORTS

-- IP Manager permissions (roleID = 3)
INSERT IGNORE INTO rolePermissions (roleID, permissionID) VALUES
(3, 1),   -- CREATE_PATENT
(3, 2),   -- VIEW_PATENT
(3, 3),   -- EDIT_PATENT
(3, 8),   -- MANAGE_LICENSES
(3, 10),  -- VIEW_ANALYTICS
(3, 11),  -- MANAGE_DEADLINES
(3, 6),   -- VIEW_DISCLOSURE
(3, 15),  -- MANAGE_ANNUITY
(3, 16),  -- VIEW_REPORTS
(3, 20);  -- EXPORT_DATA

-- Admin permissions (roleID = 4) - all permissions
INSERT IGNORE INTO rolePermissions (roleID, permissionID) 
SELECT 4, permissionID FROM permissions;

-- ===================================== 
-- INSERT SAMPLE IPC TAXONOMY
-- ===================================== 
INSERT IGNORE INTO ipcTaxonomy (ipcID, category, subCategory, level, description) VALUES
(1, 'A', 'A61', 1, 'Medical or Veterinary Science'),
(2, 'B', 'B29', 1, 'Working of Plastics'),
(3, 'C', 'C07', 1, 'Organic Chemistry'),
(4, 'D', 'D06', 1, 'Textiles'),
(5, 'E', 'E21', 1, 'Fixed Constructions'),
(6, 'F', 'F16', 1, 'Engineering Elements and Units'),
(7, 'G', 'G06', 1, 'Computing; Calculating'),
(8, 'H', 'H04', 1, 'Electric Communication Technique'),
(9, 'A', 'A01', 2, 'Agriculture; Forestry; Animal Husbandry'),
(10, 'A', 'A61K', 3, 'Preparations for Medical, Dental, or Toilet Purposes'),
(11, 'B', 'B01', 2, 'Physical or Chemical Processes or Apparatus'),
(12, 'B', 'B82Y', 3, 'Nano-technology'),
(13, 'C', 'C12N', 3, 'Microorganisms or Enzymes'),
(14, 'G', 'G06F', 3, 'Electric Digital Data Processing'),
(15, 'G', 'G06Q', 3, 'Data Processing Systems for Business Practices'),
(16, 'H', 'H04L', 3, 'Transmission of Digital Information');

-- ===================================== 
-- INSERT SAMPLE INVENTOR
-- ===================================== 
INSERT IGNORE INTO inventors (inventorID, name, email, department) VALUES
(1, 'Dr. John Smith', 'john.smith@example.com', 'Research & Development'),
(2, 'Dr. Jane Doe', 'jane.doe@example.com', 'Biotechnology'),
(3, 'Prof. Robert Johnson', 'robert.johnson@example.com', 'Computer Science');

-- ===================================== 
-- CREATE INDEXES FOR PERFORMANCE
-- ===================================== 

-- Additional indexes for better query performance
CREATE INDEX idx_patent_priority ON patentApplications(priorityApplicationNumber);
CREATE INDEX idx_claims_patent ON claims(patentID);
CREATE INDEX idx_license_patent ON licenseAgreements(patentID);
CREATE INDEX idx_license_status ON licenseAgreements(status);
CREATE INDEX idx_payments_agreement ON paymentRecords(agreementID);
CREATE INDEX idx_deadlines_patent ON deadlines(patentID);
CREATE INDEX idx_audit_entity ON auditTrail(entityType, entityID);
CREATE INDEX idx_audit_user ON auditTrail(userID);
CREATE INDEX idx_audit_time ON auditTrail(eventTime);
CREATE INDEX idx_file_uploadedBy ON fileAttachments(uploadedBy);
CREATE INDEX idx_officeActions_deadline ON officeActions(responseDeadline);
CREATE INDEX idx_disclosure_ipc ON inventionDisclosures(ipcID);
CREATE INDEX idx_patent_grantDate ON patentApplications(grantDate);
CREATE INDEX idx_patent_expiration ON patentApplications(expirationDate);

-- ===================================== 
-- CREATE VIEWS FOR COMMON QUERIES
-- ===================================== 

-- View: Active patents with basic info
CREATE OR REPLACE VIEW v_active_patents AS
SELECT 
  p.patentID,
  p.applicationNumber,
  p.title,
  p.jurisdiction,
  p.status,
  p.filingDate,
  p.grantDate,
  p.expirationDate,
  u.firstName,
  u.lastName,
  DATEDIFF(p.expirationDate, CURDATE()) as days_remaining
FROM patentApplications p
LEFT JOIN users u ON p.createdBy = u.userID
WHERE p.status IN ('granted', 'allowed', 'examination')
  AND (p.expirationDate IS NULL OR p.expirationDate > CURDATE());

-- View: Upcoming deadlines
CREATE OR REPLACE VIEW v_upcoming_deadlines AS
SELECT 
  d.deadlineID,
  d.patentID,
  p.applicationNumber,
  p.title,
  d.deadlineType,
  d.dueDate,
  d.status,
  DATEDIFF(d.dueDate, CURDATE()) as days_until_due,
  CASE 
    WHEN DATEDIFF(d.dueDate, CURDATE()) < 0 THEN 'overdue'
    WHEN DATEDIFF(d.dueDate, CURDATE()) <= 30 THEN 'urgent'
    WHEN DATEDIFF(d.dueDate, CURDATE()) <= 90 THEN 'warning'
    ELSE 'ok'
  END as urgency_level
FROM deadlines d
JOIN patentApplications p ON d.patentID = p.patentID
WHERE d.status = 'pending'
ORDER BY d.dueDate ASC;

-- View: License summary
CREATE OR REPLACE VIEW v_license_summary AS
SELECT 
  l.agreementID,
  l.patentID,
  p.applicationNumber,
  p.title,
  l.licensee,
  l.licenseType,
  l.territory,
  l.startDate,
  l.expirationDate,
  l.status,
  l.royaltyRate,
  COALESCE(SUM(pr.amount), 0) as total_received,
  DATEDIFF(l.expirationDate, CURDATE()) as days_remaining
FROM licenseAgreements l
JOIN patentApplications p ON l.patentID = p.patentID
LEFT JOIN paymentRecords pr ON l.agreementID = pr.agreementID
GROUP BY l.agreementID;

-- View: Patent portfolio stats
CREATE OR REPLACE VIEW v_portfolio_stats AS
SELECT 
  jurisdiction,
  COUNT(*) as total_applications,
  SUM(CASE WHEN status = 'granted' THEN 1 ELSE 0 END) as granted,
  SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
  SUM(CASE WHEN status = 'examination' THEN 1 ELSE 0 END) as examination,
  SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
  SUM(CASE WHEN status = 'abandoned' THEN 1 ELSE 0 END) as abandoned,
  MIN(filingDate) as earliest_filing,
  MAX(filingDate) as latest_filing
FROM patentApplications
GROUP BY jurisdiction;

-- ===================================== 
-- CREATE TRIGGERS FOR AUDIT
-- ===================================== 

-- Trigger for automatic audit on patent status change
DELIMITER //
CREATE TRIGGER trg_patent_status_audit
AFTER UPDATE ON patentApplications
FOR EACH ROW
BEGIN
  IF OLD.status != NEW.status THEN
    INSERT INTO auditTrail (userID, action, entityType, entityID, oldValues, newValues, ipAddress)
    VALUES (
      COALESCE(@current_user, 0),
      'STATUS_CHANGE',
      'patent',
      NEW.patentID,
      JSON_OBJECT('status', OLD.status),
      JSON_OBJECT('status', NEW.status),
      @current_ip
    );
  END IF;
END//
DELIMITER ;

-- Trigger for automatic audit on license creation
DELIMITER //
CREATE TRIGGER trg_license_audit
AFTER INSERT ON licenseAgreements
FOR EACH ROW
BEGIN
  INSERT INTO auditTrail (userID, action, entityType, entityID, newValues, ipAddress)
  VALUES (
    COALESCE(@current_user, 0),
    'CREATE_LICENSE',
    'license',
    NEW.agreementID,
    JSON_OBJECT('patentID', NEW.patentID, 'licensee', NEW.licensee, 'licenseType', NEW.licenseType),
    @current_ip
  );
END//
DELIMITER ;

-- ===================================== 
-- SAMPLE DATA FOR TESTING
-- ===================================== 

-- Sample user (password: Password123!)
INSERT IGNORE INTO users (userID, username, email, passwordHash, firstName, lastName, department, status) VALUES
(1, 'admin', 'admin@ipatent.com', '$2y$12$VnKqZqZqZqZqZqZqZqZqZuZqZqZqZqZqZqZqZqZqZqZqZq', 'System', 'Administrator', 'IT', 'active');

-- Assign admin role
INSERT IGNORE INTO userRoles (userID, roleID) VALUES (1, 4);

-- Sample IPC assignments
INSERT IGNORE INTO inventionDisclosures (disclosureID, ipcID, title, description, status, submittedBy, submittedAt, timestampHash) VALUES
(1, 7, 'AI-Powered Patent Search Engine', 'A novel system using machine learning to analyze patent databases and identify relevant prior art automatically.', 'approved', 1, NOW(), SHA2(CONCAT('1', 'AI-Powered Patent Search Engine', NOW()), 256));

-- Sample patent application
INSERT IGNORE INTO patentApplications (patentID, applicationNumber, title, abstract, jurisdiction, status, priorityDate, filingDate, disclosureID, createdBy) VALUES
(1, 'US2024000001', 'AI-Powered Patent Search Engine', 'A system for automated patent prior art search using neural networks.', 'US', 'pending', '2024-01-01', '2024-01-01', 1, 1);

-- Sample claim
INSERT IGNORE INTO claims (claimID, patentID, claimNumber, claimText, isIndependent) VALUES
(1, 1, 1, 'A computer-implemented method for patent prior art search, comprising: receiving a patent application; extracting key technical features; querying a patent database using a neural network; and returning ranked prior art references.', TRUE);

-- Sample deadline
INSERT IGNORE INTO deadlines (deadlineID, patentID, deadlineType, dueDate, description, status) VALUES
(1, 1, 'office_action_response', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Response to Office Action for patent US2024000001', 'pending');

-- ===================================== 
-- END OF SCHEMA
-- =====================================
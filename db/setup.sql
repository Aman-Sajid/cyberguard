-- =============================================
-- CyberGuard IRS — Database Setup
-- Run this in phpMyAdmin or MySQL CLI
-- =============================================

CREATE DATABASE IF NOT EXISTS cyberguard_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cyberguard_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50) UNIQUE NOT NULL,
    password    VARCHAR(255) NOT NULL,     -- bcrypt hashed
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    role        ENUM('admin','employee') NOT NULL DEFAULT 'employee',
    department  VARCHAR(100),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Incidents Table
CREATE TABLE IF NOT EXISTS incidents (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    incident_code   VARCHAR(20) UNIQUE NOT NULL,   -- e.g. INC-2025-0001
    reporter_id     INT NOT NULL,
    incident_type   ENUM('phishing','malware','unauthorized','ddos','data_leak','other') NOT NULL,
    severity        ENUM('critical','high','medium','low') NOT NULL,
    affected_system VARCHAR(150) NOT NULL,
    description     TEXT NOT NULL,
    status          ENUM('open','in_review','resolved','closed') DEFAULT 'open',
    ai_threat_class VARCHAR(100),
    ai_confidence   DECIMAL(3,2),
    ai_recommendation TEXT,
    assigned_to     INT,                            -- admin user id
    reported_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);

-- Threat Alerts Table
CREATE TABLE IF NOT EXISTS threat_alerts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    alert_level ENUM('critical','high','medium') NOT NULL,
    title       VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    created_by  INT NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Incident Status Log (audit trail)
CREATE TABLE IF NOT EXISTS incident_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    changed_by  INT NOT NULL,
    old_status  VARCHAR(20),
    new_status  VARCHAR(20),
    note        TEXT,
    changed_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id),
    FOREIGN KEY (changed_by) REFERENCES users(id)
);

-- =============================================
-- Demo Data — Users
-- Passwords are bcrypt of: admin123, emp123
-- =============================================
INSERT INTO users (username, password, full_name, email, role, department) VALUES
('admin',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User',   'admin@cyberguard.com',  'admin',    'IT Security'),
('ahmed',  '$2y$10$TKh8H1.PdfkKVjJoEmDhie6XxNrJjRszbMaqJsA/0LVKJjnXlGfpS', 'Ahmed Khan',   'ahmed@cyberguard.com',  'employee', 'HR'),
('sara',   '$2y$10$TKh8H1.PdfkKVjJoEmDhie6XxNrJjRszbMaqJsA/0LVKJjnXlGfpS', 'Sara Malik',   'sara@cyberguard.com',   'employee', 'Finance'),
('bilal',  '$2y$10$TKh8H1.PdfkKVjJoEmDhie6XxNrJjRszbMaqJsA/0LVKJjnXlGfpS', 'Bilal Ahmed',  'bilal@cyberguard.com',  'employee', 'Engineering');

-- Demo Incidents
INSERT INTO incidents (incident_code, reporter_id, incident_type, severity, affected_system, description, status, ai_threat_class, ai_confidence, ai_recommendation, assigned_to) VALUES
('INC-2025-0001', 2, 'phishing',      'critical', 'HR Portal',         'Received suspicious email with malicious attachment requesting login credentials.', 'in_review', 'Social Engineering', 0.91, 'Quarantine email and reset all HR credentials immediately.', 1),
('INC-2025-0002', 3, 'malware',       'high',     'Finance Workstation','Antivirus detected ransomware attempting to encrypt files on FINANCE-PC-07.',        'open',      'Malicious Software', 0.87, 'Isolate machine from network and run full forensic scan.', 1),
('INC-2025-0003', 4, 'unauthorized',  'critical', 'Admin Panel',       'Multiple failed login attempts followed by successful login from unknown IP.',         'resolved',  'Access Control Breach', 0.94, 'Revoke all sessions, enable 2FA, block suspicious IP.', 1),
('INC-2025-0004', 2, 'ddos',          'medium',   'Web Server',        'Unusual traffic spike causing 503 errors on the public-facing website.',                'resolved',  'Volumetric Attack', 0.82, 'Enable rate limiting and contact ISP for upstream filtering.', 1),
('INC-2025-0005', 3, 'data_leak',     'high',     'Customer Database', 'Possible unauthorized export of customer records detected in access logs.',             'open',      'Data Exfiltration', 0.89, 'Audit all DB access logs and notify affected customers.', 1);

-- Demo Alerts
INSERT INTO threat_alerts (alert_level, title, description, created_by) VALUES
('critical', 'Brute force attack on admin panel',     'Multiple failed login attempts from IP 45.33.32.156 targeting /admin panel.', 1),
('high',     'Suspicious outbound traffic detected',  'Unusual data patterns on port 443 from FINANCE-PC-07 — possible exfiltration.', 1),
('medium',   'Phishing campaign targeting employees', 'Mass phishing emails with malicious .docx attachments detected in mail server.', 1);

-- Incident Logs
INSERT INTO incident_logs (incident_id, changed_by, old_status, new_status, note) VALUES
(3, 1, 'open',      'in_review', 'Assigned to security team for investigation.'),
(3, 1, 'in_review', 'resolved',  'Suspicious IP blocked, 2FA enforced on all admin accounts.'),
(4, 1, 'open',      'in_review', 'Coordinating with ISP.'),
(4, 1, 'in_review', 'resolved',  'DDoS mitigation applied, traffic normalized.');

<?php
// api/report_incident.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); exit;
}

require_once '../db/config.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']); exit;
}

// Validate required fields
$type   = $input['incident_type'] ?? '';
$sev    = $input['severity'] ?? '';
$sys    = htmlspecialchars(trim($input['affected_system'] ?? ''), ENT_QUOTES, 'UTF-8');
$desc   = htmlspecialchars(trim($input['description'] ?? ''), ENT_QUOTES, 'UTF-8');

$validTypes = ['phishing','malware','unauthorized','ddos','data_leak','other'];
$validSevs  = ['critical','high','medium','low'];

if (!in_array($type, $validTypes) || !in_array($sev, $validSevs) || empty($sys) || empty($desc)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing fields']); exit;
}

$db = getDB();

// Generate unique incident code
$year = date('Y');
$last = $db->query("SELECT COUNT(*) FROM incidents WHERE YEAR(reported_at) = $year")->fetchColumn();
$incCode = 'INC-' . $year . '-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);

// AI Analysis simulation (in production, call an actual AI API)
$aiMap = [
    'phishing'     => ['class' => 'Social Engineering',   'conf' => 0.91, 'rec' => 'Quarantine the email immediately and reset affected account credentials.'],
    'malware'      => ['class' => 'Malicious Software',   'conf' => 0.87, 'rec' => 'Isolate the infected machine from network and run forensic antivirus scan.'],
    'unauthorized' => ['class' => 'Access Control Breach','conf' => 0.94, 'rec' => 'Revoke all active sessions, enable 2FA, and block suspicious IP addresses.'],
    'ddos'         => ['class' => 'Volumetric Attack',    'conf' => 0.82, 'rec' => 'Enable rate limiting on affected endpoints and contact ISP for upstream filtering.'],
    'data_leak'    => ['class' => 'Data Exfiltration',    'conf' => 0.89, 'rec' => 'Audit all database access logs and notify affected users per GDPR/PDPA guidelines.'],
    'other'        => ['class' => 'Unknown Threat',       'conf' => 0.70, 'rec' => 'Escalate to security team for manual investigation and classification.'],
];
$ai = $aiMap[$type];

// Insert into DB using prepared statement (prevents SQL injection)
$stmt = $db->prepare("
    INSERT INTO incidents (incident_code, reporter_id, incident_type, severity, affected_system, description, ai_threat_class, ai_confidence, ai_recommendation, assigned_to)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
");
$stmt->execute([$incCode, $_SESSION['user_id'], $type, $sev, $sys, $desc, $ai['class'], $ai['conf'], $ai['rec']]);

// If critical, auto-create a threat alert
if ($sev === 'critical') {
    $alertStmt = $db->prepare("
        INSERT INTO threat_alerts (alert_level, title, description, created_by)
        VALUES ('critical', ?, ?, 1)
    ");
    $alertTitle = 'CRITICAL: ' . ucfirst($type) . ' reported on ' . $sys;
    $alertStmt->execute([$alertTitle, 'Auto-generated alert from incident ' . $incCode . ': ' . substr($desc, 0, 150)]);
}

echo json_encode([
    'status'      => 'success',
    'incident_id' => $incCode,
    'message'     => 'Incident reported and logged successfully.',
    'severity'    => $sev,
    'ai_analysis' => [
        'threat_class'   => $ai['class'],
        'confidence'     => $ai['conf'],
        'recommendation' => $ai['rec'],
    ],
    'alert_dispatched' => ($sev === 'critical'),
    'timestamp'        => date('c'),
]);
?>

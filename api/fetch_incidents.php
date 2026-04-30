<?php
// api/fetch_incidents.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); exit;
}

require_once '../db/config.php';
$db = getDB();

$scope  = $_GET['scope'] ?? 'mine';
$sev    = $_GET['severity'] ?? '';
$status = $_GET['status'] ?? '';
$limit  = intval($_GET['limit'] ?? 100);

$params = [];
$where  = [];

// Employees can only see their own; admins see all
if ($_SESSION['role'] !== 'admin' || $scope === 'mine') {
    $where[] = 'i.reporter_id = ?';
    $params[] = $_SESSION['user_id'];
}

if ($sev && in_array($sev, ['critical','high','medium','low'])) {
    $where[] = 'i.severity = ?';
    $params[] = $sev;
}

if ($status && in_array($status, ['open','in_review','resolved','closed'])) {
    $where[] = 'i.status = ?';
    $params[] = $status;
}

$sql = "SELECT i.id, i.incident_code, i.incident_type, i.severity, i.affected_system, i.description,
               i.status, i.ai_threat_class, i.ai_confidence, i.ai_recommendation,
               i.reported_at, u.full_name AS reporter_name
        FROM incidents i
        JOIN users u ON u.id = i.reporter_id";

if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY i.reported_at DESC LIMIT ' . $limit;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$incidents = $stmt->fetchAll();

// Format dates
foreach ($incidents as &$inc) {
    $inc['reported_at'] = date('M d, Y H:i', strtotime($inc['reported_at']));
}

echo json_encode(['status' => 'success', 'incidents' => $incidents, 'count' => count($incidents)]);
?>

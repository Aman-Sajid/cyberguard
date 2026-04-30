<?php
// api/fetch_logs.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit;
}

require_once '../db/config.php';
$db = getDB();

$stmt = $db->query("
    SELECT l.*, i.incident_code, u.full_name AS admin_name
    FROM incident_logs l
    JOIN incidents i ON i.id = l.incident_id
    JOIN users u ON u.id = l.changed_by
    ORDER BY l.changed_at DESC
    LIMIT 50
");
$logs = $stmt->fetchAll();
foreach ($logs as &$l) $l['changed_at'] = date('M d, Y H:i:s', strtotime($l['changed_at']));
echo json_encode(['status'=>'success','logs'=>$logs]);
?>

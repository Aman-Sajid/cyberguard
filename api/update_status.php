<?php
// api/update_status.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized — Admin only']); exit;
}

require_once '../db/config.php';
$db = getDB();

$input = json_decode(file_get_contents('php://input'), true);
$incId  = intval($input['incident_id'] ?? 0);
$status = $input['status'] ?? '';
$note   = htmlspecialchars(trim($input['note'] ?? ''), ENT_QUOTES, 'UTF-8');

$validStatuses = ['open','in_review','resolved','closed'];
if (!$incId || !in_array($status, $validStatuses)) {
    echo json_encode(['status'=>'error','message'=>'Invalid data']); exit;
}

// Get current status for log
$cur = $db->prepare("SELECT status FROM incidents WHERE id = ?");
$cur->execute([$incId]); $row = $cur->fetch();
if (!$row) { echo json_encode(['status'=>'error','message'=>'Incident not found']); exit; }
$oldStatus = $row['status'];

// Update incident status
$upd = $db->prepare("UPDATE incidents SET status = ?, updated_at = NOW() WHERE id = ?");
$upd->execute([$status, $incId]);

// Write audit log
$log = $db->prepare("INSERT INTO incident_logs (incident_id, changed_by, old_status, new_status, note) VALUES (?,?,?,?,?)");
$log->execute([$incId, $_SESSION['user_id'], $oldStatus, $status, $note]);

echo json_encode(['status'=>'success','message'=>'Status updated','old_status'=>$oldStatus,'new_status'=>$status,'timestamp'=>date('c')]);
?>

<?php
// api/broadcast_alert.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized — Admin only']); exit;
}

require_once '../db/config.php';
$db = getDB();

$input = json_decode(file_get_contents('php://input'), true);
$title = htmlspecialchars(trim($input['title'] ?? ''), ENT_QUOTES, 'UTF-8');
$level = $input['alert_level'] ?? 'medium';
$desc  = htmlspecialchars(trim($input['description'] ?? ''), ENT_QUOTES, 'UTF-8');

if (!$title || !$desc || !in_array($level, ['critical','high','medium'])) {
    echo json_encode(['status'=>'error','message'=>'Missing or invalid fields']); exit;
}

$stmt = $db->prepare("INSERT INTO threat_alerts (alert_level, title, description, created_by) VALUES (?,?,?,?)");
$stmt->execute([$level, $title, $desc, $_SESSION['user_id']]);

echo json_encode(['status'=>'success','message'=>'Alert broadcast successfully','alert_level'=>$level,'timestamp'=>date('c')]);
?>

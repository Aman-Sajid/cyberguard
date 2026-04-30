<?php
// api/fetch_alerts.php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit; }
require_once '../db/config.php';
$db = getDB();
$stmt = $db->query("SELECT a.*, u.full_name AS creator FROM threat_alerts a JOIN users u ON u.id = a.created_by ORDER BY a.created_at DESC LIMIT 20");
$alerts = $stmt->fetchAll();
foreach ($alerts as &$a) $a['created_at'] = date('M d, Y H:i', strtotime($a['created_at']));
echo json_encode(['status'=>'success','alerts'=>$alerts]);
?>

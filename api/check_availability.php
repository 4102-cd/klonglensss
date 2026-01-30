<?php
session_start();
require_once __DIR__ . '/../config.php';

$equipment_id = intval($_POST['equipment_id'] ?? 0);
$start = $_POST['start_date'] ?? '';
$end = $_POST['end_date'] ?? '';

if(!$equipment_id || !$start || !$end){
  echo json_encode(['available'=>false,'message'=>'กรอกวันที่ให้ครบ']); exit;
}
if($end < $start){
  echo json_encode(['available'=>false,'message'=>'วันที่สิ้นสุดต้องไม่น้อยกว่าวันเริ่ม']); exit;
}

$stmt = $mysqli->prepare("SELECT stock FROM equipment WHERE id=?");
$stmt->bind_param('i', $equipment_id);
$stmt->execute();
$stock = $stmt->get_result()->fetch_assoc()['stock'] ?? 0;

$check = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM bookings WHERE equipment_id=? AND status <> 'cancelled' AND NOT (end_date < ? OR start_date > ?)");
$check->bind_param('iss', $equipment_id, $start, $end);
$check->execute();
$cnt = $check->get_result()->fetch_assoc()['cnt'] ?? 0;

$available = $cnt < $stock;
$msg = $available ? 'ช่วงวันที่ที่เลือก ว่างพร้อมให้จอง' : 'เต็มในช่วงวันที่นี้';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['available'=>$available,'message'=>$msg]);

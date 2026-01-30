<?php
session_start();
require_once __DIR__ . '/config.php';
require_login();

$equipment_id = intval($_POST['equipment_id'] ?? 0);
$start = $_POST['start_date'] ?? '';
$end = $_POST['end_date'] ?? '';

if(!$equipment_id || !$start || !$end){ header('Location:/klonglens/index.php'); exit; }
if($end < $start){ die('วันที่สิ้นสุดต้องไม่น้อยกว่าวันเริ่ม'); }

// Fetch equipment
$stmt = $mysqli->prepare("SELECT * FROM equipment WHERE id=?");
$stmt->bind_param('i', $equipment_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
if(!$item){ die('ไม่พบอุปกรณ์'); }

// Check availability: overlapping bookings count
$check = $mysqli->prepare("SELECT COUNT(*) as cnt FROM bookings WHERE equipment_id=? AND status <> 'cancelled' AND NOT (end_date < ? OR start_date > ?)");
$check->bind_param('iss', $equipment_id, $start, $end);
$check->execute();
$cnt = $check->get_result()->fetch_assoc()['cnt'] ?? 0;
if($cnt >= $item['stock']){
  die('ช่วงวันที่เลือก ไม่ว่างแล้ว');
}

// Compute total days
$days = (strtotime($end) - strtotime($start))/(60*60*24) + 1;
if($days <= 0){ $days = 1; }
$total = $days * (float)$item['price_per_day'];

include __DIR__ . '/partials/header.php';
?>
<div class="card">
  <h3>ยืนยันการจอง</h3>
  <p>อุปกรณ์: <strong><?php echo htmlspecialchars($item['name']); ?></strong></p>
  <p>ช่วงเวลา: <?php echo htmlspecialchars($start); ?> ถึง <?php echo htmlspecialchars($end); ?> (<?php echo $days; ?> วัน)</p>
  <p>ราคารวม: <strong><?php echo number_format($total,2); ?></strong> บาท</p>
  <form method="post" action="/klonglens/confirm.php">
    <input type="hidden" name="equipment_id" value="<?php echo $equipment_id; ?>">
    <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start); ?>">
    <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end); ?>">
    <input type="hidden" name="total" value="<?php echo $total; ?>">
    <button class="btn success" type="submit">ยืนยันการจอง</button>
    <a class="btn secondary" href="/klonglens/equipment.php?id=<?php echo $equipment_id; ?>">กลับ</a>
  </form>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>

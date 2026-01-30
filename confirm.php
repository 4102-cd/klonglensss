<?php
session_start();
require_once __DIR__ . '/config.php';
require_login();

$equipment_id = intval($_POST['equipment_id'] ?? 0);
$start = $_POST['start_date'] ?? '';
$end = $_POST['end_date'] ?? '';
$total = floatval($_POST['total'] ?? 0);

if(!$equipment_id || !$start || !$end || $total <= 0){ header('Location:/klonglens/index.php'); exit; }

$stmt = $mysqli->prepare("INSERT INTO bookings(user_id,equipment_id,start_date,end_date,total_price,status) VALUES(?,?,?,?,?,'confirmed')");
$stmt->bind_param('iissd', $_SESSION['user_id'], $equipment_id, $start, $end, $total);
$stmt->execute();

include __DIR__ . '/partials/header.php';
?>
<div class="card">
  <h3>จองสำเร็จ</h3>
  <p>หมายเลขการจอง: <strong>#<?php echo $stmt->insert_id; ?></strong></p>
  <p>คุณสามารถไปที่หน้า <a href="/klonglens/equipment.php?id=<?php echo $equipment_id; ?>">อุปกรณ์</a> เพื่อเขียนรีวิวหลังใช้งาน</p>
  <a class="btn" href="/klonglens/index.php">กลับหน้าหลัก</a>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>

<?php
session_start();
require_once __DIR__ . '/config.php';
require_login();

$msg = '';
$editing = isset($_GET['edit']); // ตรวจสอบโหมดแก้ไข

if($_SERVER['REQUEST_METHOD']==='POST'){
  $first_name  = trim($_POST['first_name'] ?? '');
  $last_name   = trim($_POST['last_name'] ?? '');
  $phone       = trim($_POST['phone'] ?? '');
  $national_id = trim($_POST['national_id'] ?? '');
  $address     = trim($_POST['address'] ?? '');

  if(!$first_name || !$last_name){
    $msg = 'กรุณากรอกชื่อ-นามสกุล';
  } elseif(!preg_match('/^[0-9]{10}$/', $phone)){
    $msg = 'เบอร์โทรศัพท์ต้องมี 10 หลัก';
  } elseif(!preg_match('/^[0-9]{13}$/', $national_id)){
    $msg = 'เลขบัตรประชาชนต้องมี 13 หลัก';
  } else {
    // อัปเดต users
    $stmt = $mysqli->prepare("UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=?");
    $stmt->bind_param('sssi', $first_name, $last_name, $phone, $_SESSION['user_id']);
    $stmt->execute();

    // upsert profiles
    $stmt = $mysqli->prepare("INSERT INTO profiles(user_id,national_id,address) VALUES(?,?,?) 
      ON DUPLICATE KEY UPDATE national_id=VALUES(national_id), address=VALUES(address)");
    $stmt->bind_param('iss', $_SESSION['user_id'], $national_id, $address);
    $stmt->execute();

    $msg = 'บันทึกข้อมูลโปรไฟล์เรียบร้อย';
    $editing = false; // กลับไปโหมดแสดงผล
  }
}

// get profile
$stmt = $mysqli->prepare("SELECT u.first_name,u.last_name,u.email,u.phone, p.national_id,p.address 
                          FROM users u 
                          LEFT JOIN profiles p ON u.id=p.user_id 
                          WHERE u.id=?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();

include __DIR__ . '/partials/header.php';
?>
<div class="card">
  <h3>โปรไฟล์ผู้ใช้</h3>
  <?php if($msg): ?><div class="alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <?php if($editing): ?>
    <!-- ฟอร์มแก้ไข -->
    <form method="post" style="margin-top:12px">
      <div class="field">
        <div class="label">ชื่อ</div>
        <input class="input" name="first_name" value="<?php echo htmlspecialchars($info['first_name']); ?>" required>
      </div>
      <div class="field">
        <div class="label">นามสกุล</div>
        <input class="input" name="last_name" value="<?php echo htmlspecialchars($info['last_name']); ?>" required>
      </div>
      <div class="field">
        <div class="label">เบอร์โทรศัพท์</div>
        <input class="input" name="phone" value="<?php echo htmlspecialchars($info['phone']); ?>" pattern="\d{10}" required>
      </div>
      <div class="field">
        <div class="label">เลขบัตรประชาชน 13 หลัก</div>
        <input class="input" name="national_id" value="<?php echo htmlspecialchars($info['national_id'] ?? ''); ?>" pattern="\d{13}" required>
      </div>
      <div class="field">
        <div class="label">ที่อยู่</div>
        <textarea class="input" name="address" rows="3" required><?php echo htmlspecialchars($info['address'] ?? ''); ?></textarea>
      </div>
      <button class="btn" type="submit">บันทึก</button>
    </form>
  <?php else: ?>
    <!-- แสดงผล -->
    <p><strong><?php echo htmlspecialchars($info['first_name'].' '.$info['last_name']); ?></strong></p>
    <p class="small"><?php echo htmlspecialchars($info['email']); ?> · <?php echo htmlspecialchars($info['phone']); ?></p>
    <p><strong>เลขบัตรประชาชน:</strong> <?php echo htmlspecialchars($info['national_id']); ?></p>
    <p><strong>ที่อยู่:</strong> <?php echo nl2br(htmlspecialchars($info['address'])); ?></p>
    <a class="btn" href="?edit=1" style="margin-top:12px;display:inline-block;">แก้ไขข้อมูล</a>
  <?php endif; ?>
</div>

<?php

// กดยกเลิกการจอง
if(isset($_GET['cancel'])){
  $booking_id = intval($_GET['cancel']);
  $stmt = $mysqli->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='confirmed'");
  $stmt->bind_param('ii', $booking_id, $_SESSION['user_id']);
  $stmt->execute();
  if($stmt->affected_rows > 0){
    $msg = "ยกเลิกการจองเรียบร้อยแล้ว";
  } else {
    $msg = "ไม่สามารถยกเลิกการจองได้";
  }
}

// ดึงข้อมูลการจองของ user
$stmt = $mysqli->prepare("SELECT b.id, e.name AS equipment, b.start_date, b.end_date, b.total_price, b.status
                          FROM bookings b
                          JOIN equipment e ON b.equipment_id = e.id
                          WHERE b.user_id=?
                          ORDER BY b.start_date DESC");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

?>
<div class="card">
  <h3>การจองของฉัน</h3>
  <?php if($msg): ?><div class="alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <?php if($result->num_rows > 0): ?>
    <table class="table">
      <thead>
        <tr>
          <th>หมายเลขการจอง</th>
          <th>อุปกรณ์</th>
          <th>วันที่เริ่ม</th>
          <th>วันที่สิ้นสุด</th>
          <th>ราคา</th>
          <th>สถานะ</th>
          <th>การทำงาน</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td>#<?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['equipment']); ?></td>
            <td><?php echo htmlspecialchars($row['start_date']); ?></td>
            <td><?php echo htmlspecialchars($row['end_date']); ?></td>
            <td><?php echo number_format($row['total_price'],2); ?> บาท</td>
            <td><?php echo htmlspecialchars($row['status']); ?></td>
            <td>
              <?php if($row['status']==='confirmed'): ?>
                <a class="btn small danger" href="?cancel=<?php echo $row['id']; ?>" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการยกเลิกการจองนี้?')">ยกเลิก</a>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>ยังไม่มีการจอง</p>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>


<?php include __DIR__ . '/partials/footer.php'; ?>

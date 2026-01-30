<?php
session_start();
require_once __DIR__ . '/config.php';
$id = intval($_GET['id'] ?? 0);
$stmt = $mysqli->prepare("SELECT * FROM equipment WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
if(!$item){ header('Location:/klonglens/index.php'); exit; }

include __DIR__ . '/partials/header.php';
?>
<div class="grid" style="grid-template-columns:1fr">
  <div class="card">
    <img class="item-img" style="height:300px" src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
    <h2 style="margin-top:5px"><?php echo htmlspecialchars($item['name']); ?></h2>
    <div class="small"><?php echo htmlspecialchars($item['brand']); ?> · <span class="badge"><?php echo ($item['category']=='camera'?'กล้อง':($item['category']=='lens'?'เลนส์':'อุปกรณ์เสริม')); ?></span></div>
    <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
    <div><strong><?php echo number_format($item['price_per_day'],2); ?></strong> บาท/วัน</div>
  </div>
  <div class="card">
    <h3>จองอุปกรณ์</h3>
    <?php if(!is_logged_in()): ?>
      <div class="alert error">กรุณา <a href="/klonglens/login.php?next=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">เข้าสู่ระบบ</a> ก่อนทำการจอง</div>
    <?php else: ?>
      <form method="post" action="/klonglens/book.php">
        <input type="hidden" name="equipment_id" value="<?php echo $item['id']; ?>">
        <div class="field"><div class="label">วันเริ่มเช่า</div><input class="input" type="date" name="start_date" required></div>
        <div class="field"><div class="label">วันสิ้นสุด</div><input class="input" type="date" name="end_date" required></div>
        <div id="avail" class="small"></div>
        <button class="btn" type="submit">เช็คและไปยืนยันการจอง</button>
      </form>
      <script>
        const form = document.querySelector('form');
        const avail = document.getElementById('avail');
        form.addEventListener('change', async () => {
          const fd = new FormData(form);
          const res = await fetch('/klonglens/api/check_availability.php', { method: 'POST', body: fd });
          const j = await res.json();
          avail.textContent = j.message;
          avail.style.color = j.available ? 'green' : 'red';
        });
      </script>
    <?php endif; ?>
  </div>
</div>

<h3 style="margin-top:16px">รีวิวจากผู้ใช้</h3>
<div class="card">
<?php
$rv = $mysqli->prepare("SELECT r.rating, r.comment, r.created_at, u.first_name, u.last_name FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.equipment_id=? ORDER BY r.created_at DESC");
$rv->bind_param('i', $id);
$rv->execute();
$rs = $rv->get_result();
if($rs->num_rows===0) echo '<div class="small">ยังไม่มีรีวิว</div>';
while($row = $rs->fetch_assoc()){
  echo '<div class="review"><strong>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</strong> · ' . str_repeat('★', (int)$row['rating']) . str_repeat('☆', 5-(int)$row['rating']) . '<div class="small">'.htmlspecialchars($row['created_at']).'</div><div>'. nl2br(htmlspecialchars($row['comment'])) .'</div></div>';
}
?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<?php
session_start();
require_once __DIR__ . '/config.php';
require_login();

$msg = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $equipment_id = intval($_POST['equipment_id'] ?? 0);
  $rating = intval($_POST['rating'] ?? 5);
  $comment = trim($_POST['comment'] ?? '');
  if($equipment_id && $rating>=1 && $rating<=5){
    $stmt = $mysqli->prepare("INSERT INTO reviews(user_id,equipment_id,rating,comment) VALUES(?,?,?,?)");
    $stmt->bind_param('iiis', $_SESSION['user_id'], $equipment_id, $rating, $comment);
    $stmt->execute();
    $msg = 'ส่งรีวิวเรียบร้อย';
  }
}

// list user bookings items to review
$eq = $mysqli->prepare("SELECT DISTINCT e.id, e.name FROM bookings b JOIN equipment e ON b.equipment_id=e.id WHERE b.user_id=? ORDER BY e.name");
$eq->bind_param('i', $_SESSION['user_id']);
$eq->execute();
$list = $eq->get_result();

include __DIR__ . '/partials/header.php';
?>
<div class="grid" style="grid-template-columns:1fr 1fr">
  <div class="card">
    <h3>เขียนรีวิว</h3>
    <?php if($msg): ?><div class="alert success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <form method="post">
      <div class="field">
        <div class="label">อุปกรณ์</div>
        <select class="input" name="equipment_id" required>
          <option value="">เลือกอุปกรณ์</option>
          <?php while($row=$list->fetch_assoc()): ?>
            <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="field">
        <div class="label">ให้คะแนน</div>
        <select class="input" name="rating">
          <option value="5">★★★★★ (5)</option>
          <option value="4">★★★★ (4)</option>
          <option value="3">★★★ (3)</option>
          <option value="2">★★ (2)</option>
          <option value="1">★ (1)</option>
        </select>
      </div>
      <div class="field">
        <div class="label">ความคิดเห็น</div>
        <textarea class="input" name="comment" rows="4" placeholder="เล่าประสบการณ์ใช้งาน..."></textarea>
      </div>
      <button class="btn" type="submit">ส่งรีวิว</button>
    </form>
  </div>
  <div class="card">
    <h3>รีวิวล่าสุด</h3>
    <?php
      $rv = $mysqli->query("SELECT r.rating, r.comment, r.created_at, e.name FROM reviews r JOIN equipment e ON r.equipment_id=e.id ORDER BY r.created_at DESC LIMIT 10");
      while($row=$rv->fetch_assoc()){
        echo '<div class="review"><strong>'.htmlspecialchars($row['name']).'</strong> · '.str_repeat('★',(int)$row['rating']).str_repeat('☆',5-(int)$row['rating']).'<div class="small">'.htmlspecialchars($row['created_at']).'</div><div>'.nl2br(htmlspecialchars($row['comment'])).'</div></div>';
      }
    ?>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>

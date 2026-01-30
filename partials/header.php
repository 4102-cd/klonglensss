<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<link rel="stylesheet" href="/klonglens/assets/styles.css">
<div class="nav">
  <div class="brand">
    <span class="logo"></span>
    <span>Klonglens</span>
  </div>
  <div style="display:flex;gap:12px;align-items:center">
    <a href="/klonglens/index.php">หน้าหลัก</a>
    <a href="/klonglens/index.php#catalog">อุปกรณ์</a>
    <?php if(isset($_SESSION['user_id'])): ?>
      <a href="/klonglens/profile.php">โปรไฟล์</a>
      <a href="/klonglens/reviews.php">รีวิว</a>
      <a href="/klonglens/logout.php" class="btn secondary">ออกจากระบบ</a>
    <?php else: ?>
      <a href="/klonglens/login.php" class="btn">เข้าสู่ระบบ</a>
    <?php endif; ?>
  </div>
</div>
<div class="container">

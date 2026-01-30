<?php
session_start();
require_once __DIR__ . '/config.php';
if(is_logged_in()){ header('Location: /klonglens/index.php'); exit; }

$error = $_GET['error'] ?? '';
$next = $_GET['next'] ?? '/klonglens/index.php';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $email = $_POST['email'] ?? '';
  $password = $_POST['password'] ?? '';
  $stmt = $mysqli->prepare("SELECT id, password_hash FROM users WHERE email = ?");
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $res = $stmt->get_result();
  if($row = $res->fetch_assoc()){
    if(password_verify($password, $row['password_hash'])){
      $_SESSION['user_id'] = $row['id'];
      header('Location: ' . $next);
      exit;
    }
  }
  $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
}
include __DIR__ . '/partials/header.php';
?>

<style>
.auth-wrapper {
  display: flex;
  justify-content: center;   /* จัดกึ่งกลางแนวนอน */
  align-items: center;       /* จัดกึ่งกลางแนวตั้ง */
  min-height: 80vh;          /* ให้สูงครอบคลุมเกือบเต็มจอ */
}
.card {
  max-width: 400px;
  width: 100%;
}
</style>

<div class="auth-wrapper">
  <div class="card">
    <h3 style="text-align:center">เข้าสู่ระบบ</h3>
    <form method="post">
      <div class="field"><div class="label">อีเมล</div><input class="input" type="email" name="email" required></div>
      <div class="field"><div class="label">รหัสผ่าน</div><input class="input" type="password" name="password" required></div>
      <div class="field" style="text-align:center; margin-top:15px;">
        <button class="btn w-100" type="submit">เข้าสู่ระบบ</button>
          <p style="margin-top:15px;text-align:center">
        ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a></div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>

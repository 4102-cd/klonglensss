<?php
session_start();
require_once __DIR__ . '/config.php';
if(is_logged_in()){ header('Location: /klonglens/index.php'); exit; }

$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $first_name = $_POST['first_name'] ?? '';
  $last_name  = $_POST['last_name'] ?? '';
  $phone      = $_POST['phone'] ?? '';
  $email      = $_POST['email'] ?? '';
  $password   = $_POST['password'] ?? '';

  if(!$first_name || !$last_name || !$phone || !$email || !$password){
    $error = 'กรอกข้อมูลให้ครบถ้วน';
  } else {
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if($stmt->get_result()->fetch_assoc()){
      $error = 'อีเมลนี้ถูกใช้แล้ว';
    } else {
      $hash = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $mysqli->prepare("INSERT INTO users (first_name,last_name,phone,email,password_hash) VALUES (?,?,?,?,?)");
      $stmt->bind_param('sssss',$first_name,$last_name,$phone,$email,$hash);
      if($stmt->execute()){
        $_SESSION['user_id'] = $stmt->insert_id;
        header('Location: /klonglens/index.php');
        exit;
      } else {
        $error = 'ไม่สามารถสมัครสมาชิกได้';
      }
    }
  }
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
    <h3 style="text-align:center">สมัครสมาชิก</h3>
    <?php if($error): ?>
      <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post">
      <div class="grid" style="grid-template-columns:1fr 1fr;gap:12px">
        <div class="field"><div class="label">ชื่อ</div><input class="input" name="first_name" required></div>
        <div class="field"><div class="label">นามสกุล</div><input class="input" name="last_name" required></div>
      </div>
      <div class="field"><div class="label">เบอร์โทร</div><input class="input" name="phone" required></div>
      <div class="field"><div class="label">อีเมล</div><input class="input" type="email" name="email" required></div>
      <div class="field"><div class="label">ตั้งรหัสผ่าน</div><input class="input" type="password" name="password" minlength="6" required></div>
      <div class="field" style="text-align:center; margin-top:15px;"> 
      <button class="btn" type="submit">สมัคร</button></div>
    </form>
    <div>
      <p style="margin-top:15px;text-align:center"> มีบัญชีแล้ว? 
        <a href="login.php">เข้าสู่ระบบ</a>
      </p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>

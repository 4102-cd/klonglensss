<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - KlongLens</title>
    <link rel="stylesheet" href="/klonglens/admin/assets/admin.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-form">
            <div class="login-header">
                <img src="/klonglens/assets/img/logo.png" alt="KlongLens" class="logo">
                <h2>Admin Login</h2>
                <p>เข้าสู่ระบบจัดการ KlongLens</p>
            </div>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="post" action="">
                <div class="form-group">
                    <label for="username">ชื่อผู้ใช้</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">รหัสผ่าน</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" name="admin_login" class="btn btn-primary btn-full">เข้าสู่ระบบ</button>
            </form>
            
            <div class="login-footer">
                <p><small>ใช้ username: <strong>admin</strong> และ password: <strong>admin123</strong></small></p>
                <a href="/klonglens/">กลับสู่เว็บไซต์หลัก</a>
            </div>
        </div>
    </div>
</body>
</html>

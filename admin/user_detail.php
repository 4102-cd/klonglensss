<?php
session_start();
require_once __DIR__ . '/../config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: /klonglens/admin/');
    exit;
}

$user_id = intval($_GET['id'] ?? 0);
if (!$user_id) {
    header('Location: /klonglens/admin/users.php');
    exit;
}

// Get user details
$stmt = $mysqli->prepare("
    SELECT u.*, p.national_id, p.address
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: /klonglens/admin/users.php');
    exit;
}

// Get user statistics
$stats = [];

// Total bookings
$result = $mysqli->prepare("SELECT COUNT(*) as count FROM bookings WHERE user_id = ?");
$result->bind_param('i', $user_id);
$result->execute();
$stats['total_bookings'] = $result->get_result()->fetch_assoc()['count'];

// Total spent
$result = $mysqli->prepare("SELECT SUM(total_price) as total FROM bookings WHERE user_id = ? AND status = 'confirmed'");
$result->bind_param('i', $user_id);
$result->execute();
$stats['total_spent'] = $result->get_result()->fetch_assoc()['total'] ?? 0;

// Recent bookings
$recent_bookings = $mysqli->prepare("
    SELECT b.*, e.name as equipment_name, e.brand
    FROM bookings b
    JOIN equipment e ON b.equipment_id = e.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$recent_bookings->bind_param('i', $user_id);
$recent_bookings->execute();
$recent_bookings = $recent_bookings->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>ข้อมูลผู้ใช้: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_bookings']); ?></h3>
                <p>การจองทั้งหมด</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>฿<?php echo number_format($stats['total_spent'], 2); ?></h3>
                <p>ยอดใช้จ่ายรวม</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📝</div>
            <div class="stat-info">
                <h3><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></h3>
                <p>วันที่สมัครสมาชิก</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <div class="stat-info">
                <h3><?php echo $stats['total_bookings'] > 10 ? 'VIP' : ($stats['total_bookings'] > 5 ? 'Silver' : 'Bronze'); ?></h3>
                <p>ระดับสมาชิก</p>
            </div>
        </div>
    </div>

    <div class="form-grid">
        <!-- Personal Information -->
        <div class="form-section">
            <h3>ข้อมูลส่วนตัว</h3>
            
            <div class="form-group">
                <label>ชื่อ-นามสกุล</label>
                <div style="font-weight: bold; font-size: 16px;">
                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>อีเมล</label>
                <div>
                    <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>">
                        <?php echo htmlspecialchars($user['email']); ?>
                    </a>
                </div>
            </div>
            
            <div class="form-group">
                <label>เบอร์โทรศัพท์</label>
                <div>
                    <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>">
                        <?php echo htmlspecialchars($user['phone']); ?>
                    </a>
                </div>
            </div>
            
            <?php if ($user['national_id']): ?>
            <div class="form-group">
                <label>เลขประจำตัวประชาชน</label>
                <div><?php echo htmlspecialchars($user['national_id']); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($user['address']): ?>
            <div class="form-group">
                <label>ที่อยู่</label>
                <div><?php echo nl2br(htmlspecialchars($user['address'])); ?></div>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>วันที่สมัครสมาชิก</label>
                <div><?php echo date('d/m/Y H:i:s', strtotime($user['created_at'])); ?></div>
            </div>
        </div>

        <!-- Booking History -->
        <div class="form-section">
            <h3>ประวัติการจองล่าสุด</h3>
            
            <?php if (empty($recent_bookings)): ?>
            <p style="color: #666; text-align: center; padding: 20px;">ยังไม่มีประวัติการจอง</p>
            <?php else: ?>
            <div class="booking-list">
                <?php foreach ($recent_bookings as $booking): ?>
                <div class="booking-item">
                    <div class="booking-header">
                        <strong>#<?php echo $booking['id']; ?> - <?php echo htmlspecialchars($booking['equipment_name']); ?></strong>
                        <span class="status status-<?php echo $booking['status']; ?>">
                            <?php 
                            switch($booking['status']) {
                                case 'pending': echo 'รอยืนยัน'; break;
                                case 'confirmed': echo 'ยืนยันแล้ว'; break;
                                case 'cancelled': echo 'ยกเลิกแล้ว'; break;
                            }
                            ?>
                        </span>
                    </div>
                    <div class="booking-details">
                        <small>
                            <?php echo htmlspecialchars($booking['brand']); ?> | 
                            <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?> - 
                            <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?> | 
                            ฿<?php echo number_format($booking['total_price'], 2); ?>
                        </small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="/klonglens/admin/user_bookings.php?user_id=<?php echo $user['id']; ?>" 
                   class="btn btn-primary">ดูประวัติการจองทั้งหมด</a>
            </div>
        </div>
    </div>

    <div style="margin-top: 30px; text-align: center;">
        <a href="/klonglens/admin/users.php" class="btn btn-secondary">กลับไปยังรายชื่อผู้ใช้</a>
    </div>
</div>

<style>
.booking-list {
    max-height: 400px;
    overflow-y: auto;
}

.booking-item {
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 10px;
    background: #f8f9fa;
}

.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.booking-details {
    color: #666;
}
</style>

<?php include __DIR__ . '/partials/footer.php'; ?>

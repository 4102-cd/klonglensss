<?php
session_start();
require_once __DIR__ . '/../config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: /klonglens/admin/');
    exit;
}

$booking_id = intval($_GET['id'] ?? 0);
if (!$booking_id) {
    header('Location: /klonglens/admin/bookings.php');
    exit;
}

// Get booking details
$stmt = $mysqli->prepare("
    SELECT b.*, 
           u.first_name, u.last_name, u.email, u.phone,
           e.name as equipment_name, e.brand, e.category, e.price_per_day, e.image,
           p.national_id, p.address
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN equipment e ON b.equipment_id = e.id
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE b.id = ?
");
$stmt->bind_param('i', $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    header('Location: /klonglens/admin/bookings.php');
    exit;
}

// Calculate days
$days = (strtotime($booking['end_date']) - strtotime($booking['start_date'])) / (60*60*24) + 1;

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>รายละเอียดการจอง #<?php echo $booking['id']; ?></h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <div class="form-grid">
        <!-- Booking Information -->
        <div class="form-section">
            <h3>ข้อมูลการจอง</h3>
            
            <div class="form-group">
                <label>หมายเลขการจอง</label>
                <div style="font-size: 18px; font-weight: bold; color: #007bff;">
                    #<?php echo $booking['id']; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>สถานะ</label>
                <span class="status status-<?php echo $booking['status']; ?>" style="font-size: 14px; padding: 8px 12px;">
                    <?php 
                    switch($booking['status']) {
                        case 'pending': echo 'รอยืนยัน'; break;
                        case 'confirmed': echo 'ยืนยันแล้ว'; break;
                        case 'cancelled': echo 'ยกเลิกแล้ว'; break;
                    }
                    ?>
                </span>
            </div>
            
            <div class="form-group">
                <label>วันที่จอง</label>
                <div><?php echo date('d/m/Y H:i:s', strtotime($booking['created_at'])); ?></div>
            </div>
            
            <div class="form-group">
                <label>วันที่เช่า</label>
                <div style="font-weight: bold;">
                    <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?> 
                    ถึง 
                    <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?>
                </div>
                <small style="color: #666;">รวม <?php echo $days; ?> วัน</small>
            </div>
            
            <div class="form-group">
                <label>ราคารวม</label>
                <div style="font-size: 20px; font-weight: bold; color: #28a745;">
                    ฿<?php echo number_format($booking['total_price'], 2); ?>
                </div>
                <small style="color: #666;">
                    ฿<?php echo number_format($booking['price_per_day'], 2); ?> × <?php echo $days; ?> วัน
                </small>
            </div>
            
            <?php if ($booking['status'] === 'pending'): ?>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                <div class="action-buttons">
                    <a href="/klonglens/admin/confirm_booking.php?id=<?php echo $booking['id']; ?>" 
                       class="btn btn-success" 
                       onclick="return confirm('ยืนยันการจองนี้?')">
                        ยืนยันการจอง
                    </a>
                    <a href="/klonglens/admin/cancel_booking.php?id=<?php echo $booking['id']; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('ยกเลิกการจองนี้?')">
                        ยกเลิกการจอง
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Customer Information -->
        <div class="form-section">
            <h3>ข้อมูลลูกค้า</h3>
            
            <div class="form-group">
                <label>ชื่อ-นามสกุล</label>
                <div style="font-weight: bold;">
                    <?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>อีเมล</label>
                <div>
                    <a href="mailto:<?php echo htmlspecialchars($booking['email']); ?>">
                        <?php echo htmlspecialchars($booking['email']); ?>
                    </a>
                </div>
            </div>
            
            <div class="form-group">
                <label>เบอร์โทรศัพท์</label>
                <div>
                    <a href="tel:<?php echo htmlspecialchars($booking['phone']); ?>">
                        <?php echo htmlspecialchars($booking['phone']); ?>
                    </a>
                </div>
            </div>
            
            <?php if ($booking['national_id']): ?>
            <div class="form-group">
                <label>เลขประจำตัวประชาชน</label>
                <div><?php echo htmlspecialchars($booking['national_id']); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($booking['address']): ?>
            <div class="form-group">
                <label>ที่อยู่</label>
                <div><?php echo nl2br(htmlspecialchars($booking['address'])); ?></div>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                <div class="action-buttons">
                    <a href="/klonglens/admin/user_detail.php?id=<?php echo $booking['user_id']; ?>" 
                       class="btn btn-info">
                        ดูข้อมูลลูกค้า
                    </a>
                    <a href="/klonglens/admin/user_bookings.php?user_id=<?php echo $booking['user_id']; ?>" 
                       class="btn btn-primary">
                        ประวัติการจอง
                    </a>
                </div>
            </div>
        </div>

        <!-- Equipment Information -->
        <div class="form-section">
            <h3>ข้อมูลอุปกรณ์</h3>
            
            <?php if ($booking['image']): ?>
            <div class="form-group">
                <img src="<?php echo htmlspecialchars($booking['image']); ?>" 
                     alt="<?php echo htmlspecialchars($booking['equipment_name']); ?>"
                     style="width: 100%; max-width: 300px; height: auto; border-radius: 8px; margin-bottom: 15px;">
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>ชื่ออุปกรณ์</label>
                <div style="font-weight: bold; font-size: 16px;">
                    <?php echo htmlspecialchars($booking['equipment_name']); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>ยี่ห้อ</label>
                <div><?php echo htmlspecialchars($booking['brand']); ?></div>
            </div>
            
            <div class="form-group">
                <label>ประเภท</label>
                <div>
                    <?php 
                    switch($booking['category']) {
                        case 'camera': echo 'กล้อง'; break;
                        case 'lens': echo 'เลนส์'; break;
                        case 'accessory': echo 'อุปกรณ์เสริม'; break;
                        default: echo htmlspecialchars($booking['category']); break;
                    }
                    ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>ราคาต่อวัน</label>
                <div style="font-size: 16px; font-weight: bold; color: #007bff;">
                    ฿<?php echo number_format($booking['price_per_day'], 2); ?>
                </div>
            </div>
            
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                <div class="action-buttons">
                    <a href="/klonglens/equipment.php?id=<?php echo $booking['equipment_id']; ?>" 
                       class="btn btn-info" target="_blank">
                        ดูหน้าอุปกรณ์
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div style="margin-top: 30px; text-align: center;">
        <a href="/klonglens/admin/bookings.php" class="btn btn-secondary">
            กลับไปยังรายการจอง
        </a>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

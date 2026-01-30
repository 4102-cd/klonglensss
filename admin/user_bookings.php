<?php
session_start();
require_once __DIR__ . '/../config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: /klonglens/admin/');
    exit;
}

$user_id = intval($_GET['user_id'] ?? 0);
if (!$user_id) {
    header('Location: /klonglens/admin/users.php');
    exit;
}

// Get user info
$stmt = $mysqli->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: /klonglens/admin/users.php');
    exit;
}

// Pagination setup
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get total bookings count
$count_stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
$count_stmt->bind_param('i', $user_id);
$count_stmt->execute();
$total_bookings = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_bookings / $per_page);

// Get bookings
$bookings_stmt = $mysqli->prepare("
    SELECT b.*, e.name as equipment_name, e.brand, e.category
    FROM bookings b
    JOIN equipment e ON b.equipment_id = e.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT ? OFFSET ?
");
$bookings_stmt->bind_param('iii', $user_id, $per_page, $offset);
$bookings_stmt->execute();
$bookings = $bookings_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>ประวัติการจองของ <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- Results Summary -->
    <div style="margin-bottom: 20px; color: #666;">
        แสดงประวัติการจอง <?php echo number_format($total_bookings); ?> รายการ
    </div>

    <!-- Bookings Table -->
    <div class="recent-section">
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>อุปกรณ์</th>
                        <th>วันที่เช่า</th>
                        <th>ระยะเวลา</th>
                        <th>ราคา</th>
                        <th>สถานะ</th>
                        <th>วันที่จอง</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: #666;">
                            ไม่พบประวัติการจอง
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                    <?php
                    $days = (strtotime($booking['end_date']) - strtotime($booking['start_date'])) / (60*60*24) + 1;
                    ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td>
                            <div>
                                <strong><?php echo htmlspecialchars($booking['equipment_name']); ?></strong>
                                <small style="display: block; color: #666;">
                                    <?php echo htmlspecialchars($booking['brand']); ?> - 
                                    <?php echo htmlspecialchars($booking['category']); ?>
                                </small>
                            </div>
                        </td>
                        <td>
                            <div class="date-range">
                                <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?><br>
                                <small>ถึง</small><br>
                                <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?>
                            </div>
                        </td>
                        <td><?php echo $days; ?> วัน</td>
                        <td>฿<?php echo number_format($booking['total_price'], 2); ?></td>
                        <td>
                            <span class="status status-<?php echo $booking['status']; ?>">
                                <?php 
                                switch($booking['status']) {
                                    case 'pending': echo 'รอยืนยัน'; break;
                                    case 'confirmed': echo 'ยืนยันแล้ว'; break;
                                    case 'cancelled': echo 'ยกเลิกแล้ว'; break;
                                }
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($booking['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="/klonglens/admin/booking_detail.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn-small btn-info">ดู</a>
                                <?php if ($booking['status'] === 'pending'): ?>
                                <a href="/klonglens/admin/confirm_booking.php?id=<?php echo $booking['id']; ?>&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                   class="btn-small btn-success" 
                                   onclick="return confirm('ยืนยันการจองนี้?')">ยืนยัน</a>
                                <a href="/klonglens/admin/cancel_booking.php?id=<?php echo $booking['id']; ?>&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                   class="btn-small btn-danger" 
                                   onclick="return confirm('ยกเลิกการจองนี้?')">ยกเลิก</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?user_id=<?php echo $user_id; ?>&page=<?php echo $page - 1; ?>">
                &laquo; ก่อนหน้า
            </a>
            <?php endif; ?>

            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++):
            ?>
            <?php if ($i == $page): ?>
            <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?user_id=<?php echo $user_id; ?>&page=<?php echo $i; ?>">
                <?php echo $i; ?>
            </a>
            <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?user_id=<?php echo $user_id; ?>&page=<?php echo $page + 1; ?>">
                ถัดไป &raquo;
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div style="margin-top: 30px; text-align: center;">
        <a href="/klonglens/admin/user_detail.php?id=<?php echo $user_id; ?>" class="btn btn-info">กลับไปยังข้อมูลผู้ใช้</a>
        <a href="/klonglens/admin/users.php" class="btn btn-secondary">กลับไปยังรายชื่อผู้ใช้</a>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

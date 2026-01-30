<?php
session_start();
require_once __DIR__ . '/../config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: /klonglens/admin/');
    exit;
}

// Pagination setup
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Filter parameters
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter && $status_filter !== 'all') {
    $where_conditions[] = "b.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($search) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR e.name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if ($date_from) {
    $where_conditions[] = "b.start_date >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if ($date_to) {
    $where_conditions[] = "b.end_date <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "
    SELECT COUNT(*) as total
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN equipment e ON b.equipment_id = e.id
    $where_clause
";

if ($params) {
    $count_stmt = $mysqli->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_bookings = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_bookings = $mysqli->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_bookings / $per_page);

// Get bookings with pagination
$bookings_query = "
    SELECT b.*, 
           u.first_name, u.last_name, u.email, u.phone,
           e.name as equipment_name, e.brand, e.category
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN equipment e ON b.equipment_id = e.id
    $where_clause
    ORDER BY b.created_at DESC
    LIMIT ? OFFSET ?
";

$final_params = array_merge($params, [$per_page, $offset]);
$final_param_types = $param_types . 'ii';

$stmt = $mysqli->prepare($bookings_query);
if ($final_params) {
    $stmt->bind_param($final_param_types, ...$final_params);
}
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <?php if (isset($_SESSION['admin_message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['admin_message_type'] ?? 'success'; ?>" style="margin-bottom: 20px;">
        <?php 
        echo htmlspecialchars($_SESSION['admin_message']); 
        unset($_SESSION['admin_message'], $_SESSION['admin_message_type']);
        ?>
    </div>
    <?php endif; ?>
    <div class="admin-header">
        <h1>จัดการการจอง</h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php" class="active">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters">
        <form method="GET" action="">
            <div class="filter-row">
                <div class="filter-group">
                    <label>ค้นหา</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="ชื่อ, อีเมล, อุปกรณ์...">
                </div>
                
                <div class="filter-group">
                    <label>สถานะ</label>
                    <select name="status">
                        <option value="">ทั้งหมด</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>รอยืนยัน</option>
                        <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>ยืนยันแล้ว</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>ยกเลิกแล้ว</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>วันที่เริ่มต้น</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                
                <div class="filter-group">
                    <label>วันที่สิ้นสุด</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <a href="/klonglens/admin/bookings.php" class="btn btn-secondary">ล้าง</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Summary -->
    <div style="margin-bottom: 20px; color: #666;">
        แสดง <?php echo number_format($total_bookings); ?> รายการ
        <?php if ($where_conditions): ?>
        (กรองแล้ว)
        <?php endif; ?>
    </div>

    <!-- Bookings Table -->
    <div class="recent-section">
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ลูกค้า</th>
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
                        <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                            ไม่พบรายการจองที่ตรงกับเงื่อนไข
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
                            <div class="user-info">
                                <strong><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></strong>
                                <small><?php echo htmlspecialchars($booking['email']); ?></small>
                                <small><?php echo htmlspecialchars($booking['phone']); ?></small>
                            </div>
                        </td>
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
                                <a href="/klonglens/admin/confirm_booking.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn-small btn-success" 
                                   onclick="return confirm('ยืนยันการจองนี้?')">ยืนยัน</a>
                                <a href="/klonglens/admin/cancel_booking.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn-small btn-danger" 
                                   onclick="return confirm('ยกเลิกการจองนี้?')">ยกเลิก</a>
                                <?php elseif ($booking['status'] === 'confirmed'): ?>
                                <a href="/klonglens/admin/cancel_booking.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn-small btn-warning" 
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
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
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
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                <?php echo $i; ?>
            </a>
            <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                ถัดไป &raquo;
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

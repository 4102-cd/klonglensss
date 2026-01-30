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
$search = trim($_GET['search'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$param_types = '';

if ($search) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if ($date_from) {
    $where_conditions[] = "DATE(u.created_at) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if ($date_to) {
    $where_conditions[] = "DATE(u.created_at) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM users u $where_clause";

if ($params) {
    $count_stmt = $mysqli->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_users = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_users = $mysqli->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_users / $per_page);

// Get users with their booking statistics
$users_query = "
    SELECT u.*,
           p.national_id, p.address,
           COUNT(b.id) as total_bookings,
           SUM(CASE WHEN b.status = 'confirmed' THEN b.total_price ELSE 0 END) as total_spent,
           MAX(b.created_at) as last_booking
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    LEFT JOIN bookings b ON u.id = b.user_id
    $where_clause
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
";

$final_params = array_merge($params, [$per_page, $offset]);
$final_param_types = $param_types . 'ii';

$stmt = $mysqli->prepare($users_query);
if ($final_params) {
    $stmt->bind_param($final_param_types, ...$final_params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>จัดการผู้ใช้</h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php" class="active">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <?php
        // Get additional statistics
        $active_users = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE id IN (SELECT DISTINCT user_id FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY))")->fetch_assoc()['count'];
        $new_users_month = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_assoc()['count'];
        $top_customer = $mysqli->query("SELECT u.first_name, u.last_name, SUM(b.total_price) as total FROM users u JOIN bookings b ON u.id = b.user_id WHERE b.status = 'confirmed' GROUP BY u.id ORDER BY total DESC LIMIT 1")->fetch_assoc();
        ?>
        
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3><?php echo number_format($total_users); ?></h3>
                <p>ผู้ใช้ทั้งหมด</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-info">
                <h3><?php echo number_format($active_users); ?></h3>
                <p>ผู้ใช้ที่ใช้งาน (30 วัน)</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">✨</div>
            <div class="stat-info">
                <h3><?php echo number_format($new_users_month); ?></h3>
                <p>สมาชิกใหม่ (30 วัน)</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">👑</div>
            <div class="stat-info">
                <h3><?php echo $top_customer ? htmlspecialchars($top_customer['first_name'] . ' ' . $top_customer['last_name']) : 'ไม่มี'; ?></h3>
                <p>ลูกค้า VIP</p>
                <?php if ($top_customer): ?>
                <small>฿<?php echo number_format($top_customer['total'], 2); ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters">
        <form method="GET" action="">
            <div class="filter-row">
                <div class="filter-group">
                    <label>ค้นหา</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="ชื่อ, อีเมล, เบอร์โทร...">
                </div>
                
                <div class="filter-group">
                    <label>วันที่สมัครจาก</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                
                <div class="filter-group">
                    <label>วันที่สมัครถึง</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <a href="/klonglens/admin/users.php" class="btn btn-secondary">ล้าง</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Summary -->
    <div style="margin-bottom: 20px; color: #666;">
        แสดง <?php echo number_format($total_users); ?> ผู้ใช้
        <?php if ($where_conditions): ?>
        (กรองแล้ว)
        <?php endif; ?>
    </div>

    <!-- Users Table -->
    <div class="recent-section">
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ข้อมูลผู้ใช้</th>
                        <th>ข้อมูลติดต่อ</th>
                        <th>สถิติการจอง</th>
                        <th>ยอดใช้จ่าย</th>
                        <th>วันที่สมัคร</th>
                        <th>การจองล่าสุด</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: #666;">
                            ไม่พบผู้ใช้ที่ตรงกับเงื่อนไข
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td>
                            <div class="user-info">
                                <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                <?php if ($user['national_id']): ?>
                                <small>บัตรประชาชน: <?php echo htmlspecialchars($user['national_id']); ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="user-info">
                                <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                                <small><?php echo htmlspecialchars($user['phone']); ?></small>
                                <?php if ($user['address']): ?>
                                <small style="display: block; margin-top: 5px; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                    <?php echo htmlspecialchars($user['address']); ?>
                                </small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <strong><?php echo $user['total_bookings']; ?></strong> ครั้ง
                        </td>
                        <td style="text-align: right;">
                            <strong>฿<?php echo number_format($user['total_spent'], 2); ?></strong>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['last_booking']): ?>
                            <?php echo date('d/m/Y', strtotime($user['last_booking'])); ?>
                            <?php else: ?>
                            <span style="color: #999;">ยังไม่เคยจอง</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="/klonglens/admin/user_detail.php?id=<?php echo $user['id']; ?>" 
                                   class="btn-small btn-info">ดู</a>
                                <a href="/klonglens/admin/user_bookings.php?user_id=<?php echo $user['id']; ?>" 
                                   class="btn-small btn-primary">จอง</a>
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

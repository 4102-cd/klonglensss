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
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Filter parameters
$search = trim($_GET['search'] ?? '');
$category_filter = $_GET['category'] ?? '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$param_types = '';

if ($search) {
    $where_conditions[] = "(e.name LIKE ? OR e.brand LIKE ? OR e.description LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $param_types .= 'sss';
}

if ($category_filter && $category_filter !== 'all') {
    $where_conditions[] = "e.category = ?";
    $params[] = $category_filter;
    $param_types .= 's';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM equipment e $where_clause";

if ($params) {
    $count_stmt = $mysqli->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_equipment = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_equipment = $mysqli->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_equipment / $per_page);

// Get equipment with booking statistics
$equipment_query = "
    SELECT e.*,
           COUNT(b.id) as total_bookings,
           SUM(CASE WHEN b.status = 'confirmed' THEN b.total_price ELSE 0 END) as total_revenue,
           COUNT(CASE WHEN b.status = 'confirmed' AND b.end_date >= CURDATE() THEN 1 END) as current_bookings
    FROM equipment e
    LEFT JOIN bookings b ON e.id = b.equipment_id
    $where_clause
    GROUP BY e.id
    ORDER BY e.created_at DESC
    LIMIT ? OFFSET ?
";

$final_params = array_merge($params, [$per_page, $offset]);
$final_param_types = $param_types . 'ii';

$stmt = $mysqli->prepare($equipment_query);
if ($final_params) {
    $stmt->bind_param($final_param_types, ...$final_params);
}
$stmt->execute();
$equipment = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>จัดการอุปกรณ์</h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php" class="active">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- Equipment Statistics -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <?php
        // Get additional statistics
        $total_equipment_count = $mysqli->query("SELECT COUNT(*) as count FROM equipment")->fetch_assoc()['count'];
        $total_stock = $mysqli->query("SELECT SUM(stock) as total FROM equipment")->fetch_assoc()['total'];
        $equipment_revenue = $mysqli->query("SELECT SUM(total_price) as revenue FROM bookings WHERE status = 'confirmed'")->fetch_assoc()['revenue'] ?? 0;
        $most_popular = $mysqli->query("
            SELECT e.name, COUNT(b.id) as bookings 
            FROM equipment e 
            LEFT JOIN bookings b ON e.id = b.equipment_id AND b.status = 'confirmed'
            GROUP BY e.id 
            ORDER BY bookings DESC 
            LIMIT 1
        ")->fetch_assoc();
        ?>
        
        <div class="stat-card">
            <div class="stat-icon">📷</div>
            <div class="stat-info">
                <h3><?php echo number_format($total_equipment_count); ?></h3>
                <p>อุปกรณ์ทั้งหมด</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-info">
                <h3><?php echo number_format($total_stock); ?></h3>
                <p>สต็อกรวม</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>฿<?php echo number_format($equipment_revenue, 0); ?></h3>
                <p>รายได้จากอุปกรณ์</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-info">
                <h3><?php echo $most_popular ? htmlspecialchars($most_popular['name']) : 'ไม่มี'; ?></h3>
                <p>อุปกรณ์ยอดนิยม</p>
                <?php if ($most_popular): ?>
                <small><?php echo $most_popular['bookings']; ?> ครั้ง</small>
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
                           placeholder="ชื่อ, ยี่ห้อ, คำอธิบาย...">
                </div>
                
                <div class="filter-group">
                    <label>ประเภท</label>
                    <select name="category">
                        <option value="">ทั้งหมด</option>
                        <option value="camera" <?php echo $category_filter === 'camera' ? 'selected' : ''; ?>>กล้อง</option>
                        <option value="lens" <?php echo $category_filter === 'lens' ? 'selected' : ''; ?>>เลนส์</option>
                        <option value="accessory" <?php echo $category_filter === 'accessory' ? 'selected' : ''; ?>>อุปกรณ์เสริม</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </div>
                
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <a href="/klonglens/admin/equipment.php" class="btn btn-secondary">ล้าง</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Summary -->
    <div style="margin-bottom: 20px; color: #666;">
        แสดง <?php echo number_format($total_equipment); ?> รายการ
        <?php if ($where_conditions): ?>
        (กรองแล้ว)
        <?php endif; ?>
    </div>

    <!-- Equipment Grid -->
    <div class="equipment-grid">
        <?php if (empty($equipment)): ?>
        <div style="text-align: center; padding: 40px; color: #666; grid-column: 1 / -1;">
            ไม่พบอุปกรณ์ที่ตรงกับเงื่อนไข
        </div>
        <?php else: ?>
        <?php foreach ($equipment as $item): ?>
        <div class="equipment-card">
            <?php if ($item['image']): ?>
            <div class="equipment-image">
                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                     alt="<?php echo htmlspecialchars($item['name']); ?>">
            </div>
            <?php endif; ?>
            
            <div class="equipment-info">
                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                <p class="equipment-brand"><?php echo htmlspecialchars($item['brand']); ?></p>
                
                <div class="equipment-category">
                    <?php 
                    switch($item['category']) {
                        case 'camera': echo 'กล้อง'; break;
                        case 'lens': echo 'เลนส์'; break;
                        case 'accessory': echo 'อุปกรณ์เสริม'; break;
                        default: echo htmlspecialchars($item['category']); break;
                    }
                    ?>
                </div>
                
                <div class="equipment-price">
                    ฿<?php echo number_format($item['price_per_day'], 2); ?>/วัน
                </div>
                
                <div class="equipment-stock">
                    สต็อก: <?php echo $item['stock']; ?> ชิ้น
                    <?php if ($item['current_bookings'] > 0): ?>
                    <span style="color: #dc3545; font-size: 12px;">
                        (ใช้งาน <?php echo $item['current_bookings']; ?>)
                    </span>
                    <?php endif; ?>
                </div>
                
                <div class="equipment-stats">
                    <small>
                        📊 จอง <?php echo $item['total_bookings']; ?> ครั้ง | 
                        💰 ฿<?php echo number_format($item['total_revenue'], 0); ?>
                    </small>
                </div>
                
                <div class="equipment-actions">
                    <a href="/klonglens/equipment.php?id=<?php echo $item['id']; ?>" 
                       class="btn-small btn-info" target="_blank">ดู</a>
                    <a href="/klonglens/admin/equipment_bookings.php?equipment_id=<?php echo $item['id']; ?>" 
                       class="btn-small btn-primary">การจอง</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination" style="margin-top: 30px;">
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

<style>
.equipment-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.equipment-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition: transform 0.3s;
}

.equipment-card:hover {
    transform: translateY(-2px);
}

.equipment-image {
    height: 200px;
    overflow: hidden;
    background: #f8f9fa;
}

.equipment-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.equipment-info {
    padding: 20px;
}

.equipment-info h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 16px;
}

.equipment-brand {
    color: #666;
    font-size: 14px;
    margin: 0 0 10px 0;
}

.equipment-category {
    display: inline-block;
    background: #e9ecef;
    color: #495057;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 12px;
    margin-bottom: 10px;
}

.equipment-price {
    font-size: 18px;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.equipment-stock {
    font-size: 14px;
    color: #666;
    margin-bottom: 10px;
}

.equipment-stats {
    border-top: 1px solid #e9ecef;
    padding-top: 10px;
    margin-bottom: 15px;
}

.equipment-actions {
    display: flex;
    gap: 10px;
}
</style>

<?php include __DIR__ . '/partials/footer.php'; ?>

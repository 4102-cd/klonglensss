<?php
session_start();
require_once __DIR__ . '/../config.php';

// Simple admin authentication - you should implement proper admin user system
$ADMIN_USERNAME = 'admin';
$ADMIN_PASSWORD = 'admin555'; // Change this!

if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['admin_login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if ($username === $ADMIN_USERNAME && $password === $ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            header('Location: /klonglens/admin/');
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
    
    // Show login form
    include __DIR__ . '/login.php';
    exit;
}

// Fetch statistics
$stats = [];

// Total users
$result = $mysqli->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $result->fetch_assoc()['count'];

// Total bookings
$result = $mysqli->query("SELECT COUNT(*) as count FROM bookings");
$stats['total_bookings'] = $result->fetch_assoc()['count'];

// Total revenue
$result = $mysqli->query("SELECT SUM(total_price) as revenue FROM bookings WHERE status = 'confirmed'");
$stats['total_revenue'] = $result->fetch_assoc()['revenue'] ?? 0;

// Recent bookings
$recent_bookings = $mysqli->query("
    SELECT b.*, u.first_name, u.last_name, u.email, e.name as equipment_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN equipment e ON b.equipment_id = e.id
    ORDER BY b.created_at DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Booking statistics by status
$booking_stats = $mysqli->query("
    SELECT status, COUNT(*) as count 
    FROM bookings 
    GROUP BY status
")->fetch_all(MYSQLI_ASSOC);

// Monthly revenue
$monthly_revenue = $mysqli->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        SUM(total_price) as revenue,
        COUNT(*) as bookings
    FROM bookings 
    WHERE status = 'confirmed' 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetch_all(MYSQLI_ASSOC);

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
        <h1>Admin Dashboard - KlongLens</h1>
        <div class="admin-nav">
            <a href="/klonglens/admin/" class="active">Dashboard</a>
            <a href="/klonglens/admin/bookings.php">จัดการการจอง</a>
            <a href="/klonglens/admin/users.php">จัดการผู้ใช้</a>
            <a href="/klonglens/admin/equipment.php">จัดการอุปกรณ์</a>
            <a href="/klonglens/admin/logout.php">ออกจากระบบ</a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_users']); ?></h3>
                <p>ผู้ใช้ทั้งหมด</p>
            </div>
        </div>
        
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
                <h3>฿<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                <p>รายได้รวม</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <h3><?php echo count($monthly_revenue); ?></h3>
                <p>เดือนที่มีรายได้</p>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-container">
            <h3>สถิติการจองตามสถานะ</h3>
            <canvas id="bookingStatusChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>รายได้รายเดือน</h3>
            <canvas id="monthlyRevenueChart"></canvas>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="recent-section">
        <h3>การจองล่าสุด</h3>
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ลูกค้า</th>
                        <th>อุปกรณ์</th>
                        <th>วันที่เช่า</th>
                        <th>ราคา</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_bookings as $booking): ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td>
                            <div class="user-info">
                                <strong><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></strong>
                                <small><?php echo htmlspecialchars($booking['email']); ?></small>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($booking['equipment_name']); ?></td>
                        <td>
                            <div class="date-range">
                                <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?> - 
                                <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?>
                            </div>
                        </td>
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
                        <td>
                            <div class="action-buttons">
                                <a href="/klonglens/admin/booking_detail.php?id=<?php echo $booking['id']; ?>" class="btn-small btn-info">ดู</a>
                                <?php if ($booking['status'] === 'pending'): ?>
                                <a href="/klonglens/admin/confirm_booking.php?id=<?php echo $booking['id']; ?>" class="btn-small btn-success">ยืนยัน</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <a href="/klonglens/admin/bookings.php" class="btn btn-primary">ดูการจองทั้งหมด</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Booking Status Chart
const bookingStatusData = <?php echo json_encode($booking_stats); ?>;
const statusCtx = document.getElementById('bookingStatusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: bookingStatusData.map(item => {
            switch(item.status) {
                case 'pending': return 'รอยืนยัน';
                case 'confirmed': return 'ยืนยันแล้ว';
                case 'cancelled': return 'ยกเลิกแล้ว';
                default: return item.status;
            }
        }),
        datasets: [{
            data: bookingStatusData.map(item => item.count),
            backgroundColor: ['#ffc107', '#28a745', '#dc3545'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Monthly Revenue Chart
const monthlyData = <?php echo json_encode($monthly_revenue); ?>;
const revenueCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(item => item.month).reverse(),
        datasets: [{
            label: 'รายได้ (บาท)',
            data: monthlyData.map(item => item.revenue).reverse(),
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '฿' + value.toLocaleString();
                    }
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

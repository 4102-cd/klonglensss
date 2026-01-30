<?php
session_start();
require_once __DIR__ . '/config.php';
include __DIR__ . '/partials/header.php';

// Filters
$q = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';
$brand = $_GET['brand'] ?? '';

$sql = "SELECT * FROM equipment WHERE 1";
$types = '';
$params = [];

if($q !== '') { $sql .= " AND (name LIKE CONCAT('%', ?, '%') OR description LIKE CONCAT('%', ?, '%'))"; $types .= 'ss'; $params[] = $q; $params[] = $q; }
if($category !== '') { $sql .= " AND category = ?"; $types .= 's'; $params[] = $category; }
if($brand !== '') { $sql .= " AND brand = ?"; $types .= 's'; $params[] = $brand; }

$sql .= " ORDER BY created_at DESC";
$stmt = $mysqli->prepare($sql);
if($types !== ''){ $stmt->bind_param($types, ...$params); }
$stmt->execute();
$res = $stmt->get_result();
?>
<div class="hero">
  <div class="card">
    <h2>เช่าอุปกรณ์ถ่ายภาพ</h2>
    <p class="small">ค้นหา จอง และรับอุปกรณ์ได้สะดวกสบาย</p>
    <form class="searchbar" method="get" action="/klonglens/index.php#catalog">
      <input class="input" type="text" name="q" placeholder="ค้นหาอุปกรณ์ (เช่น Sony, 24-70)" value="<?php echo htmlspecialchars($q); ?>">
      <select name="category" class="input" style="max-width:180px">
        <option value="">ทุกประเภท</option>
        <option value="camera" <?php if($category==='camera') echo 'selected'; ?>>กล้อง</option>
        <option value="lens" <?php if($category==='lens') echo 'selected'; ?>>เลนส์</option>
        <option value="accessory" <?php if($category==='accessory') echo 'selected'; ?>>อุปกรณ์เสริม</option>
      </select>
      <input class="input" style="max-width:160px" type="text" name="brand" placeholder="ยี่ห้อ" value="<?php echo htmlspecialchars($brand); ?>">
      <button class="btn" type="submit">ค้นหา</button>
    </form>
  </div>
  <div class="ill"><img src= "https://www.zoomcamera.net/wp-content/uploads/2019/08/travel-mirrorless-camera-budget-30k_zoomcamera-cover-1024x538.jpg" alt="กล้อง"></div>
</div>

<h3 id="catalog" style="margin-top:24px">อุปกรณ์แนะนำ</h3>
<div class="grid">
<?php while($row = $res->fetch_assoc()): ?>
  <div class="card">
    <img class="item-img" src="<?php echo htmlspecialchars($row['image'] ?? ''); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
    <h4 style="margin:5px 0 6px"><?php echo htmlspecialchars($row['name']); ?></h4>
    <div class="small"><?php echo htmlspecialchars($row['brand']); ?> · <span class="badge"><?php echo ($row['category']=='camera'?'กล้อง':($row['category']=='lens'?'เลนส์':'อุปกรณ์เสริม')); ?></span></div>
    <div style="margin:8px 0"><strong><?php echo number_format($row['price_per_day'],2); ?></strong> บาท/บาท</div>
    <a class="btn" href="/klonglens/equipment.php?id=<?php echo $row['id']; ?>">รายละเอียด</a>
  </div>
<?php endwhile; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>


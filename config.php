<?php
// Database Config สำหรับ InfinityFree
$DB_HOST = "localhost";   // Hostname ดูจาก InfinityFree
$DB_USER = "root";              // Database Username (ลบช่องว่างออก)
$DB_PASS = "";                     // Database Password
$DB_NAME = "klonglens";  // Database Name

// สร้าง Connection
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// ตรวจสอบการเชื่อมต่อ
if ($mysqli->connect_errno) {
    die('❌ Database connection failed: ' . $mysqli->connect_error);
}

// ตั้ง charset ให้รองรับภาษาไทย
$mysqli->set_charset('utf8mb4');

// ฟังก์ชันเช็ก session
function is_logged_in(){ 
    return isset($_SESSION['user_id']); 
}

function require_login(){
    if(!is_logged_in()){
        header('Location: /klonglens/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/klonglens/index.php'));
        exit;
    }
}
?>

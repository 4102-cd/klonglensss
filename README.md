
# Klonglens (PHP/MySQL)

โปรเจ็กต์ตัวอย่างเว็บเช่าอุปกรณ์ถ่ายภาพ โทนสีครีม-ขาว ใช้ PHP + MySQL + HTML/CSS

## ติดตั้ง
1. สร้างฐานข้อมูล MySQL ชื่อ `klonglens` (หรือแก้ไขใน `config.php`)
2. นำไฟล์ `schema.sql` ไป import
3. วางโฟลเดอร์ `klonglens` ใน webroot (เช่น `htdocs/` ของ XAMPP หรือ `www/` ของ Laragon)
4. เปิด `http://localhost/klonglens/index.php`

## โฟลเดอร์
- `index.php` ค้นหา + แคตตาล็อก
- `login.php`, `register.php`, `logout.php`
- `profile.php` ลงทะเบียนข้อมูลส่วนตัว (เลขบัตร 13 หลัก, ที่อยู่)
- `equipment.php` หน้ารายละเอียด + เช็ควันว่าง
- `book.php` สรุปและไปยืนยัน
- `confirm.php` ยืนยันการจอง (บันทึกเป็น confirmed)
- `reviews.php` เขียนและดูรีวิว
- `api/check_availability.php` เช็คคิว

> โค้ดใช้ `mysqli + prepared statements`, `password_hash`, และ validate เบื้องต้น

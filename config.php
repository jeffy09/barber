<?php
/**
 * ไฟล์ตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL
 */

$host = "localhost";      // ส่วนใหญ่เป็น localhost
$username = "root";       // ชื่อผู้ใช้งาน default ของ XAMPP คือ root
$password = "";           // รหัสผ่าน default ของ XAMPP คือค่าว่าง
$dbname = "bank_barber";  // ชื่อฐานข้อมูลที่เราสร้างใน SQL

// สร้างการเชื่อมต่อ
$conn = mysqli_connect($host, $username, $password, $dbname);

// ตรวจสอบการเชื่อมต่อ
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ตั้งค่าให้รองรับภาษาไทย
mysqli_set_charset($conn, "utf8");
?>
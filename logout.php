<?php
session_start();
session_destroy();
header("Location: login.php");
exit();
?>
3.  **ทดสอบอีกครั้ง:** กลับไปที่หน้า `login.php` แล้วล็อกอินด้วย **admin / 060363** อีกครั้ง คราวนี้ระบบจะพาคุณเข้าสู่หน้าแผงควบคุมแอดมิน (Dashboard) ตามที่ต้องการแล้วครับ
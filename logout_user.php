<?php
session_start();
// ลบข้อมูล session ของลูกค้าเท่านั้น (ไม่กระทบแอดมินถ้าล็อกอินค้างไว้คนละหน้า)
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
header("Location: index.php");
exit();
?>
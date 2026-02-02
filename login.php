<?php
/**
 * Login Page - ฉบับแก้ไขให้เข้าสู่ระบบได้แน่นอน
 */
session_start();
require_once 'config.php';

// ถ้าล็อกอินอยู่แล้วให้ไปหน้า Dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // ค้นหาชื่อผู้ใช้
    $sql = "SELECT * FROM admins WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $admin = mysqli_fetch_assoc($result);
        
        // ตรวจสอบรหัสผ่าน (เช็คทั้งแบบข้อความธรรมดา และแบบ password_hash)
        if ($password === $admin['password'] || password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบผู้ดูแล - Beauty Salon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .bg-gradient { background: linear-gradient(135deg, #a855f7 0%, #6366f1 100%); }
    </style>
</head>
<body class="bg-blue-500 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient p-8 text-center text-white">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/20 rounded-full mb-4">
                <span class="text-4xl">👤</span>
            </div>
            <h1 class="text-2xl font-bold">เข้าสู่ระบบผู้ดูแล</h1>
            <p class="text-white/80 text-sm">Beauty Salon - ระบบจองคิวออนไลน์</p>
        </div>

        <!-- Form -->
        <div class="p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-500 p-3 rounded-lg text-sm mb-6 border border-red-100 flex items-center">
                    <span class="mr-2">⚠️</span> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อผู้ใช้</label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-400">👤</span>
                        <input type="text" name="username" required 
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none transition"
                            placeholder="กรอกชื่อผู้ใช้">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่าน</label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-400">🔒</span>
                        <input type="password" name="password" required 
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none transition"
                            placeholder="กรอกรหัสผ่าน">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-purple-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:opacity-90 transition shadow-lg flex items-center justify-center">
                    <span class="mr-2">↪️</span> เข้าสู่ระบบ
                </button>
            </form>

            <div class="mt-8 text-center">
                <a href="index.php" class="text-sm text-gray-500 hover:text-purple-600 transition flex items-center justify-center">
                    <span class="mr-1">⬅️</span> กลับไปยังหน้าเว็บไซต์
                </a>
            </div>
        </div>
    </div>

</body>
</html>
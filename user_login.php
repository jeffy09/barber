<?php
/**
 * User Login & Registration - หน้าเข้าสู่ระบบและสมัครสมาชิกสำหรับลูกค้า
 */
session_start();
require_once 'config.php';

// ถ้าล็อกอินอยู่แล้วให้ไปหน้าจองคิว
if (isset($_SESSION['user_id'])) {
    header("Location: booking.php");
    exit();
}

$error = "";
$success = "";

// ประมวลผลการสมัครสมาชิก (Register)
if (isset($_POST['register'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = $_POST['password']; // เก็บแบบข้อความธรรมดาตามที่คุณต้องการ (หรือใช้ password_hash ได้)

    // ตรวจสอบเบอร์โทรซ้ำ
    $check = mysqli_query($conn, "SELECT id FROM users WHERE phone = '$phone'");
    if (mysqli_num_rows($check) > 0) {
        $error = "เบอร์โทรศัพท์นี้ถูกใช้งานแล้ว";
    } else {
        $sql = "INSERT INTO users (fullname, phone, password) VALUES ('$fullname', '$phone', '$password')";
        if (mysqli_query($conn, $sql)) {
            $success = "สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ";
        } else {
            $error = "เกิดข้อผิดพลาดในการสมัครสมาชิก";
        }
    }
}

// ประมวลผลการเข้าสู่ระบบ (Login)
if (isset($_POST['login'])) {
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE phone = '$phone' AND password = '$password' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['fullname'];
        header("Location: booking.php");
        exit();
    } else {
        $error = "เบอร์โทรศัพท์หรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบลูกค้า - Bank Barber</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; }
        .gradient-bg { background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row">
        <!-- ด้านซ้าย: ตกแต่ง -->
        <div class="md:w-1/2 gradient-bg p-12 text-white flex flex-col justify-center items-center text-center">
            <div class="text-6xl mb-6">✂️</div>
            <h1 class="text-3xl font-bold mb-4">ยินดีต้อนรับสู่<br>Bank Barber</h1>
            <p class="opacity-80 font-light">กรุณาเข้าสู่ระบบเพื่อทำการจองคิวและรับบริการจากช่างมืออาชีพของเรา</p>
        </div>

        <!-- ด้านขวา: ฟอร์ม -->
        <div class="md:w-1/2 p-8 md:p-12">
            <!-- สลับฟอร์มด้วย JavaScript -->
            <div id="login-form">
                <h2 class="text-2xl font-bold mb-6 text-slate-800">เข้าสู่ระบบลูกค้า</h2>
                
                <?php if($error): ?>
                    <div class="bg-red-50 text-red-500 p-3 rounded-lg text-sm mb-4 border border-red-100"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="bg-green-50 text-green-500 p-3 rounded-lg text-sm mb-4 border border-green-100"><?php echo $success; ?></div>
                <?php endif; ?>

                <form action="user_login.php" method="POST" class="space-y-4">
                    <input type="hidden" name="login" value="1">
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">เบอร์โทรศัพท์</label>
                        <input type="tel" name="phone" required class="w-full p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">รหัสผ่าน</label>
                        <input type="password" name="password" required class="w-full p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg">เข้าสู่ระบบ</button>
                </form>
                <p class="mt-6 text-center text-sm text-slate-500">
                    ยังไม่มีบัญชี? <button onclick="toggleForm()" class="text-blue-600 font-bold hover:underline">สมัครสมาชิกที่นี่</button>
                </p>
            </div>

            <div id="register-form" class="hidden">
                <h2 class="text-2xl font-bold mb-6 text-slate-800">สมัครสมาชิกใหม่</h2>
                <form action="user_login.php" method="POST" class="space-y-4">
                    <input type="hidden" name="register" value="1">
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">ชื่อ-นามสกุล</label>
                        <input type="text" name="fullname" required class="w-full p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">เบอร์โทรศัพท์</label>
                        <input type="tel" name="phone" required class="w-full p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">รหัสผ่าน</label>
                        <input type="password" name="password" required class="w-full p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 outline-none transition">
                    </div>
                    <button type="submit" class="w-full bg-purple-600 text-white py-3 rounded-xl font-bold hover:bg-purple-700 transition shadow-lg">สมัครสมาชิก</button>
                </form>
                <p class="mt-6 text-center text-sm text-slate-500">
                    มีบัญชีอยู่แล้ว? <button onclick="toggleForm()" class="text-purple-600 font-bold hover:underline">เข้าสู่ระบบที่นี่</button>
                </p>
            </div>
            
            <div class="mt-8 text-center">
                <a href="index.php" class="text-xs text-slate-400 hover:text-slate-600">← กลับหน้าแรกเว็บไซต์</a>
            </div>
        </div>
    </div>

    <script>
        function toggleForm() {
            document.getElementById('login-form').classList.toggle('hidden');
            document.getElementById('register-form').classList.toggle('hidden');
        }
    </script>
</body>
</html>
<?php
/**
 * Index Page - หน้าแรกสำหรับลูกค้า (ดีไซน์ตามรูปภาพที่ลูกค้าต้องการ)
 */
require_once 'config.php';

// ดึงข้อมูลบริการทั้งหมด (เพื่อมาแสดงในส่วนบริการ)
$sql_services = "SELECT * FROM services ORDER BY id DESC";
$result_services = mysqli_query($conn, $sql_services);

// ดึงข้อมูลช่างทั้งหมด (เพื่อมาแสดงในส่วนช่าง)
$sql_stylists = "SELECT * FROM stylists ORDER BY id DESC";
$result_stylists = mysqli_query($conn, $sql_stylists);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Barber - ระบบจองคิวออนไลน์</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #ffffff; }
        .gradient-bg { background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="antialiased text-slate-800">

    <!-- Navigation Bar -->
    <nav class="bg-[#2563eb] text-white p-4 sticky top-0 z-50 shadow-md">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <span class="text-xl font-bold">✂️ Beauty Salon - ระบบจองคิวออนไลน์</span>
            </div>
            <div class="hidden md:flex space-x-8 text-sm font-medium">
                <a href="#home" class="hover:text-blue-200 transition">หน้าแรก</a>
                <a href="#booking" class="hover:text-blue-200 transition">จองคิว</a>
                <a href="login.php" class="hover:text-blue-200 transition">เข้าสู่ระบบผู้ดูแล</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section (ส่วนสีม่วงที่หายไป) -->
    <header id="home" class="container mx-auto px-4 py-10">
        <div class="gradient-bg rounded-2xl p-16 md:p-24 text-center text-white shadow-xl relative overflow-hidden">
            <div class="relative z-10">
                <h1 class="text-4xl md:text-5xl font-bold mb-6">ยินดีต้อนรับสู่บริการจองคิวออนไลน์</h1>
                <p class="text-lg md:text-xl mb-10 opacity-90">จองคิวล่วงหน้าเพื่อประสบการณ์ที่ดีที่สุดกับช่างมืออาชีพของเรา</p>
                <a href="booking.php" class="bg-white text-slate-800 px-8 py-3 rounded-lg font-bold inline-flex items-center hover:scale-105 transition transform shadow-lg">
                    <span class="mr-2">📅</span> จองคิวเลย
                </a>
            </div>
        </div>
    </header>

    <!-- Why Choose Us Section -->
    <section class="container mx-auto px-4 py-16">
        <div class="max-w-5xl">
            <h2 class="text-3xl font-bold mb-8 text-slate-800">ทำไมต้องเลือกเรา?</h2>
            <p class="text-slate-500 mb-10 leading-relaxed text-lg">
                เรามุ่งมั่นที่จะมอบบริการที่มีคุณภาพสูงสุดให้กับลูกค้าทุกท่าน ด้วยทีมงานที่มีประสบการณ์และทักษะเฉพาะทาง
            </p>
            <ul class="space-y-5 mb-10">
                <li class="flex items-center text-slate-700 text-lg">
                    <span class="text-green-500 mr-4 text-2xl">✅</span> ช่างมืออาชีพที่ได้รับการฝึกอบรมมาอย่างดี
                </li>
                <li class="flex items-center text-slate-700 text-lg">
                    <span class="text-green-500 mr-4 text-2xl">✅</span> ใช้ผลิตภัณฑ์ที่มีคุณภาพสูงและปลอดภัย
                </li>
                <li class="flex items-center text-slate-700 text-lg">
                    <span class="text-green-500 mr-4 text-2xl">✅</span> บรรยากาศที่ผ่อนคลายและเป็นมิตร
                </li>
                <li class="flex items-center text-slate-700 text-lg">
                    <span class="text-green-500 mr-4 text-2xl">✅</span> ระบบจองคิวออนไลน์ที่สะดวกรวดเร็ว
                </li>
            </ul>
            <a href="booking.php" id="booking" class="bg-[#1d4ed8] text-white px-10 py-4 rounded-md font-bold hover:bg-blue-800 transition shadow-lg inline-block">
                จองคิวทันที
            </a>
        </div>
    </section>

    <!-- Services Section (ดึงจากฐานข้อมูล) -->
    <section id="services" class="container mx-auto px-4 py-16 border-t border-slate-100">
        <h2 class="text-3xl font-bold mb-10 text-center">บริการของเรา</h2>
        
        <?php if ($result_services && mysqli_num_rows($result_services) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php while($row = mysqli_fetch_assoc($result_services)): ?>
                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 hover:shadow-xl transition">
                        <div class="text-3xl mb-4">💈</div>
                        <h3 class="text-xl font-bold mb-2"><?php echo htmlspecialchars($row['service_name']); ?></h3>
                        <p class="text-slate-500 text-sm mb-4">ใช้เวลา <?php echo $row['duration_minutes']; ?> นาที</p>
                        <div class="flex items-center justify-between">
                            <span class="text-2xl font-bold text-blue-600">฿<?php echo number_format($row['price'], 0); ?></span>
                            <a href="booking.php?service=<?php echo $row['id']; ?>" class="text-blue-600 font-semibold">จอง →</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-10">
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 mb-6 inline-flex items-center text-blue-700">
                    <span class="mr-2">ℹ️</span> ยังไม่มีข้อมูลบริการ (เพิ่มข้อมูลได้ที่หน้า Admin)
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Stylists Section (ดึงจากฐานข้อมูล) -->
    <section id="stylists" class="container mx-auto px-4 py-16 border-t border-slate-100">
        <h2 class="text-3xl font-bold mb-10 text-center">ช่างมืออาชีพของเรา</h2>
        
        <?php if ($result_stylists && mysqli_num_rows($result_stylists) > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <?php while($row = mysqli_fetch_assoc($result_stylists)): ?>
                    <div class="text-center">
                        <div class="w-32 h-32 bg-slate-100 rounded-full mx-auto mb-4 flex items-center justify-center text-4xl">👤</div>
                        <h3 class="font-bold text-lg"><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p class="text-blue-600 text-sm"><?php echo htmlspecialchars($row['nickname']); ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-10">
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 inline-flex items-center text-blue-700">
                    <span class="mr-2">ℹ️</span> ยังไม่มีข้อมูลช่าง (เพิ่มข้อมูลได้ที่หน้า Admin)
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Testimonials Section -->
    <section class="container mx-auto px-4 py-20 bg-white rounded-3xl shadow-inner mt-12 border-t border-slate-100">
        <h2 class="text-3xl font-bold mb-16 text-center text-slate-800">ลูกค้าของเราพูดถึงเรา</h2>
        <div class="grid md:grid-cols-3 gap-10">
            <!-- Review 1 -->
            <div class="bg-slate-50 p-8 rounded-2xl border border-slate-100 relative">
                <div class="text-yellow-400 mb-4 text-xl">⭐⭐⭐⭐⭐</div>
                <p class="text-slate-600 text-sm mb-8 leading-relaxed">
                    ประทับใจมากกับบริการที่นี่ ช่างฝีมือดี สระผมสวยมาก และการจองคิวออนไลน์ก็สะดวกมาก ไม่ต้องมานั่งรอที่ร้านให้เสียเวลา
                </p>
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center text-white font-bold mr-4">W</div>
                    <div>
                        <div class="font-bold text-slate-800 text-sm">พิมพ์ใจ สุขสันต์</div>
                        <div class="text-xs text-blue-600 font-medium">ลูกค้าประจำ</div>
                    </div>
                </div>
            </div>
            <!-- Review 2 -->
            <div class="bg-slate-50 p-8 rounded-2xl border border-slate-100 relative">
                <div class="text-yellow-400 mb-4 text-xl">⭐⭐⭐⭐⭐</div>
                <p class="text-slate-600 text-sm mb-8 leading-relaxed">
                    ร้านสวยงาม สะอาด บรรยากาศดี ช่างมีความเชี่ยวชาญให้คำแนะนำดี ทำผมออกมาตรงตามความต้องการ ระบบจองก็ใช้งานง่าย
                </p>
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center text-white font-bold mr-4">น</div>
                    <div>
                        <div class="font-bold text-slate-800 text-sm">นภาพร ใจดี</div>
                        <div class="text-xs text-blue-600 font-medium">ลูกค้าใหม่</div>
                    </div>
                </div>
            </div>
            <!-- Review 3 -->
            <div class="bg-slate-50 p-8 rounded-2xl border border-slate-100 relative">
                <div class="text-yellow-400 mb-4 text-xl">⭐⭐⭐⭐⭐</div>
                <p class="text-slate-600 text-sm mb-8 leading-relaxed">
                    ประทับใจทุกครั้งที่มาใช้บริการ ทั้งความเป็นมืออาชีพของช่าง และระบบจองคิวที่สะดวกมาก ไม่ต้องเสียเวลารอคิวนาน ขอบคุณมากค่ะ
                </p>
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-red-500 rounded-full flex items-center justify-center text-white font-bold mr-4">ส</div>
                    <div>
                        <div class="font-bold text-slate-800 text-sm">สมใจ รักสวย</div>
                        <div class="text-xs text-blue-600 font-medium">ลูกค้าประจำ</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="gradient-bg py-10 mt-20 text-center text-white/80 text-sm">
        <p>&copy; 2026 Bank Barber - ระบบจองคิวออนไลน์</p>
    </footer>

</body>
</html>
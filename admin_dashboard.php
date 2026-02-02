<?php
/**
 * Bank Barber - Admin Dashboard (Smart Filtering)
 * ปรับปรุงให้หน้าแรกแสดงเฉพาะรายการที่ยังไม่ได้จัดการ (Pending เท่านั้น)
 */
session_start();
require_once 'config.php';

// --- รับค่าหน้าปัจจุบันจาก URL (Default คือ dashboard) ---
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// --- ส่วนจัดการการเปลี่ยนสถานะ (Update Status) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $booking_id = (int)$_GET['id'];
    $action = $_GET['action'];
    $new_status = "";

    if ($action == 'approve') {
        $new_status = 'confirmed';
    } elseif ($action == 'reject') {
        $new_status = 'cancelled';
    }

    if ($new_status != "") {
        $update_sql = "UPDATE bookings SET status = '$new_status' WHERE id = '$booking_id'";
        mysqli_query($conn, $update_sql);
        // เมื่อกดแล้วให้กลับมาหน้าที่เดิมเพื่อให้รายการหายไป (ถ้าอยู่หน้า dashboard)
        header("Location: admin_dashboard.php?page=" . $page);
        exit();
    }
}

// --- ดึงสถิติภาพรวม ---
$count_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) as total FROM bookings WHERE status = 'pending'"))['total'];
$count_services = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) as total FROM services"))['total']; 
$count_stylists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) as total FROM stylists"))['total']; 

// --- ฟังก์ชันช่วยเหลือ ---
function getServiceName($id) {
    // ในโปรเจกต์จริงควรดึงจากตาราง services แต่ตัวอย่างนี้ใช้ Array Mapping ตามที่เคยทำไว้
    $list = [1 => 'ตัดผมเด็ก', 2 => 'ตัดผมเด็กโต', 3 => 'ตัดผมผู้ใหญ่', 4 => 'สระไดร์', 5 => 'โกนหนวด'];
    return isset($list[$id]) ? $list[$id] : "หลายบริการ";
}

function getStatusBadge($status) {
    if($status == 'pending') return '<span class="status-badge status-pending">รอการยืนยัน</span>';
    if($status == 'confirmed') return '<span class="status-badge status-confirmed">ยืนยันแล้ว</span>';
    return '<span class="status-badge status-cancelled">ยกเลิกแล้ว</span>';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Bank Barber Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .sidebar-link.active {
            background-color: #2563eb;
            color: white;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .status-pending { background-color: #fef9c3; color: #854d0e; }
        .status-confirmed { background-color: #dcfce7; color: #166534; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }
    </style>
</head>
<body class="bg-slate-100 flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-[#1e293b] text-slate-300 flex flex-col no-print fixed h-full">
        <div class="p-6 border-b border-slate-700 text-center">
            <h2 class="font-bold text-white text-xl">Bank Barber</h2>
            <p class="text-[10px] text-slate-400 mt-1 uppercase tracking-widest">Management System</p>
        </div>

        <nav class="flex-1 p-4 space-y-2">
            <a href="admin_dashboard.php?page=dashboard" class="sidebar-link <?php echo $page == 'dashboard' ? 'active' : ''; ?> flex items-center gap-3 p-3 rounded-xl hover:bg-slate-800 transition-all">
                <span>📊</span> หน้าแรก (งานค้าง)
            </a>
            <a href="admin_dashboard.php?page=bookings" class="sidebar-link <?php echo $page == 'bookings' ? 'active' : ''; ?> flex items-center gap-3 p-3 rounded-xl hover:bg-slate-800 transition-all">
                <span>📅</span> รายการจองคิวทั้งหมด
            </a>
            <a href="#" class="sidebar-link flex items-center gap-3 p-3 rounded-xl hover:bg-slate-800 transition-all opacity-50 cursor-not-allowed">
                <span>🧴</span> จัดการบริการ
            </a>
            <a href="#" class="sidebar-link flex items-center gap-3 p-3 rounded-xl hover:bg-slate-800 transition-all opacity-50 cursor-not-allowed">
                <span>👨‍🦱</span> จัดการช่าง
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <a href="logout_user.php" class="flex items-center gap-3 p-3 rounded-xl text-red-400 hover:bg-red-900/20 transition-all">
                <span>🚪</span> ออกจากระบบ
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-8 ml-64">
        
        <?php if($page == 'dashboard'): ?>
            <!-- PAGE: DASHBOARD (SHOW ONLY PENDING) -->
            <header class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">แผงควบคุมหลัก</h1>
                    <p class="text-slate-500 text-sm">จัดการรายการจองที่รอการยืนยัน</p>
                </div>
                <div class="bg-white px-4 py-2 rounded-lg shadow-sm border text-sm text-slate-500">📅 <?php echo date('d/m/Y'); ?></div>
            </header>

            <div class="grid grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-orange-500">
                    <p class="text-slate-400 text-sm">รายการที่ต้องจัดการ</p>
                    <h3 class="text-4xl font-bold text-orange-600"><?php echo $count_pending; ?></h3>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-purple-500">
                    <p class="text-slate-400 text-sm">บริการที่มี</p>
                    <h3 class="text-4xl font-bold text-purple-600"><?php echo $count_services; ?></h3>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-green-500">
                    <p class="text-slate-400 text-sm">ช่างในร้าน</p>
                    <h3 class="text-4xl font-bold text-green-600"><?php echo $count_stylists; ?></h3>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border">
                <div class="p-6 border-b flex justify-between items-center">
                    <h3 class="font-bold flex items-center gap-2">
                        <span class="w-2 h-2 bg-orange-500 rounded-full animate-pulse"></span>
                        รายการรอการยืนยัน (Pending)
                    </h3>
                    <span class="text-xs text-slate-400 italic">* รายการที่ยืนยันแล้วจะถูกย้ายไปที่เมนูรายการจองคิว</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-400 text-[10px] uppercase">
                        <tr>
                            <th class="px-6 py-3">ลูกค้า</th>
                            <th class="px-6 py-3">บริการ</th>
                            <th class="px-6 py-3">ช่าง</th>
                            <th class="px-6 py-3">วัน/เวลา</th>
                            <th class="px-6 py-3 text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php 
                        // แก้ไข SQL: เพิ่มเงื่อนไข WHERE status = 'pending' เพื่อให้รายการหายไปเมื่อถูกจัดการ
                        $sql = "SELECT b.*, s.nickname as stylist_nick 
                                FROM bookings b 
                                LEFT JOIN stylists s ON b.stylist_id = s.id 
                                WHERE b.status = 'pending'
                                ORDER BY b.booking_date ASC, b.booking_time ASC";
                        $res = mysqli_query($conn, $sql);
                        if(mysqli_num_rows($res) > 0):
                            while($row = mysqli_fetch_assoc($res)): ?>
                            <tr class="hover:bg-slate-50 transition-all">
                                <td class="px-6 py-4 font-bold text-slate-700"><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td class="px-6 py-4 text-slate-500 text-xs"><?php echo getServiceName($row['service_id']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="bg-blue-50 text-blue-600 px-2 py-1 rounded-md text-[11px] font-bold">
                                        <?php echo htmlspecialchars($row['stylist_nick'] ?? 'ไม่ได้ระบุ'); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-500">
                                    <?php echo date('d/m/Y', strtotime($row['booking_date'])); ?> 
                                    <span class="font-bold text-blue-600"><?php echo substr($row['booking_time'], 0, 5); ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center gap-2">
                                        <a href="admin_dashboard.php?page=dashboard&action=approve&id=<?php echo $row['id']; ?>" class="w-8 h-8 flex items-center justify-center bg-green-100 text-green-600 rounded-lg hover:bg-green-500 hover:text-white transition-all shadow-sm">✓</a>
                                        <a href="admin_dashboard.php?page=dashboard&action=reject&id=<?php echo $row['id']; ?>" onclick="return confirm('ยกเลิกคิวนี้?')" class="w-8 h-8 flex items-center justify-center bg-red-100 text-red-600 rounded-lg hover:bg-red-500 hover:text-white transition-all shadow-sm">✕</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 font-light italic text-sm">ยินดีด้วย! คุณจัดการคิวทั้งหมดเสร็จสิ้นแล้ว</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page == 'bookings'): ?>
            <!-- PAGE: BOOKING LIST (SHOW EVERYTHING) -->
            <header class="mb-8 flex justify-between items-end">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">รายงานการจองคิวทั้งหมด</h1>
                    <p class="text-slate-500 text-sm">ประวัติการจองทุกสถานะในระบบ</p>
                </div>
                <button onclick="window.print()" class="bg-white border px-4 py-2 rounded-xl text-sm hover:bg-slate-50">🖨️ พิมพ์รายงาน</button>
            </header>

            <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-400 text-xs uppercase border-b">
                        <tr>
                            <th class="px-6 py-4 font-semibold">ชื่อลูกค้า</th>
                            <th class="px-6 py-4 font-semibold">ช่างที่เลือก</th>
                            <th class="px-6 py-4 font-semibold">บริการ</th>
                            <th class="px-6 py-4 font-semibold text-center">วัน/เวลาจอง</th>
                            <th class="px-6 py-4 font-semibold text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php 
                        // หน้านี้จะแสดงทั้งหมด (confirmed, cancelled, pending)
                        $sql = "SELECT b.*, s.name as stylist_fullname, s.nickname as stylist_nick 
                                FROM bookings b 
                                LEFT JOIN stylists s ON b.stylist_id = s.id 
                                ORDER BY b.booking_date DESC, b.booking_time DESC";
                        $res = mysqli_query($conn, $sql);
                        if(mysqli_num_rows($res) > 0):
                            while($row = mysqli_fetch_assoc($res)): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-700"><?php echo htmlspecialchars($row['customer_name']); ?></div>
                                    <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($row['customer_phone'] ?? '-'); ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-xs">✂️</div>
                                        <div>
                                            <div class="text-sm font-medium text-slate-700"><?php echo htmlspecialchars($row['stylist_nick'] ?? 'ไม่ได้ระบุ'); ?></div>
                                            <div class="text-[9px] text-slate-400 uppercase">Stylist</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-500 text-sm"><?php echo getServiceName($row['service_id']); ?></td>
                                <td class="px-6 py-4 text-center">
                                    <div class="text-sm font-medium text-slate-600"><?php echo date('d/m/Y', strtotime($row['booking_date'])); ?></div>
                                    <div class="text-blue-500 font-bold text-xs"><?php echo substr($row['booking_time'], 0, 5); ?> น.</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php echo getStatusBadge($row['status']); ?>
                                </td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 font-light italic text-sm">ยังไม่มีรายการจองในระบบ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>
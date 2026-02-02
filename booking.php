<?php
/**
 * Bank Barber - ระบบจองคิวออนไลน์
 * ฉบับสมบูรณ์: เลือกได้หลายบริการ + ตรวจสอบคิวว่างรายช่าง + ปุ่มออกจากระบบ
 */
session_start();
require_once 'config.php';

// 1. ตรวจสอบการ Login ของลูกค้า
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$customer_name = "";
$customer_phone = "";

// 2. ดึงข้อมูลผู้ใช้จากฐานข้อมูลมาแสดงในฟอร์ม (ReadOnly)
$user_sql = "SELECT fullname, phone FROM users WHERE id = '$user_id' LIMIT 1";
$user_result = mysqli_query($conn, $user_sql);
if ($user_data = mysqli_fetch_assoc($user_result)) {
    $customer_name = $user_data['fullname'];
    $customer_phone = $user_data['phone'];
}

// 3. รายการบริการ (Master Data)
$services_list = [
    1 => ['name' => 'ตัดผมเด็ก', 'price' => 80],
    2 => ['name' => 'ตัดผมเด็กโต', 'price' => 100],
    3 => ['name' => 'ตัดผมผู้ใหญ่', 'price' => 120],
    4 => ['name' => 'สระไดร์', 'price' => 150],
    5 => ['name' => 'โกนหนวด', 'price' => 90],
];

// 4. รายการช่าง (Master Data)
$stylists_list = [
    1 => ['name' => 'ช่างโจ'],
    2 => ['name' => 'ช่างแบงค์'],
];

// 5. ช่วงเวลาที่เปิดให้บริการ
$time_slots = ["09:00", "10:00", "11:00", "12:00", "13:00", "14:00", "15:00", "16:00", "17:00", "18:00", "19:00"];

$booking_details = null; 
$error_message = "";

// 6. การประมวลผลเมื่อมีการส่งฟอร์ม (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $c_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $c_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
    $selected_service_ids = isset($_POST['service_ids']) ? $_POST['service_ids'] : [];
    $stylist_id = (int)$_POST['stylist_id'];
    $booking_date = mysqli_real_escape_string($conn, $_POST['booking_date']);
    $booking_time = mysqli_real_escape_string($conn, $_POST['booking_time']);

    if (empty($selected_service_ids)) {
        $error_message = "กรุณาเลือกอย่างน้อย 1 บริการ";
    } else {
        // คำนวณราคารวมและรวมชื่อบริการ
        $total_price = 0;
        $service_names = [];
        foreach ($selected_service_ids as $s_id) {
            if (isset($services_list[$s_id])) {
                $total_price += $services_list[$s_id]['price'];
                $service_names[] = $services_list[$s_id]['name'];
            }
        }
        $all_services_text = implode(", ", $service_names);

        // ตรวจสอบคิวซ้ำ (เฉพาะช่างคนเดิม ในวันและเวลาเดิม)
        $check_sql = "SELECT id FROM bookings WHERE stylist_id = '$stylist_id' AND booking_date = '$booking_date' AND booking_time = '$booking_time' AND status != 'cancelled' LIMIT 1";
        $check_res = mysqli_query($conn, $check_sql);

        if (mysqli_num_rows($check_res) > 0) {
            $error_message = "ขออภัย ช่างท่านนี้มีคิวในช่วงเวลานี้แล้ว กรุณาเลือกช่างท่านอื่นหรือเวลาใหม่";
        } else {
            // บันทึกลงฐานข้อมูล (เก็บ ID บริการตัวแรกเป็นหลัก แต่เก็บข้อความบริการทั้งหมดไว้แสดงผล)
            $primary_id = $selected_service_ids[0];
            $sql = "INSERT INTO bookings (user_id, customer_name, customer_phone, service_id, stylist_id, booking_date, booking_time, status) 
                    VALUES ('$user_id', '$c_name', '$c_phone', '$primary_id', '$stylist_id', '$booking_date', '$booking_time', 'pending')";

            if (mysqli_query($conn, $sql)) {
                $booking_details = [
                    'id' => mysqli_insert_id($conn),
                    'name' => $c_name,
                    'phone' => $c_phone,
                    'service' => $all_services_text,
                    'price' => $total_price,
                    'stylist' => $stylists_list[$stylist_id]['name'],
                    'date' => $booking_date,
                    'time' => $booking_time
                ];
            } else {
                $error_message = "เกิดข้อผิดพลาด: " . mysqli_error($conn);
            }
        }
    }
}

// 7. ดึงข้อมูลคิวที่จองแล้วในวันที่เลือก เพื่อนำไปแสดงสถานะ "เต็ม" (AJAX-like logic)
$booked_data = [];
$date_to_check = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : date('Y-m-d');
$booked_sql = "SELECT stylist_id, booking_time FROM bookings WHERE booking_date = '$date_to_check' AND status != 'cancelled'";
$booked_res = mysqli_query($conn, $booked_sql);
while($row = mysqli_fetch_assoc($booked_res)) {
    $booked_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จองคิวตัดผม - Bank Barber Service</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; }
        
        .receipt-card { background: white; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1); }
        
        .step-title { 
            color: #2563eb; 
            font-weight: 600; 
            border-left: 4px solid #2563eb; 
            padding-left: 0.75rem; 
            margin-bottom: 1.5rem; 
            font-size: 1.125rem;
        }
        
        /* สไตล์เลือกบริการแบบ Checkbox */
        .service-checkbox { display: none; }
        .service-box {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 1.5rem; background: white; border: 2px solid #e2e8f0; border-radius: 1rem;
            cursor: pointer; transition: all 0.2s; position: relative;
        }
        .service-checkbox:checked + .service-box {
            border-color: #2563eb; background-color: #eff6ff;
        }
        .service-checkbox:checked + .service-box::after {
            content: "✓"; position: absolute; top: 10px; right: 10px;
            background: #2563eb; color: white; width: 22px; height: 22px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;
        }

        /* สไตล์ปุ่มเวลาและช่าง */
        .time-label {
            display: block; padding: 0.75rem; background: white; border: 2px solid #e2e8f0;
            border-radius: 0.75rem; text-align: center; cursor: pointer; transition: all 0.2s;
        }
        input[type="radio"]:checked + .time-label {
            border-color: #2563eb; background-color: #eff6ff; color: #1e40af; font-weight: 600;
        }
        .time-booked {
            background-color: #fee2e2 !important; border-color: #fecaca !important;
            color: #ef4444 !important; opacity: 0.6; cursor: not-allowed;
        }

        /* ตกแต่งปุ่มกด */
        .btn-primary {
            background: #2563eb; color: white; transition: all 0.3s;
        }
        .btn-primary:hover {
            background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        @media print {
            .no-print { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body class="bg-slate-50 pb-20">

    <?php if ($booking_details): ?>
        <!-- ========================================== -->
        <!-- ส่วนที่ 1: แสดงใบเสร็จเมื่อจองสำเร็จ -->
        <!-- ========================================== -->
        <div class="max-w-md mx-auto px-4 pt-10">
            <div class="receipt-card p-8">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">✓</div>
                    <h2 class="text-2xl font-bold">จองคิวสำเร็จ!</h2>
                    <p class="text-slate-400 text-sm">เลขที่การจอง: #<?php echo str_pad($booking_details['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
                
                <div class="space-y-4 border-t border-b border-dashed py-6 my-6 text-sm">
                    <div class="flex justify-between items-start">
                        <span class="text-slate-400">บริการ:</span>
                        <span class="font-medium text-right max-w-[200px] text-slate-800"><?php echo $booking_details['service']; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">ช่าง:</span>
                        <span class="font-medium text-slate-800"><?php echo $booking_details['stylist']; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">วันที่:</span>
                        <span class="font-medium text-slate-800"><?php echo date('d/m/Y', strtotime($booking_details['date'])); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">เวลา:</span>
                        <span class="text-blue-600 font-bold"><?php echo $booking_details['time']; ?> น.</span>
                    </div>
                </div>

                <div class="flex justify-between items-center mb-4">
                    <span class="text-slate-600">ชื่อลูกค้า:</span>
                    <span class="font-bold text-lg text-slate-800"><?php echo $booking_details['name']; ?></span>
                </div>

                <div class="flex justify-between items-center mb-8 bg-blue-50 p-4 rounded-xl border border-blue-100">
                    <span class="text-blue-600 font-medium">ราคาประมาณ:</span>
                    <span class="text-2xl font-bold text-blue-700"><?php echo number_format($booking_details['price']); ?> ฿</span>
                </div>

                <div class="flex flex-col gap-3 no-print">
                    <button onclick="window.print()" class="w-full bg-slate-800 text-white py-3 rounded-xl flex items-center justify-center gap-2 font-medium">
                        📷 แคปหน้าจอ / พิมพ์ใบเสร็จ
                    </button>
                    <a href="index.php" class="w-full bg-blue-50 text-blue-600 py-3 rounded-xl text-center font-medium hover:bg-blue-100 transition-colors border border-blue-100">
                        กลับสู่หน้าหลัก
                    </a>
                    <!-- ปุ่มออกจากระบบ (เพิ่มใหม่) -->
                    <a href="logout_user.php" class="w-full bg-red-50 text-red-600 py-3 rounded-xl text-center font-medium hover:bg-red-100 transition-colors border border-red-100">
                        ออกจากระบบ
                    </a>
                </div>
                
                <p class="text-center text-xs text-slate-400 mt-6 no-print">กรุณามาถึงร้านก่อนเวลา 10 นาที ขอบคุณค่ะ</p>
            </div>
        </div>

    <?php else: ?>
        <!-- ========================================== -->
        <!-- ส่วนที่ 2: หน้าฟอร์มการจอง -->
        <!-- ========================================== -->
        <header class="bg-white border-b py-6 mb-8 text-center shadow-sm relative sticky top-0 z-10">
            <h1 class="text-2xl font-bold text-slate-800">จองคิวตัดผม</h1>
            <p class="text-sm text-slate-500">Bank Barber Service</p>
            <!-- ปุ่ม Logout เล็กๆ ที่มุมหัวกระดาษ -->
            <a href="logout_user.php" class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-bold text-red-500 bg-red-50 px-4 py-2 rounded-full border border-red-100 hover:bg-red-100 transition-all">
                ออกจากระบบ
            </a>
        </header>

        <div class="max-w-xl mx-auto px-4 pb-20">
            <?php if ($error_message): ?>
                <div class="bg-red-100 border border-red-200 text-red-600 p-4 rounded-xl mb-6 flex items-center gap-2 animate-pulse">
                    <span>⚠️</span> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form action="booking.php" method="POST" class="space-y-10">
                
                <!-- 1. เลือกบริการ (Multiple) -->
                <section>
                    <h3 class="step-title">1. เลือกบริการ (เลือกได้หลายอย่าง)</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <?php foreach($services_list as $id => $service): ?>
                        <label class="block">
                            <input type="checkbox" name="service_ids[]" value="<?php echo $id; ?>" class="service-checkbox">
                            <div class="service-box">
                                <span class="font-bold text-slate-700"><?php echo $service['name']; ?></span>
                                <span class="text-blue-600 font-bold mt-1"><?php echo $service['price']; ?> ฿</span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- 2. เลือกช่าง -->
                <section>
                    <h3 class="step-title">2. เลือกช่างที่ต้องการ</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <?php foreach($stylists_list as $id => $stylist): ?>
                        <div class="relative">
                            <input type="radio" name="stylist_id" id="stylist_<?php echo $id; ?>" value="<?php echo $id; ?>" class="hidden peer stylist-radio" required>
                            <label for="stylist_<?php echo $id; ?>" class="time-label peer-checked:border-blue-500 peer-checked:bg-blue-50">
                                <span class="block text-lg font-medium"><?php echo $stylist['name']; ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- 3. เลือกวันและเวลา -->
                <section>
                    <h3 class="step-title">3. เลือกวันและเวลา</h3>
                    
                    <!-- ส่วนเลือกวันที่ -->
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 mb-6 shadow-sm">
                        <label class="block text-sm text-slate-400 mb-2 ml-1">เลือกวันที่เข้ารับบริการ</label>
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">📅</span>
                            <input type="date" name="booking_date" id="booking_date" required 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   value="<?php echo $date_to_check; ?>"
                                   class="w-full text-xl font-semibold focus:outline-none text-slate-800 cursor-pointer">
                        </div>
                    </div>

                    <!-- ส่วนตารางเวลา -->
                    <div class="grid grid-cols-3 gap-3" id="time-grid">
                        <?php foreach($time_slots as $time): ?>
                        <div class="time-slot-item" data-time="<?php echo $time; ?>">
                            <input type="radio" name="booking_time" id="t_<?php echo $time; ?>" value="<?php echo $time; ?>" class="hidden peer" required>
                            <label for="t_<?php echo $time; ?>" class="time-label shadow-sm">
                                <?php echo $time; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- ส่วนข้อมูลลูกค้า (ดึงอัตโนมัติ) -->
                <div class="bg-slate-100 p-6 rounded-3xl space-y-3 border border-slate-200">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 text-sm">ผู้จอง:</span>
                        <input type="text" name="customer_name" value="<?php echo htmlspecialchars($customer_name); ?>" readonly class="bg-transparent border-none text-right font-bold text-slate-800 focus:outline-none">
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 text-sm">เบอร์โทรศัพท์:</span>
                        <input type="text" name="customer_phone" value="<?php echo htmlspecialchars($customer_phone); ?>" readonly class="bg-transparent border-none text-right font-bold text-slate-800 focus:outline-none">
                    </div>
                </div>

                <!-- ปุ่มยืนยัน -->
                <button type="submit" class="w-full btn-primary py-5 rounded-2xl font-bold text-xl shadow-lg">
                    ยืนยันการจองคิว
                </button>

                <p class="text-center text-slate-400 text-sm italic">
                    * เมื่อจองแล้วสามารถยกเลิกได้ก่อนล่วงหน้า 1 ชั่วโมง
                </p>

            </form>
        </div>

        <!-- ระบบ Logic ตรวจสอบคิวว่างรายช่าง -->
        <script>
            // ข้อมูลการจองที่ถูกจองไปแล้วในวันที่เลือก (จาก PHP)
            const bookedData = <?php echo json_encode($booked_data); ?>;

            /**
             * ฟังก์ชันอัปเดตสถานะของปุ่มเวลา
             */
            function updateAvailableTimes() {
                const selectedStylist = document.querySelector('.stylist-radio:checked')?.value;
                
                // วนลูปเช็คเวลาแต่ละช่อง
                document.querySelectorAll('.time-slot-item').forEach(slot => {
                    const time = slot.getAttribute('data-time');
                    const radio = slot.querySelector('input');
                    const label = slot.querySelector('label');
                    
                    // หากยังไม่ได้เลือกช่าง ให้ปิดการเลือกเวลาไว้ก่อน (ป้องกันความสับสน)
                    if (!selectedStylist) {
                        radio.disabled = true;
                        label.style.opacity = "0.5";
                        label.style.cursor = "not-allowed";
                        return;
                    }

                    // ตรวจสอบว่าในข้อมูลจอง มีช่างคนนี้+เวลานี้ หรือยัง
                    const isBooked = bookedData.some(b => 
                        b.stylist_id == selectedStylist && 
                        b.booking_time.substring(0, 5) == time
                    );
                    
                    if (isBooked) {
                        radio.disabled = true;
                        label.classList.add('time-booked');
                        label.innerText = time + ' (เต็ม)';
                    } else {
                        radio.disabled = false;
                        label.classList.remove('time-booked');
                        label.innerText = time;
                        label.style.opacity = "1";
                        label.style.cursor = "pointer";
                    }
                });
            }

            // เมื่อมีการเปลี่ยนวันที่ -> โหลดหน้าใหม่พร้อมวันที่เลือก
            document.getElementById('booking_date').addEventListener('change', function() {
                window.location.href = `booking.php?date=${this.value}`;
            });

            // เมื่อมีการเปลี่ยนช่าง -> อัปเดตสถานะเวลาว่าง
            document.querySelectorAll('.stylist-radio').forEach(radio => {
                radio.addEventListener('change', updateAvailableTimes);
            });

            // เรียกทำงานครั้งแรก
            updateAvailableTimes();
        </script>
    <?php endif; ?>

</body>
</html>
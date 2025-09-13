<?php
// ตั้งค่าการเชื่อมต่อ
$servername = "localhost";
$username = "startupd_rarage_paint";
$password = "Likit123456";
$dbname = "startupd_rarage_paint";

// รับค่าจากฟอร์มแบบปลอดภัย
function clean($value) {
  return htmlspecialchars(trim($value));
}

$staff               = clean($_POST['staff']);
$sequence            = (int)$_POST['sequence'];
$date                = $_POST['date'];
$license_plate       = clean($_POST['license_plate']);
$wip_no              = clean($_POST['wip_no']);
$insurance           = clean($_POST['insurance']);
$policy_expiry_date  = $_POST['policy_expiry_date'] ?: NULL;
$status              = clean($_POST['status']);
$appointment_date    = $_POST['appointment_date'] ?: NULL;
$amount              = $_POST['amount'] ?: 0.00;

// เชื่อมต่อฐานข้อมูล
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// เตรียม SQL
$stmt = $conn->prepare("INSERT INTO repair_requests
  (staff, sequence, date, license_plate, wip_no, insurance, policy_expiry_date, status, appointment_date, amount)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sisssssssd", 
  $staff, $sequence, $date, $license_plate, $wip_no, $insurance,
  $policy_expiry_date, $status, $appointment_date, $amount
);

if ($stmt->execute()) {
  header("Location: result.php"); // ✅ ไปหน้าผลลัพธ์หลังบันทึกเสร็จ
  exit();
} else {
  echo "เกิดข้อผิดพลาด: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>

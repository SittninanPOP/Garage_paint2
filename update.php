<?php
$conn = new mysqli("localhost", "startupd_rarage_paint", "Likit123456", "startupd_rarage_paint");
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// รับค่าจาก POST
$id = $_POST['id'];
$staff = $_POST['staff'];
$sequence = $_POST['sequence'];
$date = $_POST['date'];
$license_plate = $_POST['license_plate'];
$wip_no = $_POST['wip_no'];
$insurance = $_POST['insurance'];
$policy_expiry_date = $_POST['policy_expiry_date'] ?: null;
$status = $_POST['status'];
$appointment_date = $_POST['appointment_date'] ?: null;
$amount = $_POST['amount'] ?: 0.00;

// อัปเดตข้อมูล
$sql = "UPDATE repair_requests 
        SET staff=?, sequence=?, date=?, license_plate=?, wip_no=?, insurance=?, 
            policy_expiry_date=?, status=?, appointment_date=?, amount=? 
        WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sissssssddi", $staff, $sequence, $date, $license_plate, $wip_no, $insurance, $policy_expiry_date, $status, $appointment_date, $amount, $id);

if ($stmt->execute()) {
  header("Location: result.php");
  exit();
} else {
  echo "เกิดข้อผิดพลาด: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>

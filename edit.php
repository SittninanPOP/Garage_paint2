<?php
// เชื่อมต่อฐานข้อมูล
$conn = new mysqli("localhost", "startupd_rarage_paint", "Likit123456", "startupd_rarage_paint");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$id = $_GET['id'];
$sql = "SELECT * FROM repair_requests WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>แก้ไขข้อมูลเข้าซ่อม</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Noto Sans Thai', sans-serif;
      background: #f2f2f2;
      padding: 30px;
    }
    form {
      max-width: 800px;
      margin: auto;
      background: white;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    .form-group {
      margin-bottom: 15px;
    }
    label {
      font-weight: 600;
      display: block;
      margin-bottom: 5px;
    }
    input, select {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }
    button {
      padding: 12px 24px;
      font-size: 16px;
      background-color: #28a745;
      border: none;
      color: white;
      border-radius: 8px;
      cursor: pointer;
    }
    button:hover {
      background-color: #218838;
    }
  </style>
</head>
<body>
<!-- ✅ LOGO -->
  <div style="text-align: center; margin-bottom: 20px;">
  <img src="images/logo.png" alt="Company Logo" style="max-height: 100px; width: auto;">
</div>
  <h2 style="text-align:center;">แก้ไขข้อมูลเข้าซ่อม</h2>

  <form method="post" action="update.php">
    <input type="hidden" name="id" value="<?= $data['id'] ?>">

    <div class="form-group">
      <label>พนักงาน:</label>
      <select name="staff" required>
        <?php
          $staffs = ['ปฐม ญาณเกิดดีจุลี', 'อาทิตย์ มานะกิจ', 'กิตติคุณ พูนชัย'];
          foreach ($staffs as $s) {
            $selected = ($data['staff'] == $s) ? 'selected' : '';
            echo "<option value='$s' $selected>$s</option>";
          }
        ?>
      </select>
    </div>

    <div class="form-group">
      <label>ลำดับ:</label>
      <input type="number" name="sequence" value="<?= $data['sequence'] ?>" required>
    </div>

    <div class="form-group">
      <label>วันที่:</label>
      <input type="date" name="date" value="<?= $data['date'] ?>" required>
    </div>

    <div class="form-group">
      <label>ทะเบียน:</label>
      <input type="text" name="license_plate" value="<?= htmlspecialchars($data['license_plate']) ?>" required>
    </div>

    <div class="form-group">
      <label>WIP No.:</label>
      <input type="text" name="wip_no" value="<?= htmlspecialchars($data['wip_no']) ?>">
    </div>

    <!--<div class="form-group">
      <label>บริษัทประกัน:</label>
      <input type="text" name="insurance" value="<?= htmlspecialchars($data['insurance']) ?>">
    </div>-->

    <div class="form-group">
  <label>บริษัทประกัน:</label>
  <select name="insurance">
    <?php
      $insuranceList = [
        "บริษัท นิวแฮมพ์เชอร์ อินชัวรันส์ สาขาประเทศไทย จำกัด",
        "บริษัท แอกซ่าประกันภัย จำกัด (มหาชน)",
        "บมจ. เคเอสเค ประกันภัย (ประเทศไทย)",
        "บริษัท แอลเอ็มจี ประกันภัย จำกัด (มหาชน)",
        "เอ็ม เอส ไอ จี ประกันภัย (ประเทศไทย)",
        "บริษัท ทิพยประกันภัย จำกัด (มหาชน)",
        "บริษัท วิริยะประกันภัย จำกัด (มหาชน)",
        "บริษัท กรุงเทพประกันภัย จำกัด (มหาชน)",
        "บริษัท เทเวศประกันภัย จำกัด (มหาชน)",
        "บริษัท สินมั่นคงประกันภัย จำกัด (มหาชน)",
        "บริษัท ไทยศรีประกันภัย จำกัด (มหาชน)",
        "บริษัท ประกันภัยไทยวิวัฒน์ จำกัด (มหาชน)",
        "บริษัท ชับบ์สามัคคีประกันภัย จำกัด (มหาชน)",
        "บริษัท เมืองไทยประกันภัย จำกัด (มหาชน)",
        "บริษัท ธนชาตประกันภัย จำกัด (มหาชน)",
        "บริษัท อาคเนย์ประกันภัย จำกัด (มหาชน)",
        "บริษัท ฟอลคอนประกันภัย จำกัด (มหาชน)",
        "บริษัท แปซิฟิค ครอส ประกันสุขภาพ จำกัด (มหาชน)",
        "บริษัท เจนเนอราลี่ประกันภัย (ไทยแลนด์) จำกัด (มหาชน)",
        "บริษัท เอไอจี ประกันภัย (ประเทศไทย) จำกัด",
        "บริษัท ไทยเศรษฐกิจประกันภัย จำกัด (มหาชน)",
        "บริษัท เอ็ม เอส ไอ จี อินชัวรันซ์ (ประเทศไทย) จำกัด (มหาชน)",
        "บริษัท สหมงคลประกันภัย จำกัด (มหาชน)",
        "บริษัท อินทรประกันภัย จำกัด (มหาชน)",
        "บริษัท แกรนด์แอสชัวรันส์ จำกัด",
        "บริษัท พรูเด็นเชียล ประกันชีวิต (ประเทศไทย) จำกัด (มหาชน)",
        "ซ่อมด้วยเงินสด"
      ];

      foreach ($insuranceList as $item) {
        $selected = ($data['insurance'] == $item) ? 'selected' : '';
        echo "<option value=\"$item\" $selected>$item</option>";
      }
    ?>
  </select>
</div>


    <div class="form-group">
      <label>วันที่กรมธรรม์หมดอายุ:</label>
      <input type="date" name="policy_expiry_date" value="<?= $data['policy_expiry_date'] ?>">
    </div>

    <div class="form-group">
      <label>สถานะ:</label>
      <select name="status" required>
    <option value="">-- เลือกสถานะ --</option>
    <option value="รออะไหล่ AF" <?= $data['status'] == "รออะไหล่ AF" ? 'selected' : '' ?>>รออะไหล่ AF</option>
    <option value="รอลูกค้าเข้าซ่อม" <?= $data['status'] == "รอลูกค้าเข้าซ่อม" ? 'selected' : '' ?>>รอลูกค้าเข้าซ่อม</option>
    <option value="ติดต่อไม่ได้" <?= $data['status'] == "ติดต่อไม่ได้" ? 'selected' : '' ?>>ติดต่อไม่ได้</option>
    <option value="รถเข้าซ่อมแล้ว" <?= $data['status'] == "รถเข้าซ่อมแล้ว" ? 'selected' : '' ?>>รถเข้าซ่อมแล้ว</option>
  </select>
    </div>

    <div class="form-group">
      <label>วันที่นัดเข้าซ่อม:</label>
      <input type="date" name="appointment_date" value="<?= $data['appointment_date'] ?>">
    </div>

    <div class="form-group">
      <label>ยอดเงิน:</label>
      <input type="number" name="amount" step="0.01" value="<?= $data['amount'] ?>">
    </div>

    <button type="submit">บันทึกการแก้ไข</button>
  </form>

</body>
</html>
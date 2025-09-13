<?php
$conn = new mysqli("localhost", "startupd_rarage_paint", "Likit123456", "startupd_rarage_paint");
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

function formatDate($date) {
  return $date ? date("d/m/Y", strtotime($date)) : "-";
}

$sql = "SELECT * FROM repair_requests WHERE status = 'รถเข้าซ่อมแล้ว' ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>รถที่เข้าซ่อมแล้ว</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Fonts + DataTables CSS -->
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

  <style>
    body {
      font-family: 'Noto Sans Thai', sans-serif;
      padding: 20px;
      background-color: #fefefe;
    }

    h2 {
      text-align: center;
      margin-bottom: 20px;
    }

    .dt-buttons {
      margin-bottom: 10px;
    }

    table {
      width: 100%;
      font-size: 14px;
      border-collapse: collapse;
    }

    th, td {
      border: 1px solid #ddd;
      padding: 8px;
    }

    th {
      background-color: #000000;
      color: #fff;
    }

    tr:nth-child(even) {
      background-color: #f9f9f9;
    }

    table.dataTable thead input {
      width: 100%;
      font-size: 13px;
      box-sizing: border-box;
    }

    @media screen and (max-width: 768px) {
      table {
        font-size: 12px;
      }
    }
  </style>
</head>
<body>
<!-- ✅ LOGO -->
  <div style="text-align: center; margin-bottom: 20px;">
  <img src="images/logo.png" alt="Company Logo" style="max-height: 100px; width: auto;">
</div>
<nav class="main-menu">
  <a href="form.html" class="<?= basename($_SERVER['PHP_SELF']) == 'form.html' ? 'active' : '' ?>">📥 เพิ่มข้อมูล</a>
  <a href="result.php" class="<?= basename($_SERVER['PHP_SELF']) == 'result.php' ? 'active' : '' ?>">📊 ผลลัพธ์</a>
  <a href="in_service.php" class="<?= basename($_SERVER['PHP_SELF']) == 'in_service.php' ? 'active' : '' ?>">🚗 รถเข้าซ่อมแล้ว</a>
</nav>

<style>
  .main-menu {
    background-color: #000000;
    padding: 15px 0;
    text-align: center;
  }

  .main-menu a {
    display: inline-block;
    color: white;
    text-decoration: none;
    font-size: 16px;
    margin: 0 20px;
    padding-bottom: 4px;
    border-bottom: 3px solid transparent;
    transition: all 0.2s ease-in-out;
  }

  .main-menu a:hover {
    border-bottom: 3px solid #fff;
  }

  .main-menu a.active {
    border-bottom: 3px solid yellow;
    font-weight: bold;
  }

  @media screen and (max-width: 600px) {
    .main-menu a {
      display: block;
      margin: 10px 0;
    }
  }
</style>
<h2>🚗 รายการรถที่เข้าซ่อมแล้ว</h2>

<table id="inServiceTable" class="display nowrap" cellspacing="0">
  <thead>
    <tr>
      <th>#</th>
      <th>พนักงาน</th>
      <th>ทะเบียน</th>
      <th>WIP No.</th>
      <th>วันที่</th>
      <th>บริษัทประกัน</th>
      <th>วันหมดอายุ</th>
      <th>สถานะ</th>
      <th>วันนัด</th>
      <th>ยอดเงิน</th>
      <th>บันทึกเมื่อ</th>
    </tr>
    <tr>
      <?php for ($i = 0; $i < 11; $i++): ?>
        <th><input type="text" placeholder="ค้นหา..." /></th>
      <?php endfor; ?>
    </tr>
  </thead>
  <tbody>
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['staff']) ?></td>
          <td><?= htmlspecialchars($row['license_plate']) ?></td>
          <td><?= htmlspecialchars($row['wip_no']) ?></td>
          <td><?= formatDate($row['date']) ?></td>
          <td><?= htmlspecialchars($row['insurance']) ?></td>
          <td><?= formatDate($row['policy_expiry_date']) ?></td>
          <td><?= htmlspecialchars($row['status']) ?></td>
          <td><?= formatDate($row['appointment_date']) ?></td>
          <td><?= number_format($row['amount'], 2) ?></td>
          <td><?= formatDate($row['created_at']) ?></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="11" style="text-align:center;">ไม่มีข้อมูล</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<!-- DataTables JS -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script>
  $(document).ready(function () {
    const table = $('#inServiceTable').DataTable({
      dom: 'Bfrtip',
      buttons: ['excelHtml5'],
      pageLength: 25,
      orderCellsTop: true,
      fixedHeader: true,
      language: {
        search: "ค้นหา:",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "ไม่มีข้อมูล",
        zeroRecords: "ไม่พบข้อมูล",
        paginate: {
          first: "หน้าแรก",
          last: "หน้าสุดท้าย",
          next: "ถัดไป",
          previous: "ก่อนหน้า"
        }
      }
    });

    // Filter per column
    $('#inServiceTable thead tr:eq(1) th').each(function (i) {
      $('input', this).on('keyup change', function () {
        if (table.column(i).search() !== this.value) {
          table.column(i).search(this.value).draw();
        }
      });
    });
  });
</script>

</body>
</html>

<?php $conn->close(); ?>

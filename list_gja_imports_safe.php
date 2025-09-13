<?php
// list_gja_imports_safe.php — เวอร์ชันดีบั๊ก กัน 500 และแสดงรายละเอียด
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

// พยายาม include db.php
$root = __DIR__;
$dbFile = $root . '/db.php';
if (!file_exists($dbFile)) {
  die('ไม่พบไฟล์ db.php ที่ ' . htmlspecialchars($dbFile));
}
require_once $dbFile;

// รองรับกรณีใน db.php ใช้ตัวแปรชื่ออื่น
if (!isset($pdo) && isset($conn)) { $pdo = $conn; }
if (!isset($pdo)) {
  die('ไม่พบตัวแปร $pdo (PDO) หลัง include db.php — โปรดตรวจ db.php');
}

// ทดสอบเชื่อมต่อ
try {
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->query('SELECT 1')->fetch();
} catch (Throwable $e) {
  die('เชื่อมต่อ DB ไม่สำเร็จ: ' . htmlspecialchars($e->getMessage()));
}

// ตรวจว่าตารางมีจริง
try {
  $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array('gja_imports', $tables)) {
    die('ไม่พบตาราง gja_imports ในฐานข้อมูลนี้');
  }
} catch (Throwable $e) {
  die('ตรวจตารางล้มเหลว: ' . htmlspecialchars($e->getMessage()));
}

// ดึงข้อมูล
try {
  $batch = isset($_GET['batch']) ? (int)$_GET['batch'] : 0;
  if ($batch > 0) {
    $stmt = $pdo->prepare("SELECT * FROM gja_imports WHERE batch_id = ? ORDER BY id DESC");
    $stmt->execute([$batch]);
  } else {
    $stmt = $pdo->query("SELECT * FROM gja_imports ORDER BY id DESC");
  }
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  die('คิวรีข้อมูลล้มเหลว: ' . htmlspecialchars($e->getMessage()));
}

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="th">
<meta charset="utf-8">
<title>GJA Imports (safe)</title>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.dataTables.min.css">
<div style="max-width:1280px;margin:auto;padding:16px">
  <h2>ข้อมูลนำเข้า <?= $batch>0 ? '(Batch #'.(int)$batch.')' : '' ?> — SAFE</h2>
  <p>จำนวนแถว: <?= count($rows) ?></p>
  <div style="overflow-x:auto">
    <table id="t" class="display" style="width:100%">
      <thead>
        <tr>
          <th>ID</th><th>Batch</th><th>WIP</th><th>Job number</th><th>CreateDate</th><th>DateDueIn</th>
          <th>Salutation</th><th>Reg no</th><th>Operator</th><th>Stat</th><th>Model</th><th>Chassis number</th>
          <th>GateNo</th><th>Service code</th><th>Labour Amount</th><th>Part Amount</th><th>Total Amount</th>
          <th>Cust Contact</th><th>Imported At</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= h($r['batch_id']) ?></td>
            <td><?= h($r['wip']) ?></td>
            <td><?= h($r['job_number']) ?></td>
            <td><?= h($r['create_date']) ?></td>
            <td><?= h($r['date_due_in']) ?></td>
            <td><?= h($r['salutation']) ?></td>
            <td><?= h($r['reg_no']) ?></td>
            <td><?= h($r['operator_name']) ?></td>
            <td><?= h($r['stat']) ?></td>
            <td><?= h($r['model']) ?></td>
            <td><?= h($r['chassis_number']) ?></td>
            <td><?= h($r['gate_no']) ?></td>
            <td><?= h($r['service_code']) ?></td>
            <td style="text-align:right"><?= number_format((float)$r['labour_amount'],2) ?></td>
            <td style="text-align:right"><?= number_format((float)$r['part_amount'],2) ?></td>
            <td style="text-align:right"><?= number_format((float)$r['total_amount'],2) ?></td>
            <td><?= h($r['cust_contact']) ?></td>
            <td><?= h($r['imported_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="16" style="text-align:right">รวมหน้านี้ / รวมทั้งหมด (Total Amount):</th>
          <th style="text-align:right"></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>
  <p><a href="upload_gja.html">⬅️ อัปโหลดไฟล์ใหม่</a></p>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.html5.min.js"></script>
<script>
const TOTAL_COL = 16;
function toNumber(v){ if(typeof v==='number')return v; if(typeof v==='string'){var n=parseFloat(v.replace(/[^0-9.-]/g,'')); return isNaN(n)?0:n;} return 0; }
$(function(){
  var table = new DataTable('#t', {
    order: [[0,'desc']],
    pageLength: 25,
    pagingType: 'numbers',
    dom: 'Bfrtip',
    buttons: [{extend:'excelHtml5', title:'GJA_imports_'+new Date().toISOString().slice(0,10)}],
    footerCallback: function (row, data, start, end, display) {
      var api = this.api();
      var total = api.column(TOTAL_COL,{search:'applied'}).data().reduce((a,v)=>a+toNumber(v),0);
      var page  = api.column(TOTAL_COL,{page:'current'}).data().reduce((a,v)=>a+toNumber(v),0);
      $(api.column(TOTAL_COL).footer()).html(
        page.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})
        + ' / ' +
        total.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})
      );
    }
  });
});
</script>

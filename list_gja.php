<?php
// list_gja.php — หน้าแสดงผลข้อมูลที่นำเข้าจาก GJA_Master.xlsx
require_once __DIR__ . '/db.php';
header('Content-Type: text/html; charset=utf-8');

$stmt = $pdo->query("SELECT sequence, wip, job_number, create_date, date_due_in, salutation, reg_no, operator_name, stat, model, chassis_number, gate_no, service_code, labour_amount, part_amount, total_amount, cust_contact, created_at FROM repair_requests ORDER BY sequence DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>รายการข้อมูลนำเข้า</title>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.dataTables.min.css">
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;line-height:1.6;background:#f8fafc;margin:0;padding:16px}
    .wrap{max-width:1280px;margin:auto}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 8px 20px rgba(0,0,0,.05);padding:16px}
    .table-wrap{overflow-x:auto}
    table.dataTable{width:100%}
    td,th{vertical-align:top;word-break:break-word;white-space:normal}
    th:nth-child(6),td:nth-child(6){max-width:360px}
    th:nth-child(16),td:nth-child(16){text-align:right}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2 style="margin-top:0">ข้อมูลที่นำเข้า</h2>
    <div class="table-wrap">
      <table id="t" class="display">
        <thead>
          <tr>
            <th>Seq</th>
            <th>WIP</th>
            <th>Job number</th>
            <th>CreateDate</th>
            <th>DateDueIn</th>
            <th>Salutation</th>
            <th>Reg no</th>
            <th>Operator</th>
            <th>Stat</th>
            <th>Model</th>
            <th>Chassis number</th>
            <th>GateNo</th>
            <th>Service code</th>
            <th>Labour Amount</th>
            <th>Part Amount</th>
            <th>Total Amount</th>
            <th>Cust Contact</th>
            <th>Created At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($rows as $r): ?>
          <tr>
            <td><?= (int)$r['sequence'] ?></td>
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
            <td><?= h($r['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="15" style="text-align:right">รวมหน้านี้ / รวมทั้งหมด (Total Amount):</th>
            <th style="text-align:right"></th>
            <th colspan="2"></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <p><a href="upload_gja.html">⬅️ อัปโหลดไฟล์ใหม่</a></p>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.html5.min.js"></script>
<script>
const SEQ_COL = 0;
const TOTAL_COL = 15; // index ของ Total Amount (นับจาก 0)

function toNumber(v){ if(typeof v==='number')return v; if(typeof v==='string'){var n=parseFloat(v.replace(/[^0-9.-]/g,'')); return isNaN(n)?0:n;} return 0; }

$(function(){
  var table = new DataTable('#t', {
    order: [[SEQ_COL, 'desc']],
    pageLength: 25,
    pagingType: 'numbers',
    dom: 'Bfrtip',
    buttons: [
      {extend:'excelHtml5', title:'GJA_import_'+new Date().toISOString().slice(0,10)}
    ],
    footerCallback: function (row, data, start, end, display) {
      var api = this.api();
      var total = api.column(TOTAL_COL, {search:'applied'}).data().reduce((a,v)=>a+toNumber(v),0);
      var page  = api.column(TOTAL_COL, {page:'current'}).data().reduce((a,v)=>a+toNumber(v),0);
      $(api.column(TOTAL_COL).footer()).html(
        page.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})
        + ' / ' +
        total.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})
      );
    }
  });
  window.addEventListener('resize', ()=>table.columns.adjust());
});
</script>
</body>
</html>

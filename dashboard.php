<?php
session_start();
// ถ้ายังไม่ได้ login → redirect
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

// ดึง role ของ user ปัจจุบัน
$role = $_SESSION['role'] ?? 'viewer';

// เชื่อม DB
require __DIR__.'/db.php';

// Debug error (ถ้าต้องการเปิดดู error)
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

// Query ข้อมูลสรุป
$total_jobs   = $pdo->query("SELECT COUNT(*) FROM gja_imports")->fetchColumn();
$total_labour = $pdo->query("SELECT SUM(labour_amount) FROM gja_imports")->fetchColumn();
$total_part   = $pdo->query("SELECT SUM(part_amount) FROM gja_imports")->fetchColumn();

// Query มูลค่างานต่อ SA (cust_contact)
$sa_data = $pdo->query("
  SELECT cust_contact AS sa, SUM(labour_amount+part_amount) AS total
  FROM gja_imports
  GROUP BY cust_contact
")->fetchAll();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>Dashboard – Garage Paint</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0b1020;--card:#121a33;--stroke:#233057;--text:#e9eefc;}
body{background:var(--bg);color:var(--text);margin:0;font-family:"Noto Sans Thai",sans-serif}
.wrap{width:95%;margin:16px auto}
.menu{background:var(--card);border:1px solid var(--stroke);border-radius:12px;padding:10px;display:flex;gap:10px;margin-bottom:12px}
.btn{height:38px;padding:0 14px;border-radius:10px;border:1px solid var(--stroke);background:#13224a;color:#dbe6ff;text-decoration:none;display:inline-flex;align-items:center;cursor:pointer}
.btn.primary{background:#2a49a4;border-color:#3456bb;color:#fff}
.btn:hover{filter:brightness(1.1)}
.cards{display:flex;flex-wrap:wrap;gap:16px;margin:16px 0}
.card{flex:1;min-width:220px;background:var(--card);border:1px solid var(--stroke);border-radius:14px;padding:16px}
.card h2{margin:0 0 6px;font-size:14px;color:#aab6de}
.card .val{font-size:22px;font-weight:700;color:#fff}
.chartbox{background:var(--card);border:1px solid var(--stroke);border-radius:14px;padding:16px;margin-top:16px}
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="wrap">

  <!-- Main menu -->
  <nav class="menu">
    <a href="dashboard.php" class="btn primary">📊 Dashboard</a>
    <a href="upload_gja.html" class="btn">📤 อัปโหลดไฟล์</a>
    <a href="list_gja_imports.php" class="btn">📋 รายการงานซ่อม</a>
    <a href="repair_process_overview.php" class="btn">🛠️ สรุปกระบวนการจัดซ่อม</a>
    <?php if ($role === 'admin'): ?>
      <a href="admin_delete_gja_imports.php" class="btn" style="background:#b30021;border-color:#cf2841">⚠️ Admin ลบข้อมูล</a>
      <a href="user_management.php" class="btn">👤 จัดการผู้ใช้</a>
    <?php endif; ?>
  </nav>

  <!-- Summary cards -->
  <div class="cards">
    <div class="card">
      <h2>จำนวนงานทั้งหมด</h2>
      <div class="val"><?=number_format($total_jobs)?></div>
    </div>
    <div class="card">
      <h2>Labour รวม</h2>
      <div class="val"><?=number_format($total_labour,2)?></div>
    </div>
    <div class="card">
      <h2>Part รวม</h2>
      <div class="val"><?=number_format($total_part,2)?></div>
    </div>
  </div>

  <!-- Chart -->
  <div class="chartbox">
    <h2>มูลค่างานแยกตาม SA</h2>
    <canvas id="saChart" height="120"></canvas>
  </div>

</div>

<script>
const ctx=document.getElementById('saChart');
const saLabels = <?= json_encode(array_column($sa_data,'sa'),JSON_UNESCAPED_UNICODE) ?>;
const saTotals = <?= json_encode(array_map('floatval',array_column($sa_data,'total'))) ?>;
new Chart(ctx,{
  type:'bar',
  data:{
    labels:saLabels,
    datasets:[{
      label:'มูลค่างาน (Labour+Part)',
      data:saTotals,
      backgroundColor:'#2a49a4'
    }]
  },
  options:{
    responsive:true,
    scales:{y:{beginAtZero:true}}
  }
});
</script>
</body>
</html>

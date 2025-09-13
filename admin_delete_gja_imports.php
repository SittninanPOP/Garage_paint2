<?php
/* admin_delete_gja_imports.php  —  Admin-only purge tool (with password) */
ini_set('display_errors','1'); error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

/* ---------- CONFIG ---------- */
$ADMIN_PASS = 'Likit123456'; // <<< เปลี่ยนรหัสผ่านด่วน

/* ---------- DB ---------- */
$pdo = null;
if (file_exists(__DIR__.'/db.php')) { require __DIR__.'/db.php'; }
if (!$pdo) {
  $dsn='mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user='YOUR_DB_USER'; $pass='YOUR_DB_PASS';
  $pdo = new PDO($dsn,$user,$pass,[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
  ]);
}

/* ---------- helpers ---------- */
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function tableExists($pdo,$name){
  try{ return (bool)$pdo->query("SHOW TABLES LIKE ".$pdo->quote($name))->fetchColumn(); }
  catch(Throwable $e){ return false; }
}

$hasAlloc = tableExists($pdo,'repair_allocations');
$hasBatchCol = false;
try{ $hasBatchCol = (bool)$pdo->query("SHOW COLUMNS FROM gja_imports LIKE 'batch_id'")->fetch(); }catch(Throwable $e){}

/* ---------- handle POST ---------- */
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $pass = $_POST['pass'] ?? '';
  if ($pass !== $ADMIN_PASS) {
    $msg = '<div style="color:#ff6b6b">รหัสผ่านไม่ถูกต้อง</div>';
  } else {
    $mode  = $_POST['mode'] ?? '';
    try{
      if ($mode==='batch') {
        if (!$hasBatchCol) throw new Exception('ตาราง gja_imports ไม่มีคอลัมน์ batch_id');
        $batch = (int)($_POST['batch'] ?? 0);
        if ($batch<=0) throw new Exception('เลข Batch ไม่ถูกต้อง');

        $pdo->beginTransaction();
        // ดึง id ใน batch
        $ids = [];
        $st = $pdo->prepare("SELECT id FROM gja_imports WHERE batch_id=:b");
        $st->execute([':b'=>$batch]);
        $ids = array_map('intval', array_column($st->fetchAll(),'id'));

        $deleted=0;
        if ($ids){
          if ($hasAlloc){
            $ph = implode(',', array_fill(0,count($ids),'?'));
            $pdo->prepare("DELETE FROM repair_allocations WHERE gja_id IN ($ph)")->execute($ids);
          }
          $ph = implode(',', array_fill(0,count($ids),'?'));
          $s2 = $pdo->prepare("DELETE FROM gja_imports WHERE id IN ($ph)");
          $s2->execute($ids);
          $deleted = $s2->rowCount();
        }
        $pdo->commit();
        $msg = '<div style="color:#4cd137">ลบ Batch '.h($batch).' สำเร็จ: '.h($deleted).' แถว</div>';

      } elseif ($mode==='truncate_all') {

        $pdo->beginTransaction();
        if ($hasAlloc) { $pdo->exec("TRUNCATE TABLE repair_allocations"); }
        $pdo->exec("TRUNCATE TABLE gja_imports");
        $pdo->commit();
        $msg = '<div style="color:#4cd137">ล้างตาราง gja_imports (และ repair_allocations) สำเร็จ</div>';

      } else {
        $msg = '<div style="color:#ff6b6b">โหมดไม่ถูกต้อง</div>';
      }
    } catch(Throwable $e){
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = '<div style="color:#ff6b6b">ล้มเหลว: '.h($e->getMessage()).'</div>';
    }
  }
}
?>
<!doctype html>
<html lang="th">
<head>
  <!-- Main menu -->

<?php include __DIR__.'/menu_top.php'; ?>

<meta charset="utf-8">
<title>Admin: ลบข้อมูล GJA Imports</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0b1020;--card:#121a33;--stroke:#233057;--text:#e9eefc;}
html,body{background:#0b1020;color:var(--text);margin:0;font-family:"Noto Sans Thai",system-ui,Segoe UI,Roboto,sans-serif}
.wrap{width:720px;max-width:95%;margin:28px auto}
.card{background:var(--card);border:1px solid var(--stroke);border-radius:14px;padding:18px}
h1{margin:0 0 12px}
.row{display:flex;gap:10px;align-items:center;margin:6px 0}
.input{height:38px;border:1px solid var(--stroke);border-radius:10px;background:#0b1430;color:#e9eefc;padding:0 10px}
.btn{height:38px;padding:0 14px;border-radius:10px;border:1px solid #3456bb;background:#2a49a4;color:#fff;cursor:pointer}
.btn.danger{background:#b30021;border-color:#cf2841}
.note{color:#aab6de;font-size:13px}
.warn{color:#ffd56b}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>ADMIN: ลบข้อมูล GJA Imports</h1>
    <p class="note">
      * หน้านี้สำหรับผู้ดูแลเท่านั้น — เปลี่ยนค่า <code>$ADMIN_PASS</code> ในไฟล์ให้เป็นรหัสผ่านที่ปลอดภัย และซ่อนลิงก์ไว้
    </p>
    <?= $msg ?>

    <form method="post" onsubmit="return confirm('ยืนยันการทำรายการ?');">
      <div class="row">
        <label style="min-width:110px">รหัสผ่าน</label>
        <input class="input" type="password" name="pass" required>
      </div>

      <hr style="border-color:#233057">

      <h3>ลบทั้ง Batch</h3>
      <div class="row">
        <input class="input" type="number" name="batch" placeholder="เช่น 6" style="width:150px">
        <button class="btn danger" name="mode" value="batch" type="submit">ลบทั้ง Batch</button>
      </div>
      <p class="note">จะลบข้อมูลในตาราง <code>repair_allocations</code> ที่อ้างถึง และลบแถวใน <code>gja_imports</code> ของ Batch นี้</p>

      <hr style="border-color:#233057">

      <h3 class="warn">ล้างทั้งหมด (ทดสอบเท่านั้น)</h3>
      <div class="row">
        <button class="btn danger" name="mode" value="truncate_all" type="submit">ล้าง gja_imports ทั้งหมด</button>
      </div>
      <p class="note">จะ <strong>TRUNCATE</strong> ตาราง <code>gja_imports</code> และ (ถ้ามี) <code>repair_allocations</code></p>
    </form>

    <p class="note" style="margin-top:18px">
      สถานะตาราง: gja_imports = <b>มี</b>, repair_allocations = <b><?= $hasAlloc?'มี':'ไม่มี' ?></b>, batch_id = <b><?= $hasBatchCol?'มี':'ไม่มี' ?></b>
    </p>
  </div>
</div>
</body>
</html>

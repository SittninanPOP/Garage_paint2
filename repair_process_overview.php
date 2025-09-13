<?php
/* ===================== Repair Process Overview (Per Vehicle Rows) ===================== */
/* Debug on (turn off in production) */
ini_set('display_errors','1'); error_reporting(E_ALL);

/* ---------------- DB ---------------- */
$pdo=null;
if(file_exists(__DIR__.'/db.php')) require __DIR__.'/db.php';
if(!$pdo){
  // TODO: change to your real credentials if you don't use db.php
  $dsn='mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user='startupd_body_paint'; $pass='Likit123456';
  $pdo=new PDO($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}

/* ---------------- Helpers ---------------- */
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function pick($row,...$keys){ foreach($keys as $k){ if(array_key_exists($k,$row)&&$row[$k]!==null&&$row[$k]!=='') return $row[$k]; } return null; }
function parseDate(?string $s):?DateTime{
  if(!$s) return null; $s=trim($s);
  foreach(['Y-m-d','Y/m/d','d/m/Y','m/d/Y','Y-m-d H:i:s','Y/m/d H:i:s'] as $fmt){
    $dt=DateTime::createFromFormat($fmt,$s); if($dt&&$dt->format($fmt)===$s) return $dt;
  }
  $ts=strtotime($s); return $ts?(new DateTime('@'.$ts))->setTimezone(new DateTimeZone(date_default_timezone_get())):null;
}

/* ---------------- 12 statuses ---------------- */
$STATUS=[
  1=>'เคาะ L',2=>'เคาะ P',
  3=>'โป๊ว L',4=>'โป๊ว P',
  5=>'พ่นสี L',6=>'พ่นสี P',
  7=>'ขัดสี L',8=>'ขัดสี P',
  9=>'ถอดประกอบ L',10=>'ถอดประกอบ P',
  11=>'ปิด JoB L',12=>'ปิด JoB P',
];

/* ---------------- Filters ---------------- */
$from=$_GET['from']??'';      
$to  =$_GET['to']??'';
$kw  =trim($_GET['q']??'');   
$batch = isset($_GET['batch']) && $_GET['batch']!=='' ? (int)$_GET['batch'] : null;

/* ---------------- Check table ---------------- */
$allocTableExists=false;
try{$allocTableExists=(bool)$pdo->query("SHOW TABLES LIKE 'repair_allocations'")->fetchColumn();}catch(Throwable $e){}

/* ------- Build mechanics map if table exists ------- */
$techMap = [];
try {
  $hasTechTbl = (bool)$pdo->query("SHOW TABLES LIKE 'gja_mechanics'")->fetchColumn();
  if ($hasTechTbl) {
    $rs = $pdo->query("SELECT id, name FROM gja_mechanics");
    foreach ($rs as $row) {
      $techMap[(int)$row['id']] = $row['name'];
    }
  }
} catch (Throwable $e) { /* ignore */ }

/* ---------------- Fetch per vehicle ---------------- */
$items=[];
$grand=array_fill(1,12,0.0); $grandSum=0.0;

if($allocTableExists){
  $sql="SELECT gi.*, ra.status_code, ra.amount
        FROM repair_allocations ra
        JOIN gja_imports gi ON gi.id = ra.gja_id";
  $conds=[]; $params=[];
  if($batch!==null){
    $hasBatch=false; try{$hasBatch=(bool)$pdo->query("SHOW COLUMNS FROM gja_imports LIKE 'batch_id'")->fetch();}catch(Throwable $e){}
    if($hasBatch){ $conds[]="gi.batch_id=:b"; $params[':b']=$batch; }
  }
  if($conds) $sql.=" WHERE ".implode(" AND ",$conds);
  $stmt=$pdo->prepare($sql); $stmt->execute($params);
  $rows=$stmt->fetchAll();

  foreach($rows as $r){
    $dateStr=pick($r,'created_at','imported_at','createdate','CreateDate','create_date','dateduein','DateDueIn');
    $dt=parseDate($dateStr);

    if($from){ $df=parseDate($from); if($df && $dt && $dt<$df) continue; }
    if($to){ $dt2=parseDate($to.' 23:59:59'); if($dt2 && $dt && $dt>$dt2) continue; }

    $gja_id=(int)pick($r,'id','ID');
    $plate = (string)pick($r,'reg_no','Reg no','reg','license_plate','plate');
    $job   = (string)pick($r,'job_number','Job number','job_no','job','Job');
    $wip   = (string)pick($r,'wip','WIP');
    $model = (string)pick($r,'model','Model');
    $create= (string)pick($r,'created_at','CreateDate','createdate','create_date');
    $due   = (string)pick($r,'dateduein','DateDueIn','due_date');

    // SA = ค่าจาก Cust Contact ของ GJA imports
$sa = (string)pick(
  $r,
  'cust_contact',            // ชื่อคอลัมน์ปกติ
  'Cust Contact',            // เผื่อคอลัมน์มีช่องว่างในชื่อ
  'Cust Contact (SA)',       // เผื่อบางสคีม่าใช้ชื่อนี้
  'cust_contact_sa',         // fallback ที่เคยใช้
  'sa_display', 'sa', 'sa_name'
);

    $remark= (string)pick($r,'remark','Remark','notes','note');
    $techId= (int)pick($r,'technician_id','tech_id','mechanic_id','gja_mechanic_id');
    $tech  = $techMap[$techId] ?? (string)pick($r,'technician_name','tech_name','mechanic_name','ช่าง');

    if($kw!==''){
      $hay=$plate.' '.$job.' '.$model.' '.$wip.' '.$sa.' '.$tech.' '.$remark;
      if(mb_stripos($hay,$kw)===false) continue;
    }

    if(!isset($items[$gja_id])){
      $items[$gja_id]=array_fill(1,12,0.0);
      $items[$gja_id]['sum']=0.0;
      $items[$gja_id]['plate']=$plate;
      $items[$gja_id]['job']=$job;
      $items[$gja_id]['wip']=$wip;
      $items[$gja_id]['model']=$model;
      $items[$gja_id]['create']=$create;
      $items[$gja_id]['due']=$due;
      $items[$gja_id]['sa']=$sa;
      $items[$gja_id]['tech']=$tech;
      $items[$gja_id]['remark']=$remark;
    }

    $code=(int)$r['status_code']; $amt=(float)$r['amount'];
    if(isset($items[$gja_id][$code])) $items[$gja_id][$code]+=$amt;
    $items[$gja_id]['sum'] += $amt;

    if(isset($grand[$code])) $grand[$code]+=$amt;
    $grandSum += $amt;
  }
}

uksort($items, function($a,$b) use ($items){
  $da = strtotime($items[$a]['create'] ?: '1970-01-01');
  $db = strtotime($items[$b]['create'] ?: '1970-01-01');
  if($da === $db) return $a <=> $b;
  return $da < $db ? -1 : 1;
});
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>สรุปกระบวนการจัดซ่อม (แยกคันรถ)</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0b1020;--card:#121a33;--stroke:#233057;--text:#e9eefc;--soft:#a9b6de;}
html,body{background:var(--bg);color:var(--text);margin:0;font-family:"Noto Sans Thai",system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.wrap{width:95%;margin:16px auto}
.menu{background:var(--card);border:1px solid var(--stroke);border-radius:12px;padding:10px;display:flex;gap:10px;margin-bottom:12px}
.btn{height:38px;padding:0 14px;border-radius:10px;border:1px solid var(--stroke);background:#13224a;color:#dbe6ff;text-decoration:none;display:inline-flex;align-items:center;cursor:pointer}
.btn.primary{background:#2a49a4;border-color:#3456bb;color:#fff}
.btn:hover{filter:brightness(1.1)}
.card{background:var(--card);border:1px solid var(--stroke);border-radius:14px;padding:14px}
.title{font-weight:700;font-size:20px;margin:0 0 8px}
.toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:8px 0 10px}
.input,select{height:38px;border:1px solid var(--stroke);border-radius:10px;background:#0b1430;color:#e9eefc;padding:0 10px}
.tablewrap{overflow:auto;border-radius:12px;border:1px solid var(--stroke)}
table{width:100%;border-collapse:collapse}
thead th{position:sticky;top:0;z-index:1;background:linear-gradient(180deg,#1b274d 0%,#101833 100%);color:#f0f6ff;font-weight:600;font-size:14px;text-align:center;padding:10px 8px;border-bottom:2px solid #2d3f70;white-space:nowrap}
tbody td,tfoot td,tfoot th{border:1px solid #2a3d6e;padding:8px 10px;white-space:nowrap;text-align:right}
tbody td:first-child,
tbody td:nth-child(2),
tbody td:nth-child(3),
tbody td:nth-child(4),
tbody td:nth-child(5),
tbody td:nth-child(6),
tbody td:nth-child(7),
tbody td:nth-child(8),
tbody td:nth-child(9),
tfoot th:first-child { text-align:left }
tfoot th{background:#0c142b;color:#cfe0ff;font-weight:700}
.sum{font-weight:700;color:#a7c4ff}
.banner{margin:12px 0;padding:10px 12px;border:1px solid #ffe08a;background:#fff5d1;color:#5f3e00;border-radius:10px}
</style>
</head>
<body>
<div class="wrap">

  <!-- Main menu -->
<?php include __DIR__.'/menu_top.php'; ?>


  <div class="card">
    <div class="title">สรุปกระบวนการจัดซ่อม (แยกแถวละคันรถ)</div>

    <?php if(!$allocTableExists): ?>
      <div class="banner">
        ⚠ ไม่พบตาราง <code>repair_allocations</code> — โปรดสร้างตารางก่อนใช้งาน
      </div>
    <?php endif; ?>

    <!-- Toolbar -->
    <form class="toolbar" method="get" action="">
      <label>จากวันที่ <input class="input" type="date" name="from" value="<?=h($from)?>"></label>
      <label>ถึงวันที่ <input class="input" type="date" name="to" value="<?=h($to)?>"></label>
      <label>Batch <input class="input" type="number" name="batch" value="<?=h($batch??'')?>" placeholder="เว้นว่าง = ทุก Batch"></label>
      <label>ค้นหา <input class="input" type="search" name="q" value="<?=h($kw)?>" placeholder="ทะเบียน/Job/รุ่น/SA/ช่าง/หมายเหตุ"></label>
      <button class="btn primary" type="submit">แสดงผล</button>
      <button class="btn" type="button" id="btnExport">Export Excel</button>
    </form>

    <!-- Table -->
    <div class="tablewrap">
      <table id="reportTable">
        <thead>
          <tr>
            <th>ทะเบียน</th>
            <th>Job</th>
            <th>WIP</th>
            <th>รุ่นรถ</th>
            <th>Create</th>
            <th>Due</th>
            <th>SA</th>
            <th>ช่าง</th>
            <th>Remark</th>
            <?php foreach($STATUS as $name): ?><th><?=h($name)?></th><?php endforeach; ?>
            <th>รวม</th>
          </tr>
        </thead>
        <tbody>
          <?php if(!$items): ?>
            <tr><td colspan="21" style="text-align:center;color:#a9b6de;padding:20px">ไม่พบข้อมูลในเงื่อนไข</td></tr>
          <?php else: ?>
            <?php foreach($items as $gja_id=>$g): ?>
              <tr>
                <td>
                  <a href="repair_process.php?id=<?= (int)$gja_id ?>" style="color:#a7c4ff;text-decoration:none;">
                    <?=h($g['plate'])?>
                  </a>
                </td>
                <td><?=h($g['job'])?></td>
                <td><?=h($g['wip'])?></td>
                <td><?=h($g['model'])?></td>
                <td><?=h($g['create'])?></td>
                <td><?=h($g['due'])?></td>
                <td><?=h($g['sa'] ?? '')?></td>
                <td><?=h($g['tech'] ?? '')?></td>
                <td><?=h($g['remark'] ?? '')?></td>
                <?php foreach($STATUS as $code=>$name): ?>
                  <td><?=number_format($g[$code]??0,2)?></td>
                <?php endforeach; ?>
                <td class="sum"><?=number_format($g['sum']??0,2)?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="9">รวมทั้งหมด</th>
            <?php foreach($STATUS as $code=>$name): ?>
              <td><?=number_format($grand[$code]??0,2)?></td>
            <?php endforeach; ?>
            <td class="sum"><?=number_format($grandSum,2)?></td>
          </tr>
        </tfoot>
      </table>
    </div>

  </div>
</div>

<script>
// Export Excel (.xls, Thai-support)
document.getElementById('btnExport').addEventListener('click', function(){
  const table=document.getElementById('reportTable');
  const html=`<!DOCTYPE html><meta charset="UTF-8">
  <style>
    table{border-collapse:collapse}
    th,td{border:1px solid #999;padding:4px 6px;white-space:nowrap;text-align:right}
    th{text-align:center;background:#e6eefc}
    td:first-child,td:nth-child(2),td:nth-child(3),td:nth-child(4),td:nth-child(5),td:nth-child(6),td:nth-child(7),td:nth-child(8),td:nth-child(9),th:first-child{text-align:left}
  </style>` + table.outerHTML;

  const blob=new Blob(["\uFEFF",html],{type:"application/vnd.ms-excel;charset=utf-8;"});
  const url=URL.createObjectURL(blob);
  const a=document.createElement('a');
  const dt=new Date().toISOString().slice(0,19).replace(/[:T]/g,'-');
  a.href=url; a.download=`Repair-PerVehicle-${dt}.xls`;
  document.body.appendChild(a); a.click();
  setTimeout(()=>{URL.revokeObjectURL(url); a.remove();},0);
});
</script>
</body>
</html>

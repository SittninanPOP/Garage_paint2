<?php
// import_gja.php — Import GJA Excel/CSV -> gja_imports (แยกจากงานลูกค้า)
// - ข้ามแถวที่ WIP ไม่เป็นตัวเลข (เช่น "Department: W")
// - รองรับ CSV delimiter อัตโนมัติ: , ; หรือ TAB
// - รองรับหัวคอลัมน์ที่มีช่องว่างนำหน้า เช่น " WIP", " GateNo", "  Total Amount"

//////////////////////// BOOTSTRAP DB ////////////////////////
$candidates = [
  __DIR__ . '/db.php',
  __DIR__ . '/api/db.php',
  __DIR__ . '/../db.php',
];
$found = null;
foreach ($candidates as $p) if (file_exists($p)) { $found = $p; break; }
if (!$found) die('ไม่พบไฟล์ db.php ใน: '.implode(' , ', $candidates));
require_once $found;
if (!isset($pdo) && isset($conn)) $pdo = $conn;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

//////////////////////// HELPERS ////////////////////////
function is_csv($n){ return preg_match('/\.csv$/i',$n); }
function is_xlsx($n){ return preg_match('/\.xlsx$/i',$n); }
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function normalize($s){
  $s = (string)$s;
  // แทน NBSP และ whitespace พิเศษเป็นช่องว่างปกติ
  $s = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xE2\x80\x8C", "\xE2\x80\x8D"], ' ', $s); // NBSP + zero-width
  // รวมช่องว่างซ้ำและ trim
  $s = preg_replace('/\s+/u', ' ', $s);
  return trim($s);
}


$mode = $_POST['mode'] ?? 'preview';
$hasHeader = isset($_POST['has_header']);

if (!isset($_FILES['data_file']) || $_FILES['data_file']['error'] !== UPLOAD_ERR_OK) {
  http_response_code(400); exit('ไม่พบไฟล์หรืออัปโหลดผิดพลาด');
}
$name = $_FILES['data_file']['name'];
$tmp  = $_FILES['data_file']['tmp_name'];
$size = (int)$_FILES['data_file']['size'];
if ($size <= 0 || $size > 50*1024*1024) { http_response_code(400); exit('ขนาดไฟล์ไม่ถูกต้อง (<= 50MB)'); }
if (!is_csv($name) && !is_xlsx($name)) { http_response_code(400); exit('รองรับเฉพาะ .xlsx หรือ .csv'); }

//////////////////////// EXPECTED HEADERS ////////////////////////
$EXPECTED = [
  'WIP'            => ['WIP',' WIP'],
  'Job number'     => ['Job number'],
  'CreateDate'     => ['CreateDate'],
  'DateDueIn'      => ['DateDueIn'],
  'Salutation'     => ['Salutation'],
  'Reg no'         => ['Reg no'],
  'Operator'       => ['Operator'],
  'Stat'           => ['Stat'],
  'Model'          => ['Model'],
  'Chassis number' => ['Chassis number'],
  'GateNo'         => ['GateNo',' GateNo'],
  'Service code'   => ['Service code'],
  'Labour Amount'  => ['Labour Amount',' Labour Amount'],
  'Part Amount'    => ['Part Amount','   Part Amount'],
  'Total Amount'   => ['Total Amount','  Total Amount'],
  'Cust Contact'   => ['Cust Contact'],
];

//////////////////////// READ FILE ////////////////////////
$headers = []; $rows = [];
try{
  if (is_csv($name)) {
    // CSV: ตรวจจับ delimiter อัตโนมัติ , ; หรือ TAB
    $fh = fopen($tmp, 'r');
    if (!$fh) { throw new RuntimeException('เปิดไฟล์ CSV ไม่ได้'); }
    $first = fgets($fh); if ($first === false) { $first = ''; }
    rewind($fh);
    $delims = [",", ";", "\t"];
    $best = ","; $maxParts = -1;
    foreach ($delims as $d) {
      $parts = substr_count($first, $d);
      if ($parts > $maxParts) { $maxParts = $parts; $best = $d; }
    }
    if ($hasHeader) { $headers = fgetcsv($fh, 0, $best); }
    while(($data = fgetcsv($fh, 0, $best)) !== false){ $rows[] = $data; }
    fclose($fh);
  } else {
    // XLSX: ต้องมี PhpSpreadsheet
    if (!file_exists(__DIR__.'/vendor/autoload.php')) {
      http_response_code(500);
      exit('ยังไม่ได้ติดตั้ง PhpSpreadsheet (composer require phpoffice/phpspreadsheet) หรือบันทึกเป็น CSV แล้วอัปโหลดแทน');
    }
    require_once __DIR__ . '/vendor/autoload.php';
    $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    $sheet = $reader->load($tmp)->getSheet(0);
    $arr = array_map(fn($r)=>array_values($r), $sheet->toArray(null,true,true,true));
    if ($hasHeader) { $headers = array_shift($arr); }
    $rows = $arr;
  }
} catch(Throwable $e){
  http_response_code(500);
  exit('อ่านไฟล์ไม่สำเร็จ: '.$e->getMessage());
}

//////////////////////// MAP HEADERS ////////////////////////
$headerIndex = [];
if ($hasHeader) {
  foreach ($EXPECTED as $dbKey=>$aliases) {
    foreach ($headers as $i=>$h) {
      $nh = normalize($h);
      foreach ($aliases as $al){
        if (normalize($al) === $nh) { $headerIndex[$dbKey] = $i; break 2; }
      }
    }
  }
} else {
  $i = 0; foreach (array_keys($EXPECTED) as $dbKey) { $headerIndex[$dbKey] = $i++; }
}

function pick($r, $idx){ return isset($r[$idx]) ? trim((string)$r[$idx]) : null; }
function toDbRow($r, $headerIndex){
  $map = [
    'WIP'=>'wip','Job number'=>'job_number','CreateDate'=>'create_date','DateDueIn'=>'date_due_in',
    'Salutation'=>'salutation','Reg no'=>'reg_no','Operator'=>'operator_name','Stat'=>'stat','Model'=>'model',
    'Chassis number'=>'chassis_number','GateNo'=>'gate_no','Service code'=>'service_code',
    'Labour Amount'=>'labour_amount','Part Amount'=>'part_amount','Total Amount'=>'total_amount',
    'Cust Contact'=>'cust_contact',
  ];
  $out = [];
  foreach ($headerIndex as $key=>$idx){ $out[$map[$key]] = pick($r, $idx); }
  foreach (['labour_amount','part_amount','total_amount'] as $k){
    if (isset($out[$k])) { $out[$k] = (float)str_replace([',',' '], ['',''], (string)$out[$k]); }
  }
  foreach (['create_date','date_due_in'] as $k){
    if (!empty($out[$k])) { $ts = strtotime($out[$k]); if ($ts) $out[$k] = date('Y-m-d', $ts); }
  }
  return $out;
}
// ---- Fallback: ถ้ายังจับคู่ header ไม่ครบ ให้แมปตามตำแหน่ง 16 คอลัมน์มาตรฐาน ----
$expectedOrder = array_keys($EXPECTED); // 16 หัวคอลัมน์ตามที่กำหนดไว้
if (count($headerIndex) < count($EXPECTED)) {
  // ลองเดาตามชื่อแบบ contains (กันเคส WIP สะกดแปลก)
  if (!isset($headerIndex['WIP']) && isset($headers)) {
    foreach ($headers as $i => $hRaw) {
      $hn = mb_strtolower(normalize($hRaw), 'UTF-8');
      if (strpos($hn, 'wip') !== false) { $headerIndex['WIP'] = $i; break; }
    }
  }
  // ถ้ายังไม่ครบจริง ๆ ให้ใช้ตำแหน่งเป็นตัวตัดสิน
  if (count($headerIndex) < count($EXPECTED) && isset($headers) && count($headers) >= 16) {
    foreach ($expectedOrder as $pos => $name) {
      if (!isset($headerIndex[$name])) {
        $headerIndex[$name] = $pos; // คอลัมน์ที่ 0..15 ตรงตามลำดับมาตรฐาน
      }
    }
  }
}

//////////////////////// PREVIEW ////////////////////////
if ($mode === 'preview') {
  $limit = min(100, count($rows));
  echo '<!doctype html><meta charset="utf-8"><title>Preview</title>';
  echo '<h2>Preview (' . $limit . ' / ' . count($rows) . ' แถวแรก)</h2>';
  echo '<p>หัวคอลัมน์ที่จับคู่ได้:</p><pre>'.h(print_r($headerIndex, true)).'</pre>';
  echo '<table border="1" cellpadding="6" cellspacing="0"><tr>';
  foreach(array_keys($headerIndex) as $k){ echo '<th>'.h($k).'</th>'; }
  echo '</tr>';
  for($i=0; $i<$limit; $i++){
    $d = toDbRow($rows[$i], $headerIndex);
    echo '<tr>'; foreach($d as $v){ echo '<td>'.h($v).'</td>'; } echo '</tr>';
  }
  echo '</table><p><a href="upload_gja.html">ย้อนกลับ</a></p>'; exit;
}

//////////////////////// IMPORT ////////////////////////
if ($mode === 'import') {
  // บันทึก batch
  $stmtB = $pdo->prepare("INSERT INTO gja_batches (file_name,total_rows) VALUES (?,?)");
  $stmtB->execute([$name, count($rows)]);
  $batchId = (int)$pdo->lastInsertId();

  $sql="INSERT INTO gja_imports
        (batch_id, wip, job_number, create_date, date_due_in, salutation, reg_no, operator_name, stat, model, chassis_number, gate_no, service_code, labour_amount, part_amount, total_amount, cust_contact)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
  $stmt=$pdo->prepare($sql);

  $ins=0; $skip=0; $errs=[];
  foreach($rows as $i=>$raw){
    $d = toDbRow($raw, $headerIndex);

// ► ข้ามเฉพาะแถว header/metadata จริง ๆ (WIP ไม่เป็นตัวเลข และไม่มี Reg no/Job number)
$wipOk = isset($d['wip']) && preg_match('/^\s*\d+\s*$/', (string)$d['wip']);
if (!$wipOk && empty($d['reg_no']) && empty($d['job_number'])) {
  $skip++; $errs[] = ['row'=>$i+1, 'error'=>'แถว header/metadata (ไม่มี WIP/Reg/Job)']; continue;
}



    // อย่างน้อยต้องมี WIP หรือ Reg no อย่างใดอย่างหนึ่ง
    if (empty($d['wip']) && empty($d['reg_no'])) {
      $skip++; $errs[] = ['row'=>$i+1,'error'=>'ไม่มี WIP/Reg no']; continue;
    }

    try{
      $stmt->execute([
        $batchId,
        $d['wip'] ?? null,
        $d['job_number'] ?? null,
        $d['create_date'] ?? null,
        $d['date_due_in'] ?? null,
        $d['salutation'] ?? null,
        $d['reg_no'] ?? null,
        $d['operator_name'] ?? null,
        $d['stat'] ?? null,
        $d['model'] ?? null,
        $d['chassis_number'] ?? null,
        $d['gate_no'] ?? null,
        $d['service_code'] ?? null,
        $d['labour_amount'] ?? 0,
        $d['part_amount'] ?? 0,
        $d['total_amount'] ?? 0,
        $d['cust_contact'] ?? null,
      ]);
      $ins++;
    }catch(PDOException $ex){
      $skip++; $errs[]=['row'=>$i+1,'error'=>$ex->getMessage()];
    }
  }
  // สรุป batch
  $pdo->prepare("UPDATE gja_batches SET imported_rows=?, skipped_rows=? WHERE id=?")->execute([$ins,$skip,$batchId]);

  echo '<!doctype html><meta charset="utf-8"><title>ผลการนำเข้า</title>';
  echo '<h2>ผลการนำเข้า</h2>';
  echo '<p>Batch #: '.(int)$batchId.' | เพิ่มสำเร็จ: '.(int)$ins.' แถว, ข้าม: '.(int)$skip.' แถว</p>';
  if ($errs){ echo '<details><summary>รายละเอียดแถวที่ข้าม</summary><pre>'.h(print_r($errs,true)).'</pre></details>'; }
  echo '<p><a href="list_gja_imports.php">ดูข้อมูลที่นำเข้า</a> | <a href="upload_gja.html">อัปโหลดไฟล์ใหม่</a></p>'; exit;
}

http_response_code(400); echo 'โหมดไม่ถูกต้อง';

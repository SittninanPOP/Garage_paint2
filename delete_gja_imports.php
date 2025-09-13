<?php
// delete_gja_imports.php
header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors','1');
error_reporting(E_ALL);

// ---- DB ----
$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
  require __DIR__ . '/db.php'; // คาดหวังว่า $pdo ถูกสร้างในนี้
}
if (!$pdo) {
  // แก้ DSN/user/pass ให้ตรงเครื่อง
  $dsn='mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user='YOUR_DB_USER'; $pass='YOUR_DB_PASS';
  $pdo=new PDO($dsn,$user,$pass,[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
  ]);
}

$in = json_decode(file_get_contents('php://input'), true);
$action = $in['action'] ?? '';
$deleted = 0;

try{
  if ($action === 'delete_selected') {
    $ids = $in['ids'] ?? [];
    if (!is_array($ids) || !count($ids)) throw new Exception('no ids');
    // สะอาดรายการ
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!count($ids)) throw new Exception('bad ids');

    $pdo->beginTransaction();

    // ถ้ามีตาราง repair_allocations และ FK ไม่ได้ตั้ง ON DELETE CASCADE ให้ลบก่อน
    try {
      $hasAlloc = (bool)$pdo->query("SHOW TABLES LIKE 'repair_allocations'")->fetchColumn();
    } catch(Throwable $e){ $hasAlloc=false; }

    if ($hasAlloc){
      $ph = implode(',', array_fill(0,count($ids),'?'));
      $stmt = $pdo->prepare("DELETE FROM repair_allocations WHERE gja_id IN ($ph)");
      $stmt->execute($ids);
    }

    // ลบ gja_imports
    $ph = implode(',', array_fill(0,count($ids),'?'));
    $stmt = $pdo->prepare("DELETE FROM gja_imports WHERE id IN ($ph)");
    $stmt->execute($ids);
    $deleted = $stmt->rowCount();

    $pdo->commit();
    echo json_encode(['ok'=>true,'deleted'=>$deleted], JSON_UNESCAPED_UNICODE);
    exit;
  }

  if ($action === 'delete_batch') {
    $batch = isset($in['batch']) ? (int)$in['batch'] : 0;
    if ($batch <= 0) throw new Exception('bad batch');

    $pdo->beginTransaction();

    // หา id ทั้งหมดใน batch นี้
    $ids = [];
    try {
      $hasBatch = (bool)$pdo->query("SHOW COLUMNS FROM gja_imports LIKE 'batch_id'")->fetch();
    } catch(Throwable $e){ $hasBatch=false; }
    if (!$hasBatch) throw new Exception('ตาราง gja_imports ไม่มีคอลัมน์ batch_id');

    $stmt = $pdo->prepare("SELECT id FROM gja_imports WHERE batch_id = :b");
    $stmt->execute([':b'=>$batch]);
    $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));

    if ($ids){
      // ลบ allocations ก่อน ถ้าจำเป็น
      try {
        $hasAlloc = (bool)$pdo->query("SHOW TABLES LIKE 'repair_allocations'")->fetchColumn();
      } catch(Throwable $e){ $hasAlloc=false; }

      if ($hasAlloc){
        $ph = implode(',', array_fill(0,count($ids),'?'));
        $stmt = $pdo->prepare("DELETE FROM repair_allocations WHERE gja_id IN ($ph)");
        $stmt->execute($ids);
      }

      // ลบ imports
      $ph = implode(',', array_fill(0,count($ids),'?'));
      $stmt = $pdo->prepare("DELETE FROM gja_imports WHERE id IN ($ph)");
      $stmt->execute($ids);
      $deleted = $stmt->rowCount();
    }

    $pdo->commit();
    echo json_encode(['ok'=>true,'deleted'=>$deleted], JSON_UNESCAPED_UNICODE);
    exit;
  }

  throw new Exception('unknown action');

}catch(Throwable $e){
  if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}

<?php
// repair_alloc_save.php
header('Content-Type: application/json; charset=utf-8');

$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
  require_once __DIR__ . '/db.php';
}
if (!$pdo) {
  $dsn  = 'mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user = 'startupd_rarage_paint';
  $pass = 'Likit123456';
  $pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
}

$input = json_decode(file_get_contents('php://input'), true);
$gja_id = (int)($input['gja_id'] ?? 0);
$alloc  = $input['alloc'] ?? [];
$must   = !empty($input['must_equal']);

if ($gja_id <= 0 || !is_array($alloc)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'bad request']); exit;
}

try{
  // อ่าน labour จริง
  $stmt = $pdo->prepare("SELECT labour_amount FROM gja_imports WHERE id=:id");
  $stmt->execute([':id'=>$gja_id]);
  $row = $stmt->fetch();
  if (!$row) { throw new Exception('GJA not found'); }
  $labour = (float)$row['labour_amount'];

  // รวมยอดที่จะบันทึก
  $sum = 0;
  $clean = [];
  foreach ($alloc as $a) {
    $status = (int)($a['status'] ?? 0);
    $amount = (float)($a['amount'] ?? 0);
    $note   = trim((string)($a['note'] ?? ''));
    if ($status < 1 || $status > 12 || $amount < 0) continue;
    $sum += $amount;
    $clean[] = [$status, $amount, $note];
  }

  if ($must && abs($labour - $sum) > 0.009) {
    throw new Exception('ยอดรวมต้องเท่ากับ Labour Amount');
  }

  $pdo->beginTransaction();

  // upsert ทีละช่อง + เขียน log เฉพาะที่เปลี่ยน
  $sel = $pdo->prepare("SELECT amount FROM repair_allocations WHERE gja_id=:g AND status_code=:s FOR UPDATE");
  $ins = $pdo->prepare("INSERT INTO repair_allocations (gja_id,status_code,amount,note,updated_by) 
                        VALUES (:g,:s,:a,:n,:u)
                        ON DUPLICATE KEY UPDATE amount=VALUES(amount), note=VALUES(note), updated_by=VALUES(updated_by), updated_at=CURRENT_TIMESTAMP");
  $log = $pdo->prepare("INSERT INTO repair_alloc_logs (gja_id,status_code,amount_before,amount_after,changed_by) 
                        VALUES (:g,:s,:b,:a,:u)");

  $user = ''; // TODO: ดึงจาก session ถ้ามี

  foreach ($clean as [$status,$amount,$note]) {
    $before = 0.0;
    $sel->execute([':g'=>$gja_id, ':s'=>$status]);
    if ($r = $sel->fetch()) $before = (float)$r['amount'];

    $ins->execute([':g'=>$gja_id, ':s'=>$status, ':a'=>$amount, ':n'=>$note, ':u'=>$user]);

    if (abs($before - $amount) > 0.009) {
      $log->execute([':g'=>$gja_id, ':s'=>$status, ':b'=>$before, ':a'=>$amount, ':u'=>$user]);
    }
  }

  $pdo->commit();

  echo json_encode(['ok'=>true, 'sum'=>$sum, 'labour'=>$labour, 'remaining'=>$labour-$sum], JSON_UNESCAPED_UNICODE);
}catch(Exception $e){
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}

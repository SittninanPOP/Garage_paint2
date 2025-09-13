<?php
// update_gja_import.php — Update mechanic_id / due_date / remark อย่างปลอดภัย (PDO/mysqli), มี fields_changed + optimistic lock
header('Content-Type: application/json; charset=utf-8');

// ถ้าต้องการ debug ชั่วคราว ให้ uncomment 2 บรรทัดนี้
// ini_set('display_errors', '1');
// error_reporting(E_ALL);

// ---------- โหลด db.php ----------
$candidates = [__DIR__.'/db.php', __DIR__.'/api/db.php', __DIR__.'/../db.php'];
$found = null; foreach ($candidates as $p) if (file_exists($p)) { $found = $p; break; }
if (!$found) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'db.php not found']); exit; }
require_once $found;

// ตรวจชนิดการเชื่อมต่อ
$isPDO = (isset($pdo) && $pdo instanceof PDO);
$isMy  = (isset($conn) && $conn instanceof mysqli);

// ---------- Helpers ----------
function respond($code, $payload){
  http_response_code($code);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}

function read_payload(){
  // รองรับทั้ง JSON และ form POST
  $raw = file_get_contents('php://input');
  if ($raw) {
    $j = json_decode($raw, true);
    if (is_array($j)) return $j;
  }
  return $_POST ?? [];
}

function norm_int_or_null($v){
  if ($v === '' || $v === null) return null;
  if (is_numeric($v)) return (int)$v;
  return null; // บังคับ null ถ้าไม่ใช่ตัวเลข
}

function norm_date_or_null($v){
  if ($v === '' || $v === null) return null;
  $s = (string)$v;
  // รับเฉพาะ YYYY-MM-DD เท่านั้น
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return $s;
  return false; // invalid
}

function norm_text_or_null($v, $max=1000){
  if ($v === '' || $v === null) return null;
  $s = trim((string)$v);
  if (mb_strlen($s, 'UTF-8') > $max) $s = mb_substr($s, 0, $max, 'UTF-8');
  return $s;
}

// ---------- รับค่า ----------
$data = read_payload();
$id = isset($data['id']) ? (int)$data['id'] : 0;
if ($id <= 0) respond(400, ['ok'=>false, 'error'=>'missing id']);

$expected_updated_at = isset($data['expected_updated_at']) ? (string)$data['expected_updated_at'] : null;

// Whitelist คอลัมน์ที่อนุญาต
$updates = [];
if (array_key_exists('mechanic_id', $data)) {
  $mi = norm_int_or_null($data['mechanic_id']);
  // null = เคลียร์ค่าได้, หรือเป็น int
  if ($mi !== null && !is_int($mi)) respond(400, ['ok'=>false,'error'=>'invalid mechanic_id']);
  $updates['mechanic_id'] = $mi;
}
if (array_key_exists('due_date', $data)) {
  $dd = norm_date_or_null($data['due_date']);
  if ($dd === false) respond(400, ['ok'=>false,'error'=>'invalid due_date (YYYY-MM-DD)']);
  $updates['due_date'] = $dd; // อาจเป็น null หรือ YYYY-MM-DD
}
if (array_key_exists('remark', $data)) {
  $rm = norm_text_or_null($data['remark'], 1000);
  $updates['remark'] = $rm; // อาจเป็น null
}

// ไม่ได้ขออัปเดตอะไรเลย
if (!$updates) respond(200, ['ok'=>true, 'fields_changed'=>[], 'updated_at'=>null]);

// ---------- ฟังก์ชันอ่าน row ปัจจุบัน ----------
function fetch_current($id){
  global $isPDO, $isMy, $pdo, $conn;
  if ($isPDO) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4");
    $st = $pdo->prepare("SELECT id, mechanic_id, due_date, remark, updated_at FROM gja_imports WHERE id = ?");
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
  } elseif ($isMy) {
    $conn->set_charset('utf8mb4');
    $st = $conn->prepare("SELECT id, mechanic_id, due_date, remark, updated_at FROM gja_imports WHERE id = ?");
    $st->bind_param('i', $id);
    $st->execute();
    $res = $st->get_result();
    $row = $res->fetch_assoc();
    $st->close();
    return $row ?: null;
  }
  return null;
}

// ---------- ฟังก์ชันดึงชื่อช่าง ----------
function mechanic_name($id){
  global $isPDO, $isMy, $pdo, $conn;
  if ($id === null || $id === '') return '-';
  if ($isPDO) {
    $st = $pdo->prepare("SELECT name FROM gja_mechanics WHERE id = ?");
    $st->execute([(int)$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ? (string)$r['name'] : (string)$id;
  } elseif ($isMy) {
    $st = $conn->prepare("SELECT name FROM gja_mechanics WHERE id = ?");
    $iid = (int)$id;
    $st->bind_param('i', $iid);
    $st->execute();
    $res = $st->get_result();
    $r = $res->fetch_assoc();
    $st->close();
    return $r ? (string)$r['name'] : (string)$id;
  }
  return (string)$id;
}

// ---------- อ่านค่าปัจจุบัน ----------
try {
  $current = fetch_current($id);
} catch (Throwable $e) {
  respond(500, ['ok'=>false, 'error'=>$e->getMessage()]);
}
if (!$current) respond(404, ['ok'=>false, 'error'=>'not found']);

// กำหนดเฉพาะฟิลด์ที่ "เปลี่ยนจริง" เท่านั้น
$toSet = [];
foreach ($updates as $k=>$v) {
  $old = array_key_exists($k, $current) ? $current[$k] : null;
  // normalise old for compare
  if ($old === null || $old === '') {
    $oldNorm = null;
  } else {
    if ($k === 'mechanic_id') $oldNorm = (int)$old;
    else $oldNorm = (string)$old;
  }
  $newNorm = $v;
  if ($k === 'mechanic_id' && $newNorm !== null) $newNorm = (int)$newNorm;

  if ($oldNorm !== $newNorm) {
    $toSet[$k] = $v;
  }
}

// ไม่มีอะไรเปลี่ยนจริง
if (!$toSet) {
  respond(200, ['ok'=>true, 'fields_changed'=>[], 'updated_at'=>$current['updated_at'] ?? null]);
}

// ---------- เริ่มอัปเดตภายใต้ทรานแซกชัน ----------
try {
  if ($isPDO) {
    $pdo->beginTransaction();

    // สร้าง UPDATE ไดนามิก
    $sets = [];
    $params = [];
    foreach ($toSet as $c=>$v) {
      $sets[] = "`$c` = :$c";
      $params[":$c"] = $v;
    }
    $sets[] = "updated_at = NOW()";
    $sql = "UPDATE gja_imports SET ".implode(', ', $sets)." WHERE id = :id";
    $params[':id'] = $id;

    // optimistic lock (ถ้าส่ง expected_updated_at มา)
    if ($expected_updated_at !== null && $expected_updated_at !== '') {
      $sql .= " AND updated_at = :exp_uat";
      $params[':exp_uat'] = $expected_updated_at;
    }

    $st = $pdo->prepare($sql);
    // bind param type
    foreach ($params as $k=>$v) {
      if ($v === null) $st->bindValue($k, null, PDO::PARAM_NULL);
      elseif (is_int($v)) $st->bindValue($k, $v, PDO::PARAM_INT);
      else $st->bindValue($k, $v, PDO::PARAM_STR);
    }
    $st->execute();

    // ตรวจผล optimistic lock
    if ($st->rowCount() === 0 && $expected_updated_at !== null && $expected_updated_at !== '') {
      $pdo->rollBack();
      respond(409, ['ok'=>false, 'error'=>'record has been changed by another update (conflict)']);
    }

    // อ่าน updated_at ใหม่
    $st2 = $pdo->prepare("SELECT updated_at, mechanic_id, due_date, remark FROM gja_imports WHERE id = ?");
    $st2->execute([$id]);
    $after = $st2->fetch(PDO::FETCH_ASSOC);

    $pdo->commit();

  } elseif ($isMy) {
    $conn->begin_transaction();

    // สร้าง UPDATE ไดนามิก
    $cols = array_keys($toSet);
    $sql = "UPDATE gja_imports SET ";
    $bindTypes = "";
    $bindVals  = [];
    foreach ($cols as $idx=>$c) {
      $sql .= "`$c` = ?, ";
      $v = $toSet[$c];
      if ($v === null) { $bindTypes .= "s"; $bindVals[] = null; } // ใช้ 's' สำหรับ NULL
      elseif (is_int($v)) { $bindTypes .= "i"; $bindVals[] = $v; }
      else { $bindTypes .= "s"; $bindVals[] = $v; }
    }
    $sql .= "updated_at = NOW() WHERE id = ?";
    $bindTypes .= "i"; $bindVals[] = $id;

    // optimistic lock
    if ($expected_updated_at !== null && $expected_updated_at !== '') {
      $sql .= " AND updated_at = ?";
      $bindTypes .= "s";
      $bindVals[] = $expected_updated_at;
    }

    $st = $conn->prepare($sql);
    if (!$st) { $conn->rollback(); respond(500, ['ok'=>false,'error'=>'SQL prepare error: '.$conn->error]); }
    $st->bind_param($bindTypes, ...$bindVals);
    $st->execute();

    if ($st->affected_rows === 0 && $expected_updated_at !== null && $expected_updated_at !== '') {
      $st->close();
      $conn->rollback();
      respond(409, ['ok'=>false, 'error'=>'record has been changed by another update (conflict)']);
    }
    $st->close();

    // อ่าน updated_at ใหม่
    $st2 = $conn->prepare("SELECT updated_at, mechanic_id, due_date, remark FROM gja_imports WHERE id = ?");
    $st2->bind_param("i", $id);
    $st2->execute();
    $res2 = $st2->get_result();
    $after = $res2->fetch_assoc();
    $st2->close();

    $conn->commit();
  } else {
    respond(500, ['ok'=>false, 'error'=>'No DB connection ($pdo/$conn)']);
  }
} catch (Throwable $e) {
  if ($isPDO && $pdo->inTransaction()) $pdo->rollBack();
  if ($isMy && $conn->errno) $conn->rollback();
  respond(500, ['ok'=>false, 'error'=>$e->getMessage()]);
}

// ---------- สร้าง fields_changed ----------
$fields_changed = [];
// mechanic_id
if (array_key_exists('mechanic_id', $toSet)) {
  $old = $current['mechanic_id'] ?? null;
  $new = $after['mechanic_id'] ?? null;
  if ((string)$old !== (string)$new) {
    $fields_changed[] = "ช่าง: " . mechanic_name($old) . " → " . mechanic_name($new);
  }
}
// due_date
if (array_key_exists('due_date', $toSet)) {
  $old = $current['due_date'] ?? null;
  $new = $after['due_date'] ?? null;
  $fields_changed[] = "Due date: " . ($old ?: '-') . " → " . ($new ?: '-');
}
// remark
if (array_key_exists('remark', $toSet)) {
  $old = $current['remark'] ?? null;
  $new = $after['remark'] ?? null;
  $fields_changed[] = "Remark: " . ($old !== null && $old !== '' ? $old : '-') . " → " . ($new !== null && $new !== '' ? $new : '-');
}

// ---------- ตอบกลับ ----------
respond(200, [
  'ok'            => true,
  'fields_changed'=> $fields_changed,
  'updated_at'    => $after['updated_at'] ?? null
]);

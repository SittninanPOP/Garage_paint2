<?php

// === เปิด error ชั่วคราวเพื่อหาต้นเหตุ (อย่าลืมปิดเมื่อเรียบร้อย) ===
ini_set('display_errors', '1');
error_reporting(E_ALL);
// repair_process.php — กระจาย Labour Amount → 12 สถานะ

/* ---------- DB ---------- */
$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
  require_once __DIR__ . '/db.php'; // เซ็ต $pdo ข้างในได้
}
if (!$pdo) {
  // แก้ค่าให้ตรงเครื่องจริง
  $dsn  = 'mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user = 'startupd_rarage_paint';
  $pass = 'Likit123456';
  $pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
}

/* ---------- Helpers ---------- */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ---------- Input ---------- */
$gja_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($gja_id <= 0) { http_response_code(400); echo "missing id"; exit; }

/* ---------- Fetch GJA row ---------- */
// ดึงทั้งหมด แล้ว normalize ชื่อคอลัมน์ให้เป็นคีย์มาตรฐาน
$stmt = $pdo->prepare("SELECT * FROM gja_imports WHERE id = :id");
$stmt->execute([':id'=>$gja_id]);
$row = $stmt->fetch();
if (!$row) {
  header('Location: list_gja_imports.php');
  exit;
}

// helper เลือกคีย์แรกที่เจอ
function pick($arr, ...$keys) {
  foreach ($keys as $k) { if (array_key_exists($k, $arr)) return $arr[$k]; }
  return null;
}

// map เป็นคีย์ที่ไฟล์นี้ใช้งาน
$job = [
  'id'            => (int)pick($row, 'id','ID'),
  'wip'           => pick($row, 'wip','WIP'),
  'job_number'    => pick($row, 'job_number','Job number','job_no','jobno','job'),
  'reg_no'        => pick($row, 'reg_no','Reg no','reg','license','plate','license_plate'),
  'model'         => pick($row, 'model','Model'),
  'labour_amount' => (float)pick($row, 'labour_amount','Labour Amount','labour','labour_amt'),
  // วันที่อาจมีหลายแบบ: createdate / CreateDate / create_date
  'createdate'    => pick($row, 'createdate','CreateDate','create_date','created_at'),
  'dateduein'     => pick($row, 'dateduein','DateDueIn','date_due_in','due_date','due'),
];

if (!$job) { http_response_code(404); echo "not found"; exit; }

/* ---------- Fetch allocations (12 ช่อง) ---------- */
$names = [
  1=>'เคาะ L', 2=>'เคาะ P',
  3=>'โป๊ว L', 4=>'โป๊ว P',
  5=>'พ่นสี L', 6=>'พ่นสี P',
  7=>'ขัดสี L', 8=>'ขัดสี P',
  9=>'ถอดประกอบ L', 10=>'ถอดประกอบ P',
  11=>'ปิด JoB L', 12=>'ปิด JoB P',
];
$alloc = array_fill(1, 12, ['amount'=>0.00,'note'=>'']);

$q = $pdo->prepare("SELECT status_code, amount, note 
                    FROM repair_allocations WHERE gja_id = :id");
$q->execute([':id'=>$gja_id]);
foreach ($q as $r) {
  $code = (int)$r['status_code'];
  if (isset($alloc[$code])) {
    $alloc[$code]['amount'] = (float)$r['amount'];
    $alloc[$code]['note']   = (string)($r['note'] ?? '');
  }
}

$labour = (float)($job['labour_amount'] ?? 0);
$sum = array_sum(array_column($alloc, 'amount'));
$remain = $labour - $sum;
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>Repair Process – จัดสรรค่าแรง</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg:#0b1020; --card:#121a33; --stroke:#233057;
      --text:#e9eefc; --soft:#a9b6de; --accent:#7aa2ff; --green:#43d19e; --red:#ff6b6b; --amber:#ffd166;
    }
    html,body{background:var(--bg); color:var(--text); font-family:"Noto Sans Thai",system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}
    .wrap{width:95%; margin:18px auto;}
    .topbar{display:flex; gap:10px; align-items:center; margin-bottom:10px;}
    .btn{height:38px; border-radius:10px; padding:0 14px; border:1px solid var(--stroke); background:#13224a; color:#dbe6ff; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center;}
    .btn.primary{background:#2a49a4; border-color:#3456bb; color:#fff;}
    .card{background:var(--card); border:1px solid var(--stroke); border-radius:14px; padding:16px;}
    .grid{display:grid; grid-template-columns: 1.3fr .7fr; gap:14px;}
    .title{font-weight:700; font-size:18px; margin:0 0 6px;}
    .meta{display:flex; gap:16px; flex-wrap:wrap; font-size:14px; color:var(--soft);}
    .meta strong{color:var(--text); font-weight:600}
    .alloc-grid{display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-top:8px;}
    .box{background:#0c142b; border:1px solid var(--stroke); border-radius:12px; padding:10px;}
    .box .h{font-size:13px; color:#cfe0ff; font-weight:600; margin-bottom:6px;}
    .row{display:flex; gap:8px; align-items:center;}
    .num{height:38px; border-radius:8px; border:1px solid var(--stroke); background:#0b1430; color:var(--text); padding:0 10px; width:140px; text-align:right;}
    .note{flex:1; height:38px; border-radius:8px; border:1px solid var(--stroke); background:#0b1430; color:var(--text); padding:0 10px;}
    .mini{height:32px; border-radius:8px; font-size:13px; padding:0 10px; border:1px solid var(--stroke); background:#15285a; color:#e9eefc; cursor:pointer;}
    .sumcard{position:sticky; top:16px;}
    .kv{display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px dashed #28406f; font-size:15px;}
    .kv:last-child{border-bottom:0}
    .ok{color:var(--green);}
    .warn{color:var(--amber);}
    .err{color:var(--red);}
    .actions{display:flex; gap:10px; margin-top:12px;}
    /* toast */
    #toast{position:fixed; right:16px; top:16px; min-width:280px; max-width:420px; background:#fff; color:#111; border:1px solid #e5e7eb; border-radius:10px; padding:12px 14px; box-shadow:0 10px 28px rgba(0,0,0,.16); opacity:0; transform:translateY(-10px); transition:.25s; z-index:9999}
    #toast h4{margin:0 0 6px; font-size:15px}
    #toast p{margin:0; font-size:14px; line-height:1.45; white-space:pre-line}
  </style>
</head>
<body>
<div class="wrap">
  <div class="topbar">
    <?php include __DIR__.'/menu_top.php'; ?>

    <a href="https://aftersale.mythonburi.com/Garage_paint/upload_gja.html" class="btn">เมนูหลัก</a>
  </div>

  <div class="grid">
    <!-- LEFT: 12 ช่อง -->
    <div class="card">
      <div class="title">จัดสรรค่าแรงให้สถานะซ่อม</div>
      <div class="meta">
        <div><strong>ID:</strong> <?= (int)$job['id'] ?></div>
        <div><strong>WIP:</strong> <?= h($job['wip']) ?></div>
        <div><strong>Job:</strong> <?= h($job['job_number']) ?></div>
        <div><strong>Reg:</strong> <?= h($job['reg_no']) ?></div>
        <div><strong>Model:</strong> <?= h($job['model']) ?></div>
        <div><strong>Create:</strong> <?= h($job['createdate']) ?></div>
        <div><strong>DateDueIn:</strong> <?= h($job['dateduein']) ?></div>
      </div>

      <div class="alloc-grid" id="allocGrid">
        <?php foreach ($names as $code => $label): 
          $amt = number_format((float)$alloc[$code]['amount'], 2, '.', '');
          $note = $alloc[$code]['note'];
        ?>
        <div class="box" data-code="<?= $code ?>">
          <div class="h"><?= h($label) ?></div>
          <div class="row">
            <input type="number" step="0.01" class="num" value="<?= h($amt) ?>">
            <button class="mini plus"  type="button">+500</button>
            <button class="mini minus" type="button">-500</button>
            <button class="mini fill"  type="button">เติมทั้งหมด</button>
          </div>
          <div class="row" style="margin-top:6px">
            <input type="text" class="note" placeholder="หมายเหตุ (ถ้ามี)" value="<?= h($note) ?>">
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="actions">
        <label style="display:flex;align-items:center;gap:8px;">
          <input type="checkbox" id="mustEqual" checked>
          ต้องเคลียร์ยอดคงเหลือเป็น 0 ก่อนบันทึก
        </label>
        <button id="saveBtn" class="btn primary">บันทึก</button>
      </div>
    </div>

    <!-- RIGHT: Summary -->
    <div class="card sumcard">
      <div class="title">สรุปยอด</div>
      <div class="kv"><span>Labour Amount</span> <strong id="kvLabour"><?= number_format($labour,2) ?></strong></div>
      <div class="kv"><span>Allocated</span> <strong id="kvAlloc">0.00</strong></div>
      <div class="kv"><span>Remaining</span> <strong id="kvRemain" class="warn">0.00</strong></div>
      <div class="actions"><button id="resetBtn" class="btn">รีเซ็ตเป็นค่าเดิม</button></div>
    </div>
  </div>
</div>

<div id="toast"><h4 id="tH"></h4><p id="tM"></p></div>

<script>
(function(){
  const labour = <?= json_encode($labour, JSON_UNESCAPED_UNICODE) ?>;
  const names  = <?= json_encode($names,  JSON_UNESCAPED_UNICODE) ?>;
  const initial = <?= json_encode($alloc,  JSON_UNESCAPED_UNICODE) ?>;
  const gjaId = <?= (int)$gja_id ?>;

  const $  = (s,c=document)=>c.querySelector(s);
  const $$ = (s,c=document)=>Array.from(c.querySelectorAll(s));

  const grid = $('#allocGrid');
  const saveBtn = $('#saveBtn');
  const mustEqual = $('#mustEqual');
  const kvAlloc = $('#kvAlloc');
  const kvRemain = $('#kvRemain');

  const toast = $('#toast'), tH=$('#tH'), tM=$('#tM');
  function showToast(type,title,msg){
    toast.style.borderLeft = (type==='error')?'5px solid #c62828':'5px solid #2e7d32';
    tH.textContent = title || '';
    tM.textContent = msg || '';
    requestAnimationFrame(()=>{ toast.style.opacity='1'; toast.style.transform='translateY(0)'; });
    clearTimeout(showToast._t);
    showToast._t = setTimeout(()=>{ toast.style.opacity='0'; toast.style.transform='translateY(-10px)'; }, 3000);
  }

  function num(v){ const n=parseFloat(v); return isNaN(n)?0:n; }
  function fmt(n){ return (n||0).toLocaleString(undefined,{minimumFractionDigits:2, maximumFractionDigits:2}); }

  function recalc(){
    let sum=0;
    $$('.box', grid).forEach(box=>{
      const val = num($('.num',box).value);
      sum += val;
    });
    const rem = labour - sum;
    kvAlloc.textContent = fmt(sum);
    kvRemain.textContent = fmt(rem);
    kvRemain.className = (rem===0 ? 'ok' : (rem<0 ? 'err' : 'warn'));
    return {sum, rem};
  }

  // init summary
  recalc();

  // plus/minus/fill
  grid.addEventListener('click', e=>{
    const box = e.target.closest('.box'); if(!box) return;
    const input = $('.num', box);
    if(e.target.classList.contains('plus')){
      input.value = (num(input.value)+500).toFixed(2);
      recalc();
    }else if(e.target.classList.contains('minus')){
      input.value = Math.max(0, num(input.value)-500).toFixed(2);
      recalc();
    }else if(e.target.classList.contains('fill')){
      const {rem} = recalc();
      input.value = (num(input.value)+Math.max(0,rem)).toFixed(2);
      recalc();
    }
  });

  // typing
  grid.addEventListener('input', e=>{
    if(e.target.classList.contains('num')) recalc();
  });

  // reset to initial
  $('#resetBtn').addEventListener('click', ()=>{
    $$('.box',grid).forEach(box=>{
      const code = parseInt(box.dataset.code,10);
      $('.num',box).value = (initial[code]?.amount ?? 0).toFixed(2);
      $('.note',box).value = initial[code]?.note ?? '';
    });
    recalc();
  });

  // save
  saveBtn.addEventListener('click', async ()=>{
    const {rem,sum} = recalc();
    if(mustEqual.checked && rem !== 0){
      showToast('error','บันทึกไม่ได้','กรุณากระจายยอดให้ Remaining = 0.00 ก่อน');
      return;
    }
    // payload
    const alloc = $$('.box', grid).map(box=>{
      const code = parseInt(box.dataset.code,10);
      return {
        status: code,
        amount: Number($('.num',box).value || 0),
        note:   $('.note',box).value.trim()
      };
    });

    try{
      saveBtn.disabled = true; saveBtn.textContent = 'Saving...';
      const res = await fetch('repair_alloc_save.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ gja_id: gjaId, alloc, must_equal: !!mustEqual.checked })
      });
      const data = await res.json().catch(()=>null);
      if(!res.ok || !data || data.ok!==true){
        throw new Error((data && data.error) ? data.error : ('HTTP '+res.status));
      }
      showToast('success','บันทึกสำเร็จ', `Allocated: ${fmt(data.sum)} / Labour: ${fmt(data.labour)}\nRemaining: ${fmt(data.remaining)}`);
      saveBtn.textContent = 'บันทึก'; saveBtn.disabled = false;
    }catch(err){
      console.error(err);
      showToast('error','บันทึกล้มเหลว', err.message || 'Network error');
      saveBtn.textContent = 'บันทึก'; saveBtn.disabled = false;
    }
  });
})();
</script>
</body>
</html>

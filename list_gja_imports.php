<?php
// list_gja_imports.php — UX 6 ข้อ + Save ต่อแถว + Export Excel (ไทย) + ค้างไม่เกิน(วัน)
// - ใช้ gja_imports.id เป็นคีย์หลัก บันทึก mechanic_id, due_date, remark
// - Remark "คงโครงสร้างเดิม" (input text กล่องเดิม ไม่เปลี่ยน)
// - มีปุ่มกลับหน้า upload_gja.html

/* ------------------------- DB CONNECTION ------------------------- */
$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
  require_once __DIR__ . '/db.php'; // ควรเซ็ต $pdo ข้างใน
}
if (!$pdo) {
  // TODO: แก้ user/pass ให้ตรงเครื่องจริง
  $dsn  = 'mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
  $user = 'startupd_rarage_paint';
  $pass = 'Likit123456';
  $pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
}

/* ------------------------- FILTERS (ถ้ามี) ------------------------- */
$batchId   = isset($_GET['batch']) && $_GET['batch'] !== '' ? (int)$_GET['batch'] : null;
$searchReg = isset($_GET['reg_no']) ? trim($_GET['reg_no']) : '';

/* ------------------------- FETCH MECHANICS ------------------------- */
$mechanics = $pdo->query('SELECT id, name FROM gja_mechanics WHERE active = 1 ORDER BY name')->fetchAll();

/* ------------------------- FETCH GJA ROWS ------------------------- */
$where = []; $params = [];
if ($batchId)          { $where[] = 'i.batch_id = :b';   $params[':b'] = $batchId; }
if ($searchReg !== '') { $where[] = 'i.reg_no LIKE :r';  $params[':r'] = "%$searchReg%"; }

$sql = 'SELECT i.* FROM gja_imports i';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY i.id ASC LIMIT 10000';
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->execute();
$rows = $stmt->fetchAll();

/* ------------------------- HELPERS ------------------------- */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function iso($d){ return (!empty($d) && $d !== '0000-00-00') ? $d : ''; }

/** รองรับวันที่จากฟิลด์ DateDueIn ที่อาจมาได้หลายรูปแบบ */
function parseDateFlex(?string $s): ?DateTime {
  if (!$s) return null;
  $s = trim($s);
  foreach (['Y-m-d','m/d/Y','d/m/Y'] as $fmt) {
    $dt = DateTime::createFromFormat($fmt, $s);
    if ($dt && $dt->format($fmt) === $s) return $dt;
  }
  $ts = strtotime($s);
  return $ts ? (new DateTime('@'.$ts))->setTimezone(new DateTimeZone(date_default_timezone_get())) : null;
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>GJA Imports</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Font: Noto Sans Thai -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root{
      --gja-bg:#0b1020; --gja-card:#121a33; --gja-stroke:#233057;
      --gja-text:#e9eefc; --gja-soft:#a9b6de; --gja-accent:#7aa2ff; --gja-green:#43d19e;
    }
    html,body{background:var(--gja-bg); color:var(--gja-text); font-family:"Noto Sans Thai",system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}
    .gja-container{width:95%; margin:16px auto;}
    .gja-row{display:grid; gap:12px; grid-template-columns:1fr 1fr;}
    .gja-card{background:var(--gja-card); border:1px solid var(--gja-stroke); border-radius:14px; padding:14px 16px;}
    .gja-title{font-size:18px; font-weight:600; margin:0 0 6px;}
    .gja-sub{font-size:13px; color:var(--gja-soft); margin-top:2px;}
    .gja-kpis{display:grid; gap:10px; grid-template-columns:repeat(4,minmax(0,1fr)); margin-top:8px;}
    .gja-kpi{background:#0c142b; border:1px solid var(--gja-stroke); border-radius:12px; padding:12px;}
    .gja-kpi .h{font-size:12px; color:var(--gja-soft); margin-bottom:4px;}
    .gja-kpi .v{font-size:20px; font-weight:700; color:var(--gja-accent);}
    .gja-toolbar{display:flex; gap:10px; align-items:center; justify-content:space-between; margin-top:12px;}
    .gja-actions{display:flex; gap:8px; align-items:center;}
    .gja-input{height:38px; background:#0c142b; color:var(--gja-text); border:1px solid var(--gja-stroke); border-radius:10px; padding:0 12px; min-width:260px;}
    .gja-btn{height:38px; border-radius:10px; border:1px solid var(--gja-stroke); background:#13224a; color:#dbe6ff; padding:0 14px; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center;}
    .gja-btn:hover{filter:brightness(1.1);}
    .gja-btn.primary{background:#2a49a4; border-color:#3456bb; color:#fff;}
    .gja-table-wrap{background:var(--gja-card); border:1px solid var(--gja-stroke); border-radius:14px; padding:10px; margin-top:12px; overflow:auto;}
    .gja-footer{display:flex; gap:12px; justify-content:flex-end; margin-top:10px;}
    .gja-total{background:#0c142b; border:1px solid var(--gja-stroke); border-radius:10px; padding:10px 12px; font-size:14px; min-width:180px; text-align:right;}
    .gja-total .h{color:var(--gja-soft); font-size:12px;}
    .gja-total .v{font-weight:700; font-size:16px;}

    /* หัวตารางสวยงาม */
    .gja-table-wrap #t thead th{
      background:linear-gradient(180deg,#1b274d 0%,#101833 100%);
      color:#f0f6ff; font-weight:600; font-size:14px; text-align:center;
      padding:10px 8px; border-bottom:2px solid #2d3f70; white-space:nowrap; position:sticky; top:0; z-index:2;
    }
    .gja-table-wrap #t thead th:first-child{border-top-left-radius:10px;}
    .gja-table-wrap #t thead th:last-child{border-top-right-radius:10px;}
    .gja-table-wrap #t tbody td{border-bottom:1px solid #182750; white-space:nowrap;}

    /* elements เดิม */
    .dirty-badge{display:none; color:#b91c1c; font-size:12px; margin-left:6px}
    .input, select{height:36px; border:1px solid #e5e7eb; border-radius:8px; padding:0 10px}
    .btn{display:inline-block; padding:6px 12px; border-radius:8px; border:1px solid #2563eb; background:#3b82f6; color:#fff; cursor:pointer}
    .btn:disabled{opacity:.6; cursor:not-allowed}
    .col-actions{white-space:nowrap}
    #t td.days-left{color:#ffd166; font-weight:700; text-align:center;}

    /* Toast */
    #gja-toast{position:fixed; right:16px; top:16px; min-width:280px; max-width:420px; background:#fff; color:#111; border:1px solid #e5e7eb; border-radius:10px; padding:12px 14px; box-shadow:0 10px 28px rgba(0,0,0,.16); opacity:0; transform:translateY(-10px); transition:.25s; z-index:9999}
    #gja-toast h4{margin:0 0 6px; font-size:15px}
    #gja-toast p{margin:0; font-size:14px; line-height:1.45; white-space:pre-line}
  </style>
</head>
<body>

<div class="gja-container">
<!-- Main menu -->
<?php include __DIR__.'/menu_top.php'; ?>


  <!-- สรุปด้านบน -->
  <div class="gja-row">
    <div class="gja-card">
      <div class="gja-title">สรุปไฟล์ GJA ที่แสดงอยู่</div>
      <div class="gja-sub">ข้อมูลที่กรองอยู่ในหน้าปัจจุบัน</div>
      <div class="gja-kpis">
        <div class="gja-kpi"><div class="h">จำนวนรายการ</div><div id="gja-kpi-rows" class="v">0</div></div>
        <div class="gja-kpi"><div class="h">ทะเบียนไม่ซ้ำ</div><div id="gja-kpi-unique" class="v">0</div></div>
        <div class="gja-kpi"><div class="h">อัปเดตล่าสุด</div><div id="gja-kpi-updated" class="v">—</div></div>
        <div class="gja-kpi"><div class="h">Batch</div><div id="gja-kpi-batch" class="v">—</div></div>
      </div>
    </div>

    <div class="gja-card">
      <div class="gja-title">เครื่องมือ</div>
      <div class="gja-toolbar">
        <input id="gja-search" class="gja-input" type="search" placeholder="ค้นหา… (ทะเบียน/Job/Model/ช่าง ฯลฯ)">
        <div class="gja-actions">
          <button id="gja-export" class="gja-btn primary">Export Excel</button>
        </div>
      </div>
      <div class="gja-sub">ค้นหาได้หลายคำ (เว้นวรรค), Export จะส่งเฉพาะแถวที่มองเห็น (ตามตัวกรอง/ค้นหา)</div>
    </div>
  </div>

  <!-- ตารางหลัก -->
  <div class="gja-table-wrap">
    <table id="t" class="table table-striped" style="width:100%">
      <thead>
        <tr>
          <!-- คอลัมน์ GJA ดั้งเดิม -->
          <th>ID</th>
          <th>Batch</th>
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
          <!-- คอลัมน์ใหม่ ต่อท้าย -->
          <th>ช่าง</th>
          <th>Due date</th>
          <th>Remark</th>
          <th>ค้างไม่เกิน(วัน)</th>
          <th class="col-actions">บันทึก</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $row): ?>
        <tr data-row-id="<?= (int)$row['id'] ?>">
          <!-- คอลัมน์ GJA ดั้งเดิม -->
          <td class="col-id"><?= (int)$row['id'] ?></td>
          <td><?= h($row['batch_id'] ?? '') ?></td>
          <td><?= h($row['wip'] ?? '') ?></td>
          <td><?= h($row['job_number'] ?? '') ?></td>
          <td><?= h($row['createdate'] ?? '') ?></td>
          <td><?= h($row['dateduein'] ?? '') ?></td>
          <td><?= h($row['salutation'] ?? '') ?></td>
          <td><?= h($row['reg_no'] ?? '') ?></td>
          <td><?= h($row['operator'] ?? '') ?></td>
          <td><?= h($row['stat'] ?? '') ?></td>
          <td><?= h($row['model'] ?? '') ?></td>
          <td><?= h($row['chassis_number'] ?? '') ?></td>
          <td><?= h($row['gateno'] ?? '') ?></td>
          <td><?= h($row['service_code'] ?? '') ?></td>
          <td><?= h(number_format((float)($row['labour_amount'] ?? 0), 2)) ?></td>
          <td><?= h(number_format((float)($row['part_amount'] ?? 0), 2)) ?></td>
          <td><?= h(number_format((float)($row['total_amount'] ?? 0), 2)) ?></td>
          <td><?= h($row['cust_contact'] ?? '') ?></td>

          <!-- คอลัมน์ใหม่ ต่อท้าย: ช่าง / Due / Remark / วัน / Save -->
          <td>
            <select class="tech-select">
              <?php
                echo '<option value="">— เลือกช่าง —</option>';
                foreach ($mechanics as $m) {
                  $sel = ((string)($row['mechanic_id'] ?? '') === (string)$m['id']) ? ' selected' : '';
                  echo '<option value="'.(int)$m['id'].'"'.$sel.'>'.h($m['name']).'</option>';
                }
              ?>
            </select>
          </td>
          <td>
            <input type="date" class="due-input" value="<?= h(iso($row['due_date'] ?? '')) ?>">
          </td>
          <td>
            <!-- Remark: อย่าให้กระทบโครงสร้างเดิม (คง input text เดิม) -->
            <input type="text" class="remark-input" value="<?= h($row['remark'] ?? '') ?>" maxlength="255" style="width:100%">
          </td>

          <?php
          // ===== คิด "ค้างไม่เกิน(วัน)" = วันนี้ - DateDueIn (จากคอลัมน์ dateduein ของ GJA)
          $days_left = '-';
          $dueSrc = $row['dateduein'] ?? '';
          $dueDt  = parseDateFlex($dueSrc);
          if ($dueDt) {
            $today = new DateTime('today');
            $diff  = $today->diff($dueDt);
            // ถ้าเลยกำหนด -> บวก, ถ้ายังไม่ถึง -> ลบ
            $days_left = ($today >= $dueDt) ? $diff->days : -$diff->days;
          }
          ?>
          <td class="days-left"><?= h($days_left) ?></td>

          <td>
            <input type="hidden" class="row-id" value="<?= (int)$row['id'] ?>">
            <button type="button" class="btn btn-save" data-id="<?= (int)$row['id'] ?>">Save</button>
            <span class="dirty-badge">มีการแก้ไข</span>
            <!-- ปุ่มจัดสรร -->
            <a href="repair_process.php?id=<?= (int)$row['id'] ?>" class="btn btn-secondary">จัดสรร</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Totals -->
  <div class="gja-footer">
    <div class="gja-total"><div class="h">Labour Amount รวม</div><div id="gja-sum-labour" class="v">0.00</div></div>
    <div class="gja-total"><div class="h">Part Amount รวม</div><div id="gja-sum-part" class="v">0.00</div></div>
    <div class="gja-total"><div class="h">Total Amount รวม</div><div id="gja-sum-total" class="v">0.00</div></div>
  </div>
</div>

<!-- Toast แจ้งผล -->
<div id="gja-toast"><h4 id="gja-toast-title"></h4><p id="gja-toast-msg"></p></div>

<script>
/* =============================== JS: SAVE + UX =============================== */
(function(){
  const $  = (s,c=document)=>c.querySelector(s);
  const $$ = (s,c=document)=>Array.from(c.querySelectorAll(s));
  const UPDATE_URL = 'update_gja_import.php'; // ปรับ path หากอยู่อีกโฟลเดอร์
  const toast = $('#gja-toast'), tH = $('#gja-toast-title'), tM = $('#gja-toast-msg');

  function showToast(type,title,msg){
    if(!toast){ alert((title?title+': ':'')+(msg||'')); return; }
    toast.style.borderLeft = (type==='error')?'5px solid #c62828':'5px solid #2e7d32';
    if(tH) tH.textContent = title||''; if(tM) tM.textContent = msg||'';
    requestAnimationFrame(()=>{ toast.style.opacity='1'; toast.style.transform='translateY(0)'; });
    clearTimeout(showToast._t);
    showToast._t = setTimeout(()=>{ toast.style.opacity='0'; toast.style.transform='translateY(-10px)'; }, 3000);
  }

  function hydrateIds(ctx){
    (ctx||document).querySelectorAll('tbody tr').forEach(tr=>{
      const id = tr.querySelector('.row-id')?.value || tr.getAttribute('data-row-id') || tr.getAttribute('data-id');
      if(!id) return;
      tr.querySelectorAll('.btn-save').forEach(btn=>{ if(!btn.dataset.id) btn.dataset.id = id; });
    });
  }
  function primeRows(ctx){
    (ctx||document).querySelectorAll('tbody tr').forEach(tr=>{
      const tech = tr.querySelector('.tech-select')?.value || '';
      const due  = tr.querySelector('.due-input')?.value || '';
      const rem  = tr.querySelector('.remark-input')?.value || '';
      tr.dataset.origTech   = tech;
      tr.dataset.origDue    = due;
      tr.dataset.origRemark = rem;
      tr.dataset.origReady  = '1';
      const b = tr.querySelector('.dirty-badge'); if(b) b.style.display='none';
      delete tr.dataset.dirty;
    });
  }
  if(document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded', ()=>{ hydrateIds(document); primeRows(document); });
  } else { hydrateIds(document); primeRows(document); }

  document.addEventListener('change', e=>{
    if(!e.target.closest('.tech-select,.due-input,.remark-input')) return;
    const tr=e.target.closest('tr'); if(!tr) return;
    tr.dataset.dirty='1';
    const b=tr.querySelector('.dirty-badge'); if(b) b.style.display='';
  });

  function normalizeDate(v){
    if(!v) return null;
    if(/^\d{4}-\d{2}-\d{2}$/.test(v)) return v;
    const m=/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(v); if(!m) return v;
    let a=+m[1], b=+m[2], y=m[3], day, mon;
    if(a>12){ day=a; mon=b; } else if(b>12){ day=b; mon=a; } else { day=b; mon=a; }
    return `${y}-${String(mon).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
  }

  // Save ต่อแถว
  document.addEventListener('click', async e=>{
    const btn=e.target.closest('.btn-save'); if(!btn) return;
    const tr =btn.closest('tr'); if(!tr) return;

    const id=(btn.dataset.id && !isNaN(btn.dataset.id)) ? Number(btn.dataset.id)
            : (tr.querySelector('.row-id')?.value && !isNaN(tr.querySelector('.row-id').value)) ? Number(tr.querySelector('.row-id').value)
            : (tr.getAttribute('data-row-id') && !isNaN(tr.getAttribute('data-row-id'))) ? Number(tr.getAttribute('data-row-id'))
            : null;
    if(!id){ showToast('error','บันทึกล้มเหลว','หา ID แถวไม่เจอ'); return; }

    const tech=tr.querySelector('.tech-select')?.value || '';
    const due =tr.querySelector('.due-input')?.value  || '';
    const rem =tr.querySelector('.remark-input')?.value?.trim() || '';

    if(!tr.dataset.origReady){
      tr.dataset.origTech=tech; tr.dataset.origDue=due; tr.dataset.origRemark=rem; tr.dataset.origReady='1';
    }

    const payload={ id:id }; let changed=0;
    if(tech !== (tr.dataset.origTech||''))   { payload.mechanic_id = tech===''?null:Number(tech); changed++; }
    if(due  !== (tr.dataset.origDue ||''))   { payload.due_date    = normalizeDate(due) || null;  changed++; }
    if(rem  !== (tr.dataset.origRemark||'')) { payload.remark      = rem===''?null:rem;            changed++; }

    if(!changed){ showToast('success','บันทึกแล้ว','ไม่มีการเปลี่ยนแปลง'); return; }

    try{
      const old=btn.textContent; btn.disabled=true; btn.textContent='Saving...';
      const res=await fetch(UPDATE_URL,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
      let data=null; try{ data=await res.json(); }catch(_){ const txt=await res.text(); throw new Error('Invalid JSON: '+String(txt).slice(0,300)); }
      if(!res.ok || !data || data.ok!==true){
        showToast('error','บันทึกล้มเหลว', (data&&data.error) ? data.error : ('HTTP '+res.status));
        return;
      }
      tr.dataset.origTech   = tr.querySelector('.tech-select')?.value || '';
      tr.dataset.origDue    = tr.querySelector('.due-input')?.value   || '';
      tr.dataset.origRemark = tr.querySelector('.remark-input')?.value?.trim() || '';
      const b=tr.querySelector('.dirty-badge'); if(b) b.style.display='none'; delete tr.dataset.dirty;

      let summary='บันทึกแล้ว';
      if(Array.isArray(data.fields_changed)&&data.fields_changed.length){
        summary='อัปเดตสำเร็จ:\n'+data.fields_changed.map(x=>'• '+x).join('\n');
      }
      showToast('success','สำเร็จ', summary);
      btn.textContent=old; btn.disabled=false;

    }catch(err){
      console.error(err);
      showToast('error','บันทึกล้มเหลว', err.message || 'เครือข่ายขัดข้อง');
      btn.disabled=false; btn.textContent='Save';
    }
  });

  /* ================= UX: Search + Export Excel + Totals ================= */
  const tbl = document.getElementById('t');

  function mapHeaderIndex(){
    const heads = $$('#t thead th').map(th => th.textContent.trim().toLowerCase());
    const findIdx = (keys)=> heads.findIndex(h => keys.some(k => h.includes(k)));
    return {
      reg:   findIdx(['reg no','ทะเบียน']),
      labour:findIdx(['labour amount','labour']),
      part:  findIdx(['part amount','part']),
      total: findIdx(['total amount','รวม','total']),
    };
  }
  let IDX = mapHeaderIndex();

  function getVisibleRows(){
    if (window.jQuery && jQuery.fn && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable('#t')) {
      const api = jQuery('#t').DataTable();
      return api.rows({ filter: 'applied' }).nodes().toArray();
    }
    return $$('#t tbody tr').filter(tr => tr.offsetParent !== null);
  }
  function toNum(txt){
    if (txt == null) return 0;
    const n = (txt+'').replace(/[, ]+/g,'').trim();
    const v = parseFloat(n);
    return isNaN(v) ? 0 : v;
  }
  function refreshDashboard(){
    IDX = mapHeaderIndex();
    const rows = getVisibleRows();
    $('#gja-kpi-rows').textContent = rows.length.toString();
    const u = new Set();
    if (IDX.reg >= 0) rows.forEach(tr => { const c = tr.children[IDX.reg]; if (c) u.add(c.textContent.trim()); });
    $('#gja-kpi-unique').textContent = u.size.toString();
    $('#gja-kpi-updated').textContent = new Date().toLocaleString();
    const usp = new URLSearchParams(location.search);
    $('#gja-kpi-batch').textContent = usp.get('batch') || 'ทั้งหมด';

    let sumLab=0, sumPart=0, sumTotal=0;
    rows.forEach(tr=>{
      if (IDX.labour >= 0) sumLab  += toNum(tr.children[IDX.labour]?.textContent);
      if (IDX.part   >= 0) sumPart += toNum(tr.children[IDX.part  ]?.textContent);
      if (IDX.total  >= 0) sumTotal+= toNum(tr.children[IDX.total ]?.textContent);
    });
    const fmt = n => (n||0).toLocaleString(undefined,{minimumFractionDigits:2, maximumFractionDigits:2});
    $('#gja-sum-labour').textContent = fmt(sumLab);
    $('#gja-sum-part').textContent   = fmt(sumPart);
    $('#gja-sum-total').textContent  = fmt(sumTotal);
  }
  const sb = $('#gja-search');
  function applySearch(q){
    q = (q||'').trim();
    if (window.jQuery && jQuery.fn && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable('#t')) {
      jQuery('#t').DataTable().search(q).draw();
    } else {
      const parts = q.toLowerCase().split(/\s+/).filter(Boolean);
      $$('#t tbody tr').forEach(tr=>{
        const txt = tr.textContent.toLowerCase();
        tr.style.display = parts.every(p => txt.includes(p)) ? '' : 'none';
      });
    }
    refreshDashboard();
  }
  if (sb) sb.addEventListener('input', e=>applySearch(e.target.value));

  // Export Excel (.xls) ภาษาไทย
  function cellText(td){
    const sel = td.querySelector('select');
    if (sel) {
      const opt = sel.selectedOptions && sel.selectedOptions[0];
      return opt ? opt.textContent.trim() : (sel.value || '');
    }
    const inp = td.querySelector('input');
    if (inp) return (inp.value || '');
    return (td.textContent || '').trim();
  }
  function buildExcelHTML(){
    const heads = $$('#t thead th').map(th => th.textContent.trim());
    const rows  = getVisibleRows();
    const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;');
    const theadHTML = '<tr>' + heads.map(h => `<th>${esc(h)}</th>`).join('') + '</tr>';
    const tbodyHTML = rows.map(tr=>{
      const tds = Array.from(tr.children).map(td => `<td>${esc(cellText(td))}</td>`);
      return `<tr>${tds.join('')}</tr>`;
    }).join('');
    return `<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8" />
<style>
  table { border-collapse: collapse; }
  th, td { border: 1px solid #999; padding: 4px 6px; white-space: nowrap; }
  th { background: #e6eefc; }
</style>
</head>
<body>
<table>
  <thead>${theadHTML}</thead>
  <tbody>${tbodyHTML}</tbody>
</table>
</body>
</html>`;
  }
  function exportExcel(){
    const html = buildExcelHTML();
    const blob = new Blob(["\uFEFF", html], { type: "application/vnd.ms-excel;charset=utf-8;" });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    const dt   = new Date().toISOString().slice(0,19).replace(/[:T]/g,'-');
    a.href = url; a.download = `GJA-exports-${dt}.xls`;
    document.body.appendChild(a); a.click();
    setTimeout(()=>{ URL.revokeObjectURL(url); a.remove(); }, 0);
  }
  const exBtn = $('#gja-export'); if (exBtn) exBtn.addEventListener('click', exportExcel);

  if (window.jQuery && jQuery.fn && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable('#t')) {
    jQuery('#t').on('draw.dt search.dt page.dt order.dt', refreshDashboard);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', refreshDashboard);
  } else {
    refreshDashboard();
  }
})();
</script>
</body>
</html>

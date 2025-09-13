<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$role = $_SESSION['role'] ?? 'viewer';
$current = basename($_SERVER['SCRIPT_NAME']);
function active($file,$current){return $file===$current?' btn primary':'';}
?>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
.menu{
  background:#121a33;
  border:1px solid #233057;
  border-radius:12px;
  padding:6px 14px;
  display:flex;
  align-items:center;
  gap:12px;
  margin-bottom:12px
}
.menu-logo{
  display:flex;
  align-items:center;
  gap:8px;
  margin-right:16px;
}
.menu-logo img{
  height:34px;
  width:auto;
  display:block;
}
.menu-logo span{
  font-size:18px;
  font-weight:700;
  color:#e9eefc;
}
.btn{
  height:36px;
  padding:0 14px;
  border-radius:10px;
  border:1px solid #233057;
  background:#13224a;
  color:#dbe6ff;
  text-decoration:none;
  display:inline-flex;
  align-items:center;
  cursor:pointer
}
.btn.primary{background:#2a49a4;border-color:#3456bb;color:#fff}
.btn:hover{filter:brightness(1.1)}
</style>

<nav class="menu">
  <!-- โลโก้ -->
  <div class="menu-logo">
    <img src="/Garage_paint2/images/thonburi-white-logo.png" alt="Logo">
    <span>Garage Paint</span>
  </div>

  <!-- เมนูหลัก -->
  <a href="dashboard.php" class="btn<?=active('dashboard.php',$current)?>">📊 Dashboard</a>
  <a href="upload_gja.html" class="btn<?=active('upload_gja.html',$current)?>">📤 อัปโหลดไฟล์</a>
  <a href="list_gja_imports.php" class="btn<?=active('list_gja_imports.php',$current)?>">📋 รายการงานซ่อม</a>
  <a href="repair_process_overview.php" class="btn<?=active('repair_process_overview.php',$current)?>">🛠️ สรุปกระบวนการซ่อม</a>
  <?php if ($role==='admin'): ?>
    <a href="user_management.php" class="btn<?=active('user_management.php',$current)?>">👤 จัดการผู้ใช้</a>
    <a href="admin_delete_gja_imports.php" class="btn<?=active('admin_delete_gja_imports.php',$current)?>" style="background:#b30021;border-color:#cf2841">⚠️ Admin ลบข้อมูล</a>
  <?php endif; ?>
</nav>

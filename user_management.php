<?php
session_start();
require __DIR__.'/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied");
}

// เพิ่มผู้ใช้
if (isset($_POST['add'])) {
    $u = trim($_POST['username']);
    $p = $_POST['password'];
    $r = $_POST['role'];
    if ($u && $p) {
        $hash = password_hash($p, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users(username,password,role) VALUES(:u,:p,:r)");
        $stmt->execute([':u'=>$u, ':p'=>$hash, ':r'=>$r]);
    }
}

// ลบผู้ใช้
if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    if ($id>0) {
        $pdo->prepare("DELETE FROM users WHERE id=:id")->execute([':id'=>$id]);
    }
}

// ดึงผู้ใช้ทั้งหมด
$users = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>User Management</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
body{background:#0b1020;color:#e9eefc;font-family:"Noto Sans Thai",sans-serif;margin:0;padding:20px}
h1{margin:0 0 20px}
table{width:100%;border-collapse:collapse;margin-top:16px}
th,td{border:1px solid #233057;padding:8px;text-align:left}
th{background:#121a33}
form.inline{display:inline}
.input{padding:6px;border:1px solid #233057;border-radius:6px;background:#0b1430;color:#fff}
.btn{padding:6px 12px;border-radius:6px;border:1px solid #3456bb;background:#2a49a4;color:#fff;cursor:pointer}
.btn.danger{background:#b30021;border-color:#cf2841}
</style>
</head>
<body>
<h1>จัดการผู้ใช้</h1>

<!-- ฟอร์มเพิ่ม -->
<form method="post">
  <input class="input" type="text" name="username" placeholder="Username" required>
  <input class="input" type="password" name="password" placeholder="Password" required>
  <select class="input" name="role">
    <option value="viewer">Viewer</option>
    <option value="sa">SA</option>
    <option value="mechanic">Mechanic</option>
    <option value="admin">Admin</option>
  </select>
  <button class="btn" name="add">เพิ่มผู้ใช้</button>
</form>

<!-- ตารางผู้ใช้ -->
<table>
  <tr><th>ID</th><th>Username</th><th>Role</th><th>Action</th></tr>
  <?php foreach($users as $u): ?>
  <tr>
    <td><?=$u['id']?></td>
    <td><?=htmlspecialchars($u['username'])?></td>
    <td><?=$u['role']?></td>
    <td>
      <?php if($u['id']!=$_SESSION['user_id']): ?>
      <form class="inline" method="post" onsubmit="return confirm('ลบผู้ใช้นี้?');">
        <input type="hidden" name="delete_id" value="<?=$u['id']?>">
        <button class="btn danger">ลบ</button>
      </form>
      <?php else: ?> (you) <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</body>
</html>

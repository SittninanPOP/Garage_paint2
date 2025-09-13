<?php
session_start();
require __DIR__.'/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u'=>$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: dashboard.php");
        exit;
    } else {
        $msg = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>Login – Garage Paint</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
body{background:#0b1020;color:#e9eefc;font-family:"Noto Sans Thai",sans-serif;display:flex;align-items:center;justify-content:center;height:100vh}
.login-box{background:#121a33;border:1px solid #233057;border-radius:12px;padding:30px;width:320px}
h1{font-size:20px;margin:0 0 20px;text-align:center}
.input{width:100%;margin:8px 0;padding:10px;border:1px solid #233057;border-radius:8px;background:#0b1430;color:#fff}
.btn{width:100%;height:38px;border-radius:8px;border:1px solid #3456bb;background:#2a49a4;color:#fff;cursor:pointer;margin-top:12px}
.msg{color:#ff6b6b;margin-top:10px;text-align:center}
</style>
</head>
<body>
  <form class="login-box" method="post">
    <h1>เข้าสู่ระบบ</h1>
    <input class="input" type="text" name="username" placeholder="Username" required>
    <input class="input" type="password" name="password" placeholder="Password" required>
    <button class="btn" type="submit">Login</button>
    <?php if($msg): ?><div class="msg"><?=htmlspecialchars($msg)?></div><?php endif; ?>
  </form>
</body>
</html>

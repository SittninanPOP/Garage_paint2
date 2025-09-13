<?php
// upload_gja.php
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>อัปโหลดไฟล์ GJA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body{background:#0b1020;color:#e9eefc;margin:0;font-family:"Noto Sans Thai",sans-serif}
    .wrap{width:95%;margin:16px auto}
    .card{background:#121a33;border:1px solid #233057;border-radius:14px;padding:20px}
    h1{margin-top:0;font-size:20px}
    .input{margin:8px 0;padding:10px;border:1px solid #233057;border-radius:8px;background:#0b1430;color:#fff}
    .btn-submit{height:38px;padding:0 14px;border-radius:10px;border:1px solid #3456bb;background:#2a49a4;color:#fff;cursor:pointer}
    .msg{margin-top:12px;color:#ff6b6b}
  </style>
</head>
<body>
<div class="wrap">

  <!-- Main menu (ใช้ include) -->
  <?php include __DIR__.'/menu_top.php'; ?>

  <div class="card">
    <h1>📤 อัปโหลดไฟล์ GJA</h1>
    <form method="post" enctype="multipart/form-data" action="process_upload.php">
      <input class="input" type="file" name="file" accept=".csv,.xlsx,.xls" required>
      <br>
      <button class="btn-submit" type="submit">อัปโหลด</button>
    </form>
    <?php if (!empty($_GET['msg'])): ?>
      <div class="msg"><?=htmlspecialchars($_GET['msg'])?></div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>

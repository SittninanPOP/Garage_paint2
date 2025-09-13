<?php
$dsn = 'mysql:host=localhost;dbname=startupd_rarage_paint;charset=utf8mb4';
$user = 'startupd_rarage_paint';
$pass = 'Likit123456';
$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
];
$pdo = new PDO($dsn, $user, $pass, $options);

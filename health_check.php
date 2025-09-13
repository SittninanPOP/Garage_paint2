<?php
ini_set('display_errors',1); error_reporting(E_ALL);
require __DIR__ . '/db.php';
echo "DB OK\n";
echo "Tables:\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) echo "- $t\n";

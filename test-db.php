<?php
require 'includes/db.php';

echo "<pre>";

$dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);

print_r($dbs);
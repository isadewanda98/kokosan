<?php
// File: admin/cek_database.php
require_once __DIR__ . '/../includes/config.php';

$query = "DESCRIBE penghuni";
$stmt = $pdo->query($query);
$fields = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
echo "=== STRUKTUR TABEL PENGHUNI ===\n\n";
foreach ($fields as $field) {
    echo $field['Field'] . " - " . $field['Type'] . "\n";
}
echo "\n\n=== DATA PERTAMA ===\n";
$query2 = "SELECT * FROM penghuni LIMIT 1";
$stmt2 = $pdo->query($query2);
$data = $stmt2->fetch(PDO::FETCH_ASSOC);
print_r($data);
echo "</pre>";
?>
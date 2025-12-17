<?php
include '../config/db.php';

$id = intval($_GET['id']);

$res = $conn->query("SELECT DISTINCT size, mau FROM bien_the_san_pham WHERE san_pham_id=$id");

$sizes = [];
$colors = [];

while ($row = $res->fetch_assoc()) {
    $sizes[] = $row['size'];
    $colors[] = $row['mau'];
}

echo json_encode([
    'sizes' => array_unique($sizes),
    'colors' => array_unique($colors)
]);

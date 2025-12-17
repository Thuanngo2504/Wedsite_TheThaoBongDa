<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 0, 'msg' => 'Bạn cần đăng nhập']);
    exit;
}

$userId = $_SESSION['user']['id'];
$prodId = intval($_POST['id']);
$qty = intval($_POST['qty']) ?: 1;

$size = isset($_POST['size']) ? $_POST['size'] : '';
$mau = isset($_POST['mau']) ? $_POST['mau'] : '';

if ($size == '' || $mau == '') {
    echo json_encode(['status' => 0, 'msg' => 'Vui lòng chọn size và màu']);
    exit;
}

// Kiểm tra sản phẩm + size + màu đã có trong giỏ chưa
$stmt = $conn->prepare("
    SELECT * FROM gio_hang 
    WHERE nguoi_dung_id=? AND san_pham_id=? AND size=? AND mau=?
");
$stmt->bind_param("iiss", $userId, $prodId, $size, $mau);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    // nếu đã có thì tăng số lượng
    $row = $res->fetch_assoc();
    $newQty = $row['so_luong'] + $qty;

    $stmt2 = $conn->prepare("UPDATE gio_hang SET so_luong=? WHERE id=?");
    $stmt2->bind_param("ii", $newQty, $row['id']);
    $stmt2->execute();
} else {
    // nếu chưa có thì thêm dòng mới
    $stmt3 = $conn->prepare("
        INSERT INTO gio_hang (nguoi_dung_id, san_pham_id, size, mau, so_luong) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt3->bind_param("iissi", $userId, $prodId, $size, $mau, $qty);
    $stmt3->execute();
}

// cập nhật số lượng giỏ hàng
$count = $conn->query("SELECT SUM(so_luong) AS cnt FROM gio_hang WHERE nguoi_dung_id=$userId")
              ->fetch_assoc()['cnt'];

echo json_encode(['status' => 1, 'msg' => 'Đã thêm vào giỏ', 'count' => $count]);

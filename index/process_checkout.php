<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user']['id'];

// Lấy giỏ hàng trực tiếp từ DB
$sql = "SELECT gh.san_pham_id, gh.so_luong, sp.gia FROM gio_hang gh JOIN san_pham sp ON gh.san_pham_id=sp.id WHERE gh.nguoi_dung_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Giỏ hàng trống!";
    exit;
}

$totalAmount = 0;
$cartItems = [];

while ($row = $result->fetch_assoc()) {
    $thanhTien = $row['gia'] * $row['so_luong'];
    $totalAmount += $thanhTien;
    $cartItems[] = [
        'san_pham_id' => $row['san_pham_id'],
        'so_luong' => $row['so_luong'],
        'gia' => $row['gia'],
        'thanh_tien' => $thanhTien
    ];
}

// Thêm đơn mới
$status = 'Chờ xử lý';
$stmtOrder = $conn->prepare("INSERT INTO don_hang (nguoi_dung_id, tong_tien, trang_thai, ngay_dat) VALUES (?, ?, ?, NOW())");
$stmtOrder->bind_param("ids", $userId, $totalAmount, $status);
$stmtOrder->execute();
$orderId = $stmtOrder->insert_id;

// Thêm chi tiết đơn
$stmtDetail = $conn->prepare("INSERT INTO don_hang_chi_tiet (don_hang_id, san_pham_id, so_luong, gia, thanh_tien) VALUES (?, ?, ?, ?, ?)");
foreach ($cartItems as $item) {
    $stmtDetail->bind_param("iiidd", $orderId, $item['san_pham_id'], $item['so_luong'], $item['gia'], $item['thanh_tien']);
    $stmtDetail->execute();
}

// Xóa giỏ hàng
$conn->query("DELETE FROM gio_hang WHERE nguoi_dung_id=$userId");

// Quay về danh sách đơn hàng
header("Location: don_hang.php");
exit;

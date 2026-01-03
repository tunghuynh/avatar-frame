<?php
// File: delete_frame.php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: tunghuynh.net"); // Cho phép tất cả các nguồn (origin) truy cập

require_once('../../connection/connection.php');
// Kiểm tra kết nối
if ($connect->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]));
}

// Lấy dữ liệu từ request
$data = json_decode(file_get_contents('php://input'), true);

// Kiểm tra dữ liệu đầu vào
if (!isset($data['uuid']) || !isset($data['password'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
    exit;
}

$uuid = trim($data['uuid']);
$password = trim($data['password']);

// Kiểm tra UUID và password
if (empty($uuid) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'UUID and password cannot be empty'
    ]);
    exit;
}

// Mã hóa password để so sánh
$hashedPassword = md5($password);

// Lấy thông tin frame từ database
$stmt = $connect->prepare("SELECT * FROM avatar_frames WHERE uuid = ?");
$stmt->bind_param('s', $uuid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Frame not found'
    ]);
    $stmt->close();
    $connect->close();
    exit;
}

$frame = $result->fetch_assoc();
$stmt->close();

// Kiểm tra mật khẩu
if ($frame['pass_delete'] !== $hashedPassword) {
    echo json_encode([
        'success' => false,
        'message' => 'Incorrect password'
    ]);
    $connect->close();
    exit;
}

// Xóa frame khỏi database
$deleteStmt = $connect->prepare("DELETE FROM avatar_frames WHERE uuid = ?");
$deleteStmt->bind_param('s', $uuid);
$success = $deleteStmt->execute();
$deleteStmt->close();

if ($success) {
    
    $deleteHisStmt = $connect->prepare("DELETE FROM avatar_history WHERE uuid = ?");
    $deleteHisStmt->bind_param('s', $uuid);
    $deleteHisStmt->execute();
    $deleteHisStmt->close();
    
    // Xóa file ảnh nếu tồn tại
    if (file_exists($frame['image']) && is_file($frame['image'])) {
        unlink($frame['image']);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Frame deleted successfully'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete frame'
    ]);
}

$connect->close();
?>
<?php
// save_history.php

header('Content-Type: application/json');

// 1. Đọc và decode JSON body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data) || empty($data['uuid'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid payload']);
    exit;
}

// 2. Lấy giá trị, với một số sanitize cơ bản
$uuid       = preg_match('/^[a-f0-9]{32}$/', $data['uuid']) ? $data['uuid'] : null;
$ts         = $data['timestamp'] ?? '';
$ip         = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent  = $data['userAgent'] ?? '';
$latitude   = isset($data['lat']) ? floatval($data['lat']) : null;
$longitude  = isset($data['lng']) ? floatval($data['lng']) : null;

if (!$uuid) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid UUID']);
    exit;
}

// 3. Chuyển timestamp ISO → DATETIME MySQL
try {
    $dt = new DateTime($ts);
    $eventTime = $dt->format('Y-m-d H:i:s');
} catch (Exception $e) {
    $eventTime = date('Y-m-d H:i:s');
}

// 4. Kết nối MySQL (mysqli)
require_once('../../connection/connection.php');

if ($connect->connect_error) {
    die("Kết nối thất bại: " . $connect->connect_error);
}

// 6. Insert record
$insertSql = "
  INSERT INTO avatar_history
    (uuid, event_time, ip, user_agent, latitude, longitude)
  VALUES (?, ?, ?, ?, ?, ?)
";
if ($stmt = $connect->prepare($insertSql)) {
    $stmt->bind_param(
      'ssssdd',
      $uuid,
      $eventTime,
      $ip,
      $userAgent,
      $latitude,
      $longitude
    );
    if (!$stmt->execute()) {
        error_log('History insert error: ' . $stmt->error);
    }
    $stmt->close();
} else {
    error_log('History prepare error: ' . $connect->error);
}

$connect->close();

// 7. Trả về luôn success
echo json_encode(['success' => true]);

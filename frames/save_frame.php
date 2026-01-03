<?php

header("Access-Control-Allow-Origin: tunghuynh.net"); // Cho phép tất cả các nguồn (origin) truy cập

require_once('../../connection/connection.php');
// Kiểm tra kết nối
if ($connect->connect_error) {
    die("Kết nối thất bại: " . $connect->connect_error);
}

$recaptcha = $_POST['g-recaptcha-response'] ?? '';
if (!$recaptcha) {
    header('Content-Type: application/json', true, 400);
    echo json_encode([
      'success' => false,
      'errors'  => ['recaptcha' => 'Please verify the reCAPTCHA.']
    ]);
    exit;
}

// Gọi Google verify API
$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
$response = file_get_contents(
  $verifyUrl
  . '?secret=' . urlencode('***')
  . '&response=' . urlencode($recaptcha)
  . '&remoteip=' . $_SERVER['REMOTE_ADDR']
);
$respData = json_decode($response, true);
if (empty($respData['success'])) {
    header('Content-Type: application/json', true, 400);
    echo json_encode([
      'success' => false,
      'errors'  => ['recaptcha' => 'reCAPTCHA verification failed.']
    ]);
    exit;
}


require_once('helper.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') die("Invalid request.");

$title = trim($_POST['title']);
$description = trim($_POST['description']);
$author = trim($_POST['author']);
$password = trim($_POST['password'] ?? ''); 
$rePassword = trim($_POST['re-password'] ?? ''); 
$uuid = bin2hex(random_bytes(16));
$timestamp = time();
$expireDate = strtotime('+30 days', $timestamp);

$errors = [];
$resp = [];
$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$author = trim($_POST['author'] ?? '');

// 1. Tiêu đề
if ($title === '') {
    $errors['title'] = 'Title must not be empty.';
} elseif (mb_strlen($title) > 100) {
    $errors['title'] = 'Title must not exceed 100 characters.';
}

// 2. Mô tả
if ($description === '') {
    $errors['description'] = 'Description must not be empty.';
} elseif (mb_strlen($description) > 255) {
    $errors['description'] = 'Description must not exceed 255 characters.';
}

if ($author === '') {
    $errors['author'] = 'Author must not be empty.';
} elseif (mb_strlen($author) > 100) {
    $errors['author'] = 'Author must not exceed 100 characters.';
}
if ($password !== $rePassword) {
    $errors['password'] = 'Passwords do not match.';
}
/*
try {
    $check = checkViolation($title . ' ' . $description . ' ' . $author);
    if ($check != 'false'){
        $errors['violation'] = $check;
    }
} catch (Exception $e) {
    $errors['violation'] = $e->getMessage();
}
*/
if (!empty($errors)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}


if (!isset($_FILES['frame_image']) || $_FILES['frame_image']['error'] !== 0) {
    die("Lỗi upload ảnh khung.");
}

$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$extension = pathinfo($_FILES['frame_image']['name'], PATHINFO_EXTENSION);
$filename = $uuid . '.' . strtolower($extension);
$targetPath = $uploadDir . $filename;

move_uploaded_file($_FILES['frame_image']['tmp_name'], $targetPath);

// $dataFile = 'data/frames.json';
// if (!file_exists('data')) mkdir('data');

// $frames = file_exists($dataFile) ? json_decode(file_get_contents($dataFile), true) : [];

// $frames[$uuid] = [
//     'title' => $title,
//     'description' => $description,
//     'author' => $author,
//     'created_at' => $timestamp,
//     'image' => $targetPath
// ];

// file_put_contents($dataFile, json_encode($frames, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$ip         = $_SERVER['REMOTE_ADDR'] ?? '';

$insertSql = "
    INSERT INTO avatar_frames (uuid, title, description, author, created_at, image, ip, expire_date, pass_delete)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        title       = VALUES(title),
        description = VALUES(description),
        author      = VALUES(author),
        image       = VALUES(image),
        expire_date       = VALUES(expire_date),
        ip       = VALUES(ip),
        pass_delete = VALUES(pass_delete)
";
$stmt = $connect->prepare($insertSql);
$stmt->bind_param(
    'sssssssss',
    $uuid,
    $title,
    $description,
    $author,
    $timestamp,
    $targetPath,
    $ip,
    $expireDate,
    md5($password)
);
$stmt->execute();
$stmt->close();

// 4) Close connection
$connect->close();


header('Content-Type: application/json');
echo json_encode(['success' => true, 'uuid' => $uuid]);
exit;
?>

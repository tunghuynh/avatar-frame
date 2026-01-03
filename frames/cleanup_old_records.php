<?php

// 3. Kết nối MySQL bằng mysqli
require_once('../../connection/connection.php');
if ($connect->connect_error) {
    die("Kết nối thất bại: " . $connect->connect_error);
}

// 4. Tìm các frame cũ để xoá
$sql = "SELECT uuid, image FROM avatar_frames WHERE expire_date < ?";
$stmt = $connect->prepare($sql);
$stmt->bind_param('s', time());
$stmt->execute();
$result = $stmt->get_result();

$toDelete = [];
while ($row = $result->fetch_assoc()) {
    $toDelete[] = $row;
}
$stmt->close();

// 5. Xoá file upload tương ứng
foreach ($toDelete as $frame) {
    $path = 'uploads/' . basename($frame['image']);
    if (is_file($path)) {
        if (!@unlink($path)) {
            error_log("Failed to unlink file: {$path}");
        }
    }
}


$histSql = "DELETE FROM avatar_history WHERE uuid in (SELECT uuid FROM avatar_frames WHERE expire_date < ?)";
$histStmt = $connect->prepare($histSql);
$histStmt->bind_param('s', time());
$histStmt->execute();
$histStmt->close();

// 6. Xoá record khỏi DB
$deleteSql = "DELETE FROM avatar_frames WHERE expire_date < ?";
$delStmt   = $connect->prepare($deleteSql);
$delStmt->bind_param('s', time());
if (!$delStmt->execute()) {
    error_log("Failed to delete old frames: " . $delStmt->error);
}
$delStmt->close();

$connect->close();

// 8. In kết quả ra STDOUT để cron log có thể đọc
echo "Cleanup complete. Removed " . count($toDelete) . " frames expired.\n";
exit(0);

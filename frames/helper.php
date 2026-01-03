<?php
/**
 * Gọi Google Gemini 2.0 Flash qua generateContent để kiểm tra vi phạm.
 *
 * @param string $text Chuỗi cần kiểm tra.
 * @return string      Lý do vi phạm ngắn (<15 từ) hoặc 'false' nếu không vi phạm.
 * @throws Exception   Nếu API call gặp lỗi.
 */
function checkViolation(string $text): string {
    $apiKey = '***';
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key='
         . urlencode($apiKey);

    // Prompt mới
    $prompt = <<<EOD
Bạn là một bộ lọc ngôn từ. Nếu đoạn văn bản sau vi phạm nguyên tắc văn bản, thì chỉ trả về lý do vi phạm ngắn gọn dưới 15 từ. Ngược lại chỉ trả về đúng một từ "false". Không kèm giải thích nào khác.
Vi phạm nguyên tắc văn bản nếu gặp 1 trong các trường hợp: chứa từ ngữ tục tĩu, bậy bạ; từ ngữ không có ý nghĩa; vi phạm về tín ngưỡng tôn giáo; vi phạm các ngôn từ về thuần phong mỹ tục.
Văn bản cần kiểm tra:
"$text"
EOD;

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt]
                ]
            ]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 15,
    ]);

    $resp = curl_exec($ch);
    if ($err = curl_error($ch)) {
        curl_close($ch);
        throw new Exception("cURL error: $err");
    }
    curl_close($ch);

    $data = json_decode($resp, true);
    if (
        !isset($data['candidates'][0]['content']['parts'][0]['text'])
    ) {
        throw new Exception("Invalid API response: $resp");
    }
    // Lấy output
    $output = trim($data['candidates'][0]['content']['parts'][0]['text']);
    return $output;
}

function fetch_history(mysqli $conn, string $uuid, int $days = 7): array {
    $cutoff = date('Y-m-d', strtotime("-" . ($days-1) . " days"));
    $sql = "
      SELECT
        DATE(event_time) AS dt,
        COUNT(*) AS cnt
      FROM avatar_history
      WHERE uuid = ?
        AND DATE(event_time) >= ?
      GROUP BY dt
      ORDER BY dt ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $uuid, $cutoff);
    $stmt->execute();
    $res = $stmt->get_result();
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $out[$d] = 0;
    }
    while ($row = $res->fetch_assoc()) {
        $out[$row['dt']] = (int)$row['cnt'];
    }
    $stmt->close();
    return array_map(
        fn($d, $c) => ['date' => $d, 'count' => $c],
        array_keys($out),
        $out
    );
}

// Helper: tổng số uses
function fetch_history_count(mysqli $conn, string $uuid): int {
    $sql = "SELECT COUNT(*) AS total FROM avatar_history WHERE uuid = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $uuid);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return (int)$row['total'];
}

?>

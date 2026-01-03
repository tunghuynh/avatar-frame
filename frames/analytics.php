<?php
// file: avatar-analytics.php

// Database connection
require_once('../../connection/connection.php');

// Check connection
if ($connect->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $connect->connect_error]));
}

// Get UUID from request
$uuid = isset($_GET['uuid']) ? $_GET['uuid'] : '';
if (empty($uuid)) {
    die(json_encode(['error' => 'UUID is required']));
}

// Get date range parameters
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$timeUnit = isset($_GET['time_unit']) ? $_GET['time_unit'] : 'day';

// Format for time grouping based on selected unit
$timeFormat = '';
switch ($timeUnit) {
    case 'hour':
        $timeFormat = '%Y-%m-%d %H:00:00';
        break;
    case 'day':
        $timeFormat = '%Y-%m-%d';
        break;
    case 'week':
        $timeFormat = '%Y-%u'; // Year and week number
        break;
    case 'month':
        $timeFormat = '%Y-%m';
        break;
    default:
        $timeFormat = '%Y-%m-%d';
}

// Prepare and execute query for timeline data
$timelineQuery = "
    SELECT 
        DATE_FORMAT(event_time, ?) as time_period,
        COUNT(*) as usage_count
    FROM 
        avatar_history
    WHERE 
        uuid = ? AND
        event_time BETWEEN ? AND ?
    GROUP BY 
        time_period
    ORDER BY 
        time_period ASC
";

$stmt = $connect->prepare($timelineQuery);
$stmt->bind_param("ssss", $timeFormat, $uuid, $startDate, $endDate);
$stmt->execute();
$timelineResult = $stmt->get_result();

$timelineData = [];
while ($row = $timelineResult->fetch_assoc()) {
    $timelineData[] = [
        'period' => $row['time_period'],
        'count' => (int)$row['usage_count']
    ];
}

// Query for map data
$mapQuery = "
    SELECT 
        event_time,
        latitude,
        longitude
    FROM 
        avatar_history
    WHERE 
        uuid = ? AND
        event_time BETWEEN ? AND ? AND
        latitude IS NOT NULL AND
        longitude IS NOT NULL
    ORDER BY
        event_time ASC
";

$stmt = $connect->prepare($mapQuery);
$stmt->bind_param("sss", $uuid, $startDate, $endDate);
$stmt->execute();
$mapResult = $stmt->get_result();

$mapData = [];
while ($row = $mapResult->fetch_assoc()) {
    $mapData[] = [
        'event_time' => $row['event_time'],
        'latitude' => (float)$row['latitude'],
        'longitude' => (float)$row['longitude']
    ];
}

// Calculate statistics
$statsQuery = "
    SELECT 
        COUNT(*) as total_sessions,
        COUNT(DISTINCT CONCAT(ROUND(latitude, 4), ',', ROUND(longitude, 4))) as unique_locations,
        COUNT(*) / DATEDIFF(?, ?) as avg_per_day
    FROM 
        avatar_history
    WHERE 
        uuid = ? AND
        event_time BETWEEN ? AND ?
";

$stmt = $connect->prepare($statsQuery);
$stmt->bind_param("sssss", $endDate, $startDate, $uuid, $startDate, $endDate);
$stmt->execute();
$statsResult = $stmt->get_result();
$stats = $statsResult->fetch_assoc();

// Determine activity level
$avgPerDay = (float)$stats['avg_per_day'];
$activityLevel = 'Low';
if ($avgPerDay >= 3) {
    $activityLevel = 'High';
} elseif ($avgPerDay >= 1) {
    $activityLevel = 'Moderate';
}

$stats['activity_level'] = $activityLevel;

// Prepare final response
$response = [
    'timeline' => $timelineData,
    'map_data' => $mapData,
    'stats' => $stats,
    'time_unit' => $timeUnit,
    'date_range' => [
        'start' => $startDate,
        'end' => $endDate
    ]
];

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);

// Close connection
$stmt->close();
$connect->close();
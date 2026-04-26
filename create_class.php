<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(["error" => "Invalid JSON received"]);
    exit;
}

// List of required fields
$required = ['class_name', 'class_code', 'schedule', 'time_slot', 'start_time', 'late_threshold', 'created_by', 'total_sessions'];
foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
        echo json_encode(["error" => "Missing required field: $field"]);
        exit;
    }
}

$class_name = trim($data['class_name']);
$class_code = trim($data['class_code']);
$schedule = trim($data['schedule']);
$time_slot = trim($data['time_slot']);
$start_time = $data['start_time'];
$late_threshold = (int)$data['late_threshold'];
$created_by = (int)$data['created_by'];
$total_sessions = (int)$data['total_sessions'];

// Additional validations
if ($total_sessions <= 0) {
    echo json_encode(["error" => "Total sessions must be greater than 0"]);
    exit;
}
if ($late_threshold < 0) {
    echo json_encode(["error" => "Late threshold cannot be negative"]);
    exit;
}
if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $start_time)) {
    echo json_encode(["error" => "Start time must be in 24-hour format HH:MM"]);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO classes (class_name, class_code, schedule, time_slot, start_time, late_threshold, created_by, total_sessions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$class_name, $class_code, $schedule, $time_slot, $start_time, $late_threshold, $created_by, $total_sessions]);
    echo json_encode(["success" => true, "class_id" => $pdo->lastInsertId()]);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
?>
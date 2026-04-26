<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$class_id = $_GET['class_id'] ?? 0;
if (!$class_id) {
    echo json_encode(['present' => 0, 'late' => 0]);
    exit;
}

$today = date('Y-m-d');

// Count present and late only for students (role='student')
$sql = "
    SELECT 
        SUM(CASE WHEN ar.is_late = 0 THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN ar.is_late = 1 THEN 1 ELSE 0 END) as late
    FROM attendance_records ar
    JOIN users u ON ar.student_id = u.id
    WHERE ar.class_id = ? AND ar.date = ? AND u.role = 'student'
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$class_id, $today]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'present' => (int)($result['present'] ?? 0),
    'late' => (int)($result['late'] ?? 0)
]);
?>
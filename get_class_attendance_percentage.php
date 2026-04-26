<?php
require_once 'config.php';
header('Content-Type: application/json');
$class_id = $_GET['class_id'] ?? 0;
if (!$class_id) {
    echo json_encode(["error" => "Class ID required"]);
    exit;
}
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN is_late = 0 THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as late
    FROM attendance_records
    WHERE class_id = ?
");
$stmt->execute([$class_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$present = (int)$row['present'];
$late = (int)$row['late'];
$totalScans = $present + $late;
$weightedPoints = $present * 1 + $late * 0.5;
$percentage = $totalScans > 0 ? round(($weightedPoints / $totalScans) * 100) : 0;
echo json_encode(["percentage" => $percentage]);
?>
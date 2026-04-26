<?php
require_once 'config.php';
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$class_id = $_GET['class_id'] ?? 0;
if (!$class_id) {
    echo json_encode(["error" => "Class ID required"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.student_id, ar.date, ar.is_late
    FROM attendance_records ar
    JOIN users u ON ar.student_id = u.id
    WHERE ar.class_id = ?
    ORDER BY u.full_name, ar.date DESC
");
$stmt->execute([$class_id]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($records);
?>
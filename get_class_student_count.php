<?php
require_once 'config.php';
header('Content-Type: application/json');
$class_id = $_GET['class_id'] ?? 0;
if (!$class_id) {
    echo json_encode(["error" => "Class ID required"]);
    exit;
}
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) as count FROM attendance_records WHERE class_id = ?");
$stmt->execute([$class_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode(["count" => (int)$row['count']]);
?>
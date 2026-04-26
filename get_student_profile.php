<?php
require_once 'config.php';
$student_id = $_GET['student_id'] ?? 0;
if (!$student_id) {
    echo json_encode(["error" => "Student ID required"]);
    exit;
}
$stmt = $pdo->prepare("SELECT id, email, full_name, student_id as studentId, phone, address, enrollment_date FROM users WHERE id = ?");
$stmt->execute([$student_id]);
$profile = $stmt->fetch();
echo json_encode($profile ?: ["error" => "Not found"]);
?>
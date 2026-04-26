<?php
require_once 'config.php';
$student_id = $_GET['student_id'] ?? 0;
if (!$student_id) {
    echo json_encode(["error" => "Student ID required"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        ar.*, 
        c.class_name,
        u2.full_name as faculty_name
    FROM attendance_records ar
    JOIN classes c ON ar.class_id = c.id
    JOIN users u2 ON c.created_by = u2.id
    WHERE ar.student_id = ?
    ORDER BY ar.date DESC, ar.timestamp DESC
");
$stmt->execute([$student_id]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($records);
?>
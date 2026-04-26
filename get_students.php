<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$faculty_id = $_GET['faculty_id'] ?? 0;

if ($faculty_id > 0) {
    // Students enrolled in classes created by this faculty
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.* 
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        JOIN classes c ON e.class_id = c.id
        WHERE c.created_by = ? AND u.role = 'student'
    ");
    $stmt->execute([$faculty_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fallback: all students (for other uses)
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'student'");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($students);
?>
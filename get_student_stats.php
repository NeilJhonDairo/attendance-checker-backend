<?php
require_once 'config.php';

$student_id = $_GET['student_id'] ?? 0;
if (!$student_id) {
    echo json_encode(["error" => "Student ID required"]);
    exit;
}

// First try enrollments
$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM enrollments WHERE student_id = ?");
$stmt->execute([$student_id]);
$enrolled = $stmt->fetch(PDO::FETCH_ASSOC);
$active_classes = $enrolled['cnt'] ?? 0;

// If no enrollments, fallback to attendance_records (distinct classes)
if ($active_classes == 0) {
    $stmt2 = $pdo->prepare("SELECT COUNT(DISTINCT class_id) as cnt FROM attendance_records WHERE student_id = ?");
    $stmt2->execute([$student_id]);
    $fallback = $stmt2->fetch(PDO::FETCH_ASSOC);
    $active_classes = $fallback['cnt'] ?? 0;
}

// Attendance percentage (still from attendance_records)
$stmt3 = $pdo->prepare("
    SELECT COUNT(*) as total_present,
           SUM(is_late) as total_late
    FROM attendance_records
    WHERE student_id = ?
");
$stmt3->execute([$student_id]);
$attendance = $stmt3->fetch(PDO::FETCH_ASSOC);

$total_present = $attendance['total_present'] ?? 0;
$total_late = $attendance['total_late'] ?? 0;
$total_points = ($total_present - $total_late) * 1 + $total_late * 0.5;
$percentage = $total_present > 0 ? round(($total_points / $total_present) * 100) : 0;

echo json_encode([
    "active_classes" => (int)$active_classes,
    "attendance_percentage" => $percentage
]);
?>
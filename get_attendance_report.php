<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

error_reporting(0);
ini_set('display_errors', 0);

try {
    $class_id = $_GET['class_id'] ?? 0;
    if (!$class_id) {
        echo json_encode([]);
        exit;
    }

    // Get total sessions
    $totalSessions = 0;
    $stmt = $pdo->prepare("SELECT total_sessions FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['total_sessions'] > 0) {
        $totalSessions = (int)$row['total_sessions'];
    } else {
        $dateStmt = $pdo->prepare("SELECT COUNT(DISTINCT date) as total_days FROM attendance_records WHERE class_id = ?");
        $dateStmt->execute([$class_id]);
        $dateRow = $dateStmt->fetch(PDO::FETCH_ASSOC);
        $totalSessions = $dateRow ? (int)$dateRow['total_days'] : 0;
    }

    // Only students (role = 'student') and enrolled in this class
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.full_name,
            u.student_id,
            COUNT(ar.id) as present_days,
            COALESCE(SUM(ar.is_late), 0) as late_count,
            MAX(ar.timestamp) as last_scan_date
        FROM enrollments e
        INNER JOIN users u ON e.student_id = u.id AND u.role = 'student'
        LEFT JOIN attendance_records ar ON ar.student_id = u.id AND ar.class_id = e.class_id
        WHERE e.class_id = ?
        GROUP BY u.id
        ORDER BY u.full_name
    ");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($students as &$student) {
        $student['total_sessions'] = $totalSessions;
    }

    echo json_encode($students);

} catch (Exception $e) {
    echo json_encode([]);
}
?>
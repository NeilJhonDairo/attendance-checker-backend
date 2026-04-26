<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once 'config.php';

$studentId = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if (!$studentId) {
    echo json_encode(['success' => false, 'message' => 'Student ID required', 'classes' => []]);
    exit;
}

// Kuhaon ang tanang klase nga gi-enroll sa estudyante
$sql = "SELECT 
            c.id, 
            c.class_name, 
            c.class_code, 
            c.schedule, 
            c.time_slot,
            u.full_name as faculty_name
        FROM enrollments e
        INNER JOIN classes c ON e.class_id = c.id
        LEFT JOIN users u ON c.created_by = u.id
        WHERE e.student_id = ?
        ORDER BY c.class_name";

$stmt = $pdo->prepare($sql);
$stmt->execute([$studentId]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kuhaon ang student count per class (pila ka estudyante ang naka-enroll)
foreach ($classes as &$class) {
    $countSql = "SELECT COUNT(*) as student_count FROM enrollments WHERE class_id = ?";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([$class['id']]);
    $count = $countStmt->fetch(PDO::FETCH_ASSOC);
    $class['student_count'] = $count['student_count'] ?? 0;
}

echo json_encode(['success' => true, 'classes' => $classes]);
?>
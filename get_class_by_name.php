<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$class_name = $_GET['class_name'] ?? '';
if (empty($class_name)) {
    echo json_encode(['success' => false, 'message' => 'Class name required']);
    exit;
}

// Case-insensitive search
$stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE LOWER(class_name) = LOWER(?) LIMIT 1");
$stmt->execute([$class_name]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if ($class) {
    echo json_encode(['success' => true, 'class_id' => $class['id'], 'class_name' => $class['class_name']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Class not found']);
}
?>
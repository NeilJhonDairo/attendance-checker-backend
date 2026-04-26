<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$class_id = $data['class_id'] ?? 0;

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Class ID required']);
    exit;
}

$stmt = $pdo->prepare("UPDATE classes SET is_archived = 1 WHERE id = ?");
if ($stmt->execute([$class_id])) {
    echo json_encode(['success' => true, 'message' => 'Class archived']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to archive']);
}
?>
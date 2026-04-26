<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$faculty_id = $_GET['faculty_id'] ?? 0;
if (!$faculty_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM classes WHERE created_by = ? AND is_archived = 1");
$stmt->execute([$faculty_id]);
echo json_encode($stmt->fetchAll());
?>
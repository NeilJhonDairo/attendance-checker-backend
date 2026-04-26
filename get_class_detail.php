<?php
require_once 'config.php';
header('Content-Type: application/json');
$id = $_GET['id'] ?? 0;
if (!$id) {
    echo json_encode(["error" => "Class ID required"]);
    exit;
}
$stmt = $pdo->prepare("SELECT *, total_sessions FROM classes WHERE id = ?");
$stmt->execute([$id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode($class ?: ["error" => "Not found"]);
?>
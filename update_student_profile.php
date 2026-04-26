<?php
require_once 'config.php';
$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data['student_id']) || !isset($data['full_name'])) {
    echo json_encode(["error" => "Missing data"]);
    exit;
}
$stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
$stmt->execute([$data['full_name'], $data['phone'] ?? '', $data['address'] ?? '', $data['student_id']]);
echo json_encode(["success" => true]);
?>
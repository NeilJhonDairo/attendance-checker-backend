<?php
require_once 'config.php';
$faculty_id = $_GET['faculty_id'] ?? 0;
if (!$faculty_id) {
    echo json_encode(["error" => "Faculty ID required"]);
    exit;
}
$stmt = $pdo->prepare("SELECT id, email, full_name, faculty_id, office_location, department FROM users WHERE id = ? AND role = 'faculty'");
$stmt->execute([$faculty_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if ($profile) {
    // Add empty phone to match frontend expectation (optional)
    $profile['phone'] = '';
    echo json_encode($profile);
} else {
    echo json_encode(["error" => "Not found"]);
}
?>
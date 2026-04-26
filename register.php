<?php
require_once 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents("php://input"), true);
$full_name = $data['fullName'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$role = $data['role'] ?? 'student'; // 'student' or 'faculty'
$class_id = $data['class_id'] ?? 0;  // for students only

if (!$full_name || !$email || !$password) {
    echo json_encode(["error" => "Missing required fields"]);
    exit;
}

// Email domain validation
if ($role === 'faculty' && !str_ends_with($email, '@liceo.edu.ph')) {
    echo json_encode(["error" => "Faculty must use @liceo.edu.ph email"]);
    exit;
}
if ($role === 'student' && !str_ends_with($email, '@liceo.edu.ph')) {
    echo json_encode(["error" => "Only @liceo.edu.ph emails allowed"]);
    exit;
}

// Check existing email
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(["error" => "Email already registered"]);
    exit;
}

$hashed = password_hash($password, PASSWORD_DEFAULT);
$student_id = ($role === 'student') ? 'S' . rand(50, 100) : null;

// Insert user
$stmt = $pdo->prepare("INSERT INTO users (email, password, full_name, student_id, role) VALUES (?, ?, ?, ?, ?)");
if ($stmt->execute([$email, $hashed, $full_name, $student_id, $role])) {
    $userId = $pdo->lastInsertId();
    
    // Auto-enroll for students (if class_id provided)
    if ($role === 'student' && $class_id > 0) {
        $checkEnroll = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
        $checkEnroll->execute([$userId, $class_id]);
        if (!$checkEnroll->fetch()) {
            $enrollStmt = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
            $enrollStmt->execute([$userId, $class_id]);
        }
    }
    
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["error" => "Database insert failed"]);
}
?>
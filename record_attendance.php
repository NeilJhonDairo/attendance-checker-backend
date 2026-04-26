<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/attendance_error.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
file_put_contents(__DIR__ . '/attendance_debug.log', date('Y-m-d H:i:s') . " - DATA: " . print_r($data, true) . "\n", FILE_APPEND);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

$studentId = $data['student_id'] ?? 0;
$classId = $data['class_id'] ?? 0;
$scanTime = $data['scan_time'] ?? date('Y-m-d H:i:s');
// ✅ FIX: Use server date for the 'date' column (not frontend date)
$scanDate = date('Y-m-d');
$qrStartTime = $data['qr_start_time'] ?? null;
$qrThreshold = $data['qr_threshold'] ?? null;

if (!$studentId || !$classId) {
    echo json_encode(['success' => false, 'message' => 'Student ID and Class ID required']);
    exit;
}

try {
    // Auto-enroll
    $checkEnroll = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
    $checkEnroll->execute([$studentId, $classId]);
    if (!$checkEnroll->fetch()) {
        $enrollStmt = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
        $enrollStmt->execute([$studentId, $classId]);
        file_put_contents(__DIR__ . '/attendance_debug.log', "Auto-enrolled student $studentId to class $classId\n", FILE_APPEND);
    }
    
    // Get class schedule
    $classStmt = $pdo->prepare("SELECT start_time, late_threshold FROM classes WHERE id = ?");
    $classStmt->execute([$classId]);
    $class = $classStmt->fetch(PDO::FETCH_ASSOC);
    
    $startTime = $qrStartTime ?? ($class['start_time'] ?? null);
    $thresholdMinutes = $qrThreshold ?? ($class['late_threshold'] ?? 15);
    
    if (!$startTime) {
        $isLate = 0;
    } else {
        $lateThresholdTime = date('H:i:s', strtotime($startTime . ' + ' . $thresholdMinutes . ' minutes'));
        $scanTimeOnly = date('H:i:s', strtotime($scanTime));
        $isLate = ($scanTimeOnly > $lateThresholdTime) ? 1 : 0;
    }
    
    // Check duplicate
    $checkSql = "SELECT id FROM attendance_records WHERE student_id = ? AND class_id = ? AND date = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$studentId, $classId, $scanDate]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Attendance already recorded for today']);
        exit;
    }
    
    // Insert attendance (timestamp = NOW(), date = server date)
    $insertSql = "INSERT INTO attendance_records (student_id, class_id, date, is_late, timestamp) VALUES (?, ?, ?, ?, NOW())";
    $insertStmt = $pdo->prepare($insertSql);
    $result = $insertStmt->execute([$studentId, $classId, $scanDate, $isLate]);
    
    if (!$result) {
        $error = $insertStmt->errorInfo();
        file_put_contents(__DIR__ . '/attendance_debug.log', "Insert failed: " . print_r($error, true) . "\n", FILE_APPEND);
        echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $error[2]]);
        exit;
    }
    
    file_put_contents(__DIR__ . '/attendance_debug.log', "Inserted successfully: student=$studentId, class=$classId, date=$scanDate, is_late=$isLate\n", FILE_APPEND);
    
    echo json_encode([
        'success' => true,
        'message' => $isLate ? 'Marked as LATE' : 'Marked as PRESENT',
        'is_late' => $isLate
    ]);
    
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/attendance_debug.log', "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
<?php
include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = json_decode(file_get_contents('php://input'), true);

try {
    $stmt = $pdo->prepare("INSERT INTO tbl_exams (exam_name, duration_minutes, attempt_setting) VALUES (?, ?, ?)");
    $stmt->execute([$data['name'], $data['duration'], $data['attempt']]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
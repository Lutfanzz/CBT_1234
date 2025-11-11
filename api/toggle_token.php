<?php
// api/toggle_token.php

include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = json_decode(file_get_contents('php://input'), true);

// [PERBAIKAN] Paksa token_id menjadi Angka (integer)
$token_id = (int)($data['token_id'] ?? null);
$new_status = (int)($data['new_status'] ?? null); // 0 atau 1

if (empty($token_id) || $new_status === null) {
    die(json_encode(['success' => false, 'message' => 'Data tidak lengkap.']));
}

try {
    $stmt = $pdo->prepare("UPDATE tbl_tokens SET is_active = ? WHERE id = ?");
    $stmt->execute([$new_status, $token_id]);
    
    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
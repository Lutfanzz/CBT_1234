<?php
// api/delete_token.php

include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = json_decode(file_get_contents('php://input'), true);

// [PERBAIKAN] Paksa token_id menjadi Angka (integer)
$token_id = (int)($data['token_id'] ?? null);

if (empty($token_id)) {
    die(json_encode(['success' => false, 'message' => 'Data tidak lengkap.']));
}

try {
    $stmt = $pdo->prepare("DELETE FROM tbl_tokens WHERE id = ?");
    $stmt->execute([$token_id]);
    
    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
<?php
// api/delete_user.php

include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = json_decode(file_get_contents('php://input'), true);

// Paksa user_id menjadi Angka (integer)
$user_id = (int)($data['user_id'] ?? null);

if (empty($user_id)) {
    die(json_encode(['success' => false, 'message' => 'Data tidak lengkap.']));
}

try {
    // Kita tambahkan "AND role = 'participant'" untuk mencegah admin menghapus admin lain
    $stmt = $pdo->prepare("DELETE FROM tbl_users WHERE id = ? AND role = 'participant'");
    $stmt->execute([$user_id]);
    
    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
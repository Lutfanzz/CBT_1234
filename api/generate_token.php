<?php
// api/generate_token.php

include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = json_decode(file_get_contents('php://input'), true);

// --- [PERBAIKAN DIMULAI DI SINI] ---

// 1. Ambil data mentah
$raw_exam_id = $data['exam_id'] ?? null;
$raw_token_code = $data['token_code'] ?? null;

// 2. Bersihkan dan ubah tipe data
$exam_id = (int)$raw_exam_id; // [FIX UTAMA] Paksa exam_id menjadi Angka (Integer)
$token_code = trim($raw_token_code);
$token_code = strtoupper($token_code);

if (empty($exam_id) || empty($token_code)) {
     die(json_encode(['success' => false, 'message' => 'ID Ujian dan Token tidak boleh kosong.']));
}
// --- [PERBAIKAN SELESAI] ---

try {
    $stmt = $pdo->prepare("
        INSERT INTO tbl_tokens (exam_id, token_code, is_active) 
        VALUES (?, ?, 1)
    ");
    
    // Kirim data yang sudah bersih dan tipe datanya benar
    $stmt->execute([$exam_id, $token_code]);
    
    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
         echo json_encode(['success' => false, 'message' => 'Token sudah ada. Coba kode lain.']);
    } else {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
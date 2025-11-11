<?php
// api/delete_question.php
header('Content-Type: application/json; charset=utf-8');
ob_start();
session_start();

try {
    include '../config/database.php';

    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $question_id = isset($data['question_id']) ? (int)$data['question_id'] : 0;
    if (!$question_id) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Question ID tidak valid.']);
        exit;
    }

    // Hapus opsi terkait terlebih dahulu (jika tidak ada FK cascade)
    $pdo->beginTransaction();

    // Jika DB sudah memiliki ON DELETE CASCADE antara tbl_questions -> tbl_options, baris ini aman jika dihapus.
    $stmt_o = $pdo->prepare("DELETE FROM tbl_options WHERE question_id = ?");
    $stmt_o->execute([$question_id]);

    // Hapus soal
    $stmt_q = $pdo->prepare("DELETE FROM tbl_questions WHERE id = ?");
    $stmt_q->execute([$question_id]);

    $pdo->commit();

    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Soal berhasil dihapus.']);
    exit;

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

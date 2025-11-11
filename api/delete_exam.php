<?php
// api/delete_exam.php
// Hapus ujian beserta data terkait (soal, opsi, token, submissions) secara atomik.
header('Content-Type: application/json; charset=utf-8');
ob_start();
session_start();

try {
    $dbPath = __DIR__ . '/../config/database.php';
    if (!file_exists($dbPath)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Server config error: database.php tidak ditemukan.']);
        exit;
    }
    include $dbPath;

    // Pastikan admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Not authenticated (admin required).']);
        exit;
    }

    // Ambil JSON body
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen(trim($raw)) === 0) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Tidak ada data dikirim.']);
        exit;
    }

    $input = json_decode($raw, true);
    if ($input === null) {
        ob_clean();
        $preview = substr($raw, 0, 500);
        echo json_encode(['success' => false, 'message' => 'JSON decode gagal. Preview: ' . $preview]);
        exit;
    }

    $exam_id = isset($input['exam_id']) ? (int)$input['exam_id'] : 0;
    if (!$exam_id) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Exam ID tidak valid.']);
        exit;
    }

    if (!isset($pdo)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
        exit;
    }

    // Begin transaction
    $pdo->beginTransaction();

    // 1) Hapus tbl_options yang terkait soal ujian
    // Ambil id soal dulu
    $stmt_qids = $pdo->prepare("SELECT id, question_image_url FROM tbl_questions WHERE exam_id = ?");
    $stmt_qids->execute([$exam_id]);
    $questionRows = $stmt_qids->fetchAll(PDO::FETCH_ASSOC);

    $questionIds = array_map(function($r){ return (int)$r['id']; }, $questionRows);

    // Jika ada images yang tersimpan di uploads/questions/, opsi: hapus file gambar fisiknya juga
    foreach ($questionRows as $qr) {
        if (!empty($qr['question_image_url'])) {
            $filePath = __DIR__ . '/../uploads/questions/' . $qr['question_image_url'];
            if (file_exists($filePath) && is_file($filePath)) {
                // attempt delete, tapi jangan gagalkan transaksi bila gagal menghapus file
                @unlink($filePath);
            }
        }
    }

    if (!empty($questionIds)) {
        // Hapus opsi
        $in  = str_repeat('?,', count($questionIds) - 1) . '?';
        $stmt_delete_options = $pdo->prepare("DELETE FROM tbl_options WHERE question_id IN ($in)");
        $stmt_delete_options->execute($questionIds);

        // Hapus soal
        $stmt_delete_questions = $pdo->prepare("DELETE FROM tbl_questions WHERE exam_id = ?");
        $stmt_delete_questions->execute([$exam_id]);
    }

    // 2) Hapus tokens untuk exam ini
    $stmt_delete_tokens = $pdo->prepare("DELETE FROM tbl_tokens WHERE exam_id = ?");
    $stmt_delete_tokens->execute([$exam_id]);

    // 3) Hapus submissions / hasil ujian
    $stmt_delete_subs = $pdo->prepare("DELETE FROM tbl_submissions WHERE exam_id = ?");
    $stmt_delete_subs->execute([$exam_id]);

    // 4) Akhirnya hapus record ujian sendiri
    $stmt_delete_exam = $pdo->prepare("DELETE FROM tbl_exams WHERE id = ?");
    $stmt_delete_exam->execute([$exam_id]);

    // Commit
    $pdo->commit();

    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Ujian dan data terkait berhasil dihapus.']);
    exit;

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}

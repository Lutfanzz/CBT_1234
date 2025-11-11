<?php
// api/get_review.php (Hardened: always return JSON, avoid HTML error output)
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

    // Basic checks
    $submission_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $user_id = $_SESSION['user_id'] ?? null;
    $user_role = $_SESSION['user_role'] ?? null;

    if (!$submission_id) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Parameter id (submission id) tidak ditemukan.']);
        exit;
    }

    if (!$user_id && $user_role !== 'admin') {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Sesi tidak valid. Silakan login ulang.']);
        exit;
    }

    if (!isset($pdo)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
        exit;
    }

    // Ambil submission
    $stmt_sub = $pdo->prepare("SELECT * FROM tbl_submissions WHERE id = ?");
    $stmt_sub->execute([$submission_id]);
    $submission = $stmt_sub->fetch(PDO::FETCH_ASSOC);

    if (!$submission) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Submission tidak ditemukan.']);
        exit;
    }

    // Cek ownership (user yang submit atau admin)
    if ($submission['user_id'] != $user_id && $user_role !== 'admin') {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Unauthorized: Anda tidak punya akses untuk melihat pembahasan ini.']);
        exit;
    }

    $exam_id = (int)$submission['exam_id'];
    $answers = json_decode($submission['answers_json'], true);
    if (!is_array($answers)) $answers = [];

    // Ambil soal + pembahasan
    $stmt_q = $pdo->prepare("SELECT id, question_text, question_image_url, context, discussion_text FROM tbl_questions WHERE exam_id = ? ORDER BY id ASC");
    $stmt_q->execute([$exam_id]);
    $questions = $stmt_q->fetchAll(PDO::FETCH_ASSOC);

    $stmt_o = $pdo->prepare("SELECT id, option_text, is_correct FROM tbl_options WHERE question_id = ? ORDER BY id ASC");

    foreach ($questions as $i => $q) {
        $stmt_o->execute([$q['id']]);
        $questions[$i]['options'] = $stmt_o->fetchAll(PDO::FETCH_ASSOC);
        $questions[$i]['user_answer'] = $answers[$i] ?? null;
        // Ensure discussion_text key exists
        $questions[$i]['discussion_text'] = $questions[$i]['discussion_text'] ?? '';
    }

    ob_clean();
    echo json_encode([
        'success' => true,
        'reviewData' => [
            'questions' => $questions,
            'submission' => $submission
        ]
    ]);
    exit;

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    // Untuk produksi, hilangkan $e->getMessage(); tapi untuk debugging lokal berguna
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}

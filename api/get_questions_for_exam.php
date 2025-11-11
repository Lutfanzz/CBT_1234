<?php
// api/get_questions_for_exam.php (robust JSON output, avoid HTML error)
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

    $exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
    if (!$exam_id) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Exam ID tidak valid.']);
        exit;
    }

    // Pastikan $pdo ada
    if (!isset($pdo)) {
        throw new Exception("Koneksi database tidak tersedia.");
    }

    $stmt_q = $pdo->prepare("SELECT id, question_text, question_image_url, context, discussion_text FROM tbl_questions WHERE exam_id = ? ORDER BY id ASC");
    $stmt_q->execute([$exam_id]);
    $questions = $stmt_q->fetchAll(PDO::FETCH_ASSOC);

    $stmt_o = $pdo->prepare("SELECT id, option_text, is_correct FROM tbl_options WHERE question_id = ? ORDER BY id ASC");
    foreach ($questions as $i => $q) {
        $stmt_o->execute([$q['id']]);
        $questions[$i]['options'] = $stmt_o->fetchAll(PDO::FETCH_ASSOC);
    }

    ob_clean();
    echo json_encode(['success' => true, 'questions' => $questions]);
    exit;

} catch (PDOException $e) {
    ob_clean();
    // Jangan menampilkan message DB yang sensitif di production — tapi berguna untuk debug sekarang
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

<?php
include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'participant') {
    die(json_encode(['success' => false, 'message' => 'Sesi tidak valid. Silakan login ulang.']));
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$exam_id = $data['exam_id'];
$answers = $data['answers']; // Ini adalah array [ "jawaban 1", "jawaban 2", null, ... ]
$time_taken = $data['time_taken_seconds'];

try {
    // 1. Ambil soal dan jawaban benar dari DB
    $stmt_q = $pdo->prepare("SELECT id FROM tbl_questions WHERE exam_id = ? ORDER BY id");
    $stmt_q->execute([$exam_id]);
    $question_ids = $stmt_q->fetchAll(PDO::FETCH_COLUMN);

    $stmt_o = $pdo->prepare("SELECT option_text FROM tbl_options WHERE question_id = ? AND is_correct = 1");

    $correct_answers = [];
    foreach ($question_ids as $q_id) {
        $stmt_o->execute([$q_id]);
        $correct_answers[] = $stmt_o->fetchColumn();
    }

    // 2. Hitung Skor
    $correct_count = 0;
    $incorrect_count = 0;
    $unanswered_count = 0;
    $total_questions = count($correct_answers);

    for ($i = 0; $i < $total_questions; $i++) {
        if ($answers[$i] === null) {
            $unanswered_count++;
        } elseif ($answers[$i] == $correct_answers[$i]) {
            $correct_count++;
        } else {
            $incorrect_count++;
        }
    }
    
    $score = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100, 2) : 0;

    // 3. Simpan Hasil ke DB
    $stmt_sub = $pdo->prepare("
        INSERT INTO tbl_submissions (user_id, exam_id, score, time_taken_seconds, answers_json)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt_sub->execute([$user_id, $exam_id, $score, $time_taken, json_encode($answers)]);
    $submission_id = $pdo->lastInsertId();

    // 4. Kirim balik hasilnya
    echo json_encode([
        'success' => true,
        'submission_id' => $submission_id,
        'score' => $score,
        'correct_count' => $correct_count,
        'incorrect_count' => $incorrect_count,
        'unanswered_count' => $unanswered_count
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
<?php
// api/save_progress.php
// Menyimpan progress peserta (answers + remaining_time + last_question_index)
// Harus dipanggil dari session peserta (login participant)

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
ob_start();
session_start();

try {
    require_once __DIR__ . '/../config/database.php';
    if (!isset($pdo) || !$pdo) {
        ob_clean();
        echo json_encode(['success'=>false,'message'=>'Koneksi database tidak tersedia']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'participant') {
        ob_clean();
        echo json_encode(['success'=>false,'message'=>'Sesi tidak valid. Silakan login.']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data) || !isset($data['exam_id'])) {
        ob_clean();
        echo json_encode(['success'=>false,'message'=>'Payload tidak valid']);
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $exam_id = (int)$data['exam_id'];
    $answers = $data['answers'] ?? [];
    $remaining_time = isset($data['remaining_time_seconds']) ? (int)$data['remaining_time_seconds'] : null;
    $last_question_index = isset($data['last_question_index']) ? (int)$data['last_question_index'] : 0;

    // Pastikan tabel ada (SQLite friendly)
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_progress (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        exam_id INTEGER NOT NULL,
        answers_json TEXT,
        remaining_time_seconds INTEGER,
        last_question_index INTEGER DEFAULT 0,
        updated_at TEXT
    )");

    $answers_json = json_encode($answers);

    // Cek apakah sudah ada record untuk user+exam
    $stmt = $pdo->prepare("SELECT id FROM tbl_progress WHERE user_id = ? AND exam_id = ? LIMIT 1");
    $stmt->execute([$user_id, $exam_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $stmt = $pdo->prepare("UPDATE tbl_progress SET answers_json = ?, remaining_time_seconds = ?, last_question_index = ?, updated_at = ? WHERE id = ?");
        $stmt->execute([$answers_json, $remaining_time, $last_question_index, date('Y-m-d H:i:s'), $row['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO tbl_progress (user_id, exam_id, answers_json, remaining_time_seconds, last_question_index, updated_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $exam_id, $answers_json, $remaining_time, $last_question_index, date('Y-m-d H:i:s')]);
    }

    ob_clean();
    echo json_encode(['success'=>true, 'message'=>'Progress tersimpan']);
    exit;

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    exit;
}

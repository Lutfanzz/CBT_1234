<?php
// api/participant_login.php (HARDENED - tidak mengirim pembahasan ke peserta)
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
ob_start();
session_start();

try {
    require_once __DIR__ . '/../config/database.php';
    if (!isset($pdo) || !$pdo) {
        ob_clean(); echo json_encode(['success'=>false,'message'=>'Koneksi database gagal']); exit;
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    $raw_exam_id = $data['exam_id'] ?? null;
    $raw_token = $data['token'] ?? null;
    $raw_username = $data['username'] ?? null;
    $raw_password = $data['password'] ?? null;

    if (empty($raw_exam_id) || empty($raw_token) || empty($raw_username) || empty($raw_password)) {
        ob_clean(); echo json_encode(['success'=>false,'message'=>'Semua field harus diisi.']); exit;
    }

    $token = trim((string)$raw_token);
    $exam_id = (int)$raw_exam_id;
    $username = trim((string)$raw_username);
    $password = (string)$raw_password;

    // cek user
    $stmt_user = $pdo->prepare("SELECT id, username, password_hash, full_name, role FROM tbl_users WHERE username = ? AND role = 'participant' LIMIT 1");
    $stmt_user->execute([$username]);
    $user = $stmt_user->fetch(PDO::FETCH_ASSOC);
    if (!$user) { ob_clean(); echo json_encode(['success'=>false,'message'=>'Username atau password salah.']); exit; }

    $stored = $user['password_hash'];
    $password_ok = false;
    if (is_string($stored) && preg_match('/^\$2[ayb]\$/', $stored)) {
        $password_ok = password_verify($password, $stored);
    } else {
        $password_ok = ($password === $stored);
    }
    if (!$password_ok) { ob_clean(); echo json_encode(['success'=>false,'message'=>'Username atau password salah.']); exit; }

    // cek token aktif untuk ujian
    $stmt_token = $pdo->prepare("SELECT id FROM tbl_tokens WHERE UPPER(token_code)=UPPER(?) AND exam_id=? AND is_active=1 LIMIT 1");
    $stmt_token->execute([$token, $exam_id]);
    $tokenRow = $stmt_token->fetch(PDO::FETCH_ASSOC);
    if (!$tokenRow) { $debug = "Token: ".htmlspecialchars($token).", Exam: $exam_id"; ob_clean(); echo json_encode(['success'=>false,'message'=>'Token tidak valid atau tidak aktif. [Debug: '.$debug.']']); exit; }

    // ambil data ujian
    $stmt_exam = $pdo->prepare("SELECT id, exam_name, duration_minutes, attempt_setting FROM tbl_exams WHERE id = ? LIMIT 1");
    $stmt_exam->execute([$exam_id]);
    $exam = $stmt_exam->fetch(PDO::FETCH_ASSOC);
    if (!$exam) { ob_clean(); echo json_encode(['success'=>false,'message'=>'Ujian tidak ditemukan.']); exit; }

    // cek attempt single
    if (isset($exam['attempt_setting']) && $exam['attempt_setting'] === 'single') {
        $stmt_check = $pdo->prepare("SELECT id FROM tbl_submissions WHERE user_id = ? AND exam_id = ? LIMIT 1");
        $stmt_check->execute([$user['id'], $exam_id]);
        if ($stmt_check->rowCount() > 0) { ob_clean(); echo json_encode(['success'=>false,'message'=>'Anda sudah pernah mengerjakan ujian ini.']); exit; }
    }

    // Ambil soal (JANGAN ambil discussion_text / is_correct)
    $stmt_q = $pdo->prepare("SELECT id, question_text, question_image_url, context FROM tbl_questions WHERE exam_id = ? ORDER BY id ASC");
    $stmt_q->execute([$exam_id]);
    $questions = $stmt_q->fetchAll(PDO::FETCH_ASSOC);

    $stmt_o = $pdo->prepare("SELECT id, option_text FROM tbl_options WHERE question_id = ? ORDER BY id ASC");
    foreach ($questions as $i => $q) {
        $stmt_o->execute([$q['id']]);
        $options = $stmt_o->fetchAll(PDO::FETCH_ASSOC);
        $questions[$i]['options'] = array_map(function($opt){ return ['id'=>$opt['id'],'option_text'=>$opt['option_text']]; }, $options);
        // safety: remove discussion_text jika ada (mis. duplikat kolom)
        if (isset($questions[$i]['discussion_text'])) unset($questions[$i]['discussion_text']);
        if (isset($questions[$i]['pembahasan'])) unset($questions[$i]['pembahasan']);
    }

    // load progress (jika ada)
    $stmt_prog = $pdo->prepare("SELECT * FROM tbl_progress WHERE user_id = ? AND exam_id = ? LIMIT 1");
    $stmt_prog->execute([$user['id'], $exam_id]);
    $prog = $stmt_prog->fetch(PDO::FETCH_ASSOC);
    $existing_progress = null;
    if ($prog) {
        $existing_progress = [
            'answers' => json_decode($prog['answers_json'], true) ?? [],
            'remaining_time_seconds' => (int)$prog['remaining_time_seconds'],
            'last_question_index' => (int)$prog['last_question_index']
        ];
    }

    // simpan session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_fullname'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];

    ob_clean();
    echo json_encode([
        'success' => true,
        'full_name' => $user['full_name'],
        'exam' => [
            'id' => (int)$exam['id'],
            'duration_minutes' => (int)$exam['duration_minutes'],
            'questions' => $questions
        ],
        'progress' => $existing_progress
    ]);
    exit;

} catch (Exception $e) {
    ob_clean(); echo json_encode(['success'=>false,'message'=>'Server error']); exit;
}

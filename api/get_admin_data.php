<?php
include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$data = [
    'success' => true,
    'exams' => [],
    'tokens' => [],
    'results' => [],
    'users' => []
];

// 1. Ambil Ujian (dan jumlah soal)
$stmt_exams = $pdo->query("
    SELECT t1.*, COUNT(t2.id) as question_count
    FROM tbl_exams t1
    LEFT JOIN tbl_questions t2 ON t1.id = t2.exam_id
    GROUP BY t1.id
");
$data['exams'] = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

// 2. Ambil Token
$stmt_tokens = $pdo->query("
    SELECT t1.*, t2.exam_name 
    FROM tbl_tokens t1
    JOIN tbl_exams t2 ON t1.exam_id = t2.id
    ORDER BY t1.created_at DESC
");
$data['tokens'] = $stmt_tokens->fetchAll(PDO::FETCH_ASSOC);

// 3. Ambil Hasil
$result_filter_sql = "";
$params = [];
if (isset($_GET['result_filter']) && $_GET['result_filter'] != 'all') {
    $result_filter_sql = "WHERE t1.exam_id = ?";
    $params[] = $_GET['result_filter'];
}

$stmt_results = $pdo->prepare("
    SELECT t1.*, t2.full_name, t3.exam_name
    FROM tbl_submissions t1
    JOIN tbl_users t2 ON t1.user_id = t2.id
    JOIN tbl_exams t3 ON t1.exam_id = t3.id
    $result_filter_sql
    ORDER BY t1.submitted_at DESC
");
$stmt_results->execute($params);
$data['results'] = $stmt_results->fetchAll(PDO::FETCH_ASSOC);

// 4. [PERBAIKAN] Ambil Daftar Peserta (termasuk password)
$stmt_users = $pdo->query("
    SELECT id, username, full_name, password_hash 
    FROM tbl_users 
    WHERE role = 'participant'
    ORDER BY full_name
");
$data['users'] = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($data);
?>
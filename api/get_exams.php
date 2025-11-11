<?php
include '../config/database.php';
header('Content-Type: application/json');

try {
    // Ambil ujian yang memiliki setidaknya 1 soal
    $stmt = $pdo->query("
        SELECT DISTINCT t1.id, t1.exam_name 
        FROM tbl_exams t1
        JOIN tbl_questions t2 ON t1.id = t2.exam_id
    ");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($exams);
} catch (PDOException $e) {
    echo json_encode([]);
}
?>
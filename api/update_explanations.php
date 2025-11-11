<?php
// api/update_explanations.php (Hardened: always return JSON, use transactions, sanitize)
header('Content-Type: application/json; charset=utf-8');
ob_start();
session_start();

try {
    // include DB config
    $dbPath = __DIR__ . '/../config/database.php';
    if (!file_exists($dbPath)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Server config error: database.php tidak ditemukan.']);
        exit;
    }
    include $dbPath;

    // Basic auth check
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Not authenticated (admin required).']);
        exit;
    }

    // Read raw body
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen(trim($raw)) === 0) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Tidak ada data dikirim.']);
        exit;
    }

    $input = json_decode($raw, true);
    if ($input === null) {
        // show a helpful message including the first bytes for debugging
        $preview = substr($raw, 0, 500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'JSON decode gagal. Pastikan body adalah JSON. Preview: ' . $preview]);
        exit;
    }

    $exam_id = isset($input['exam_id']) ? (int)$input['exam_id'] : 0;
    $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : [];

    if (!$exam_id || empty($items)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Exam ID atau items tidak valid atau kosong.']);
        exit;
    }

    // Safety: ensure $pdo exists
    if (!isset($pdo)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
        exit;
    }

    // Start transaction
    $pdo->beginTransaction();

    // Prepare once
    $stmt_upd = $pdo->prepare("UPDATE tbl_questions SET discussion_text = ? WHERE id = ? AND exam_id = ?");

    $updated = 0;
    foreach ($items as $it) {
        $qid = isset($it['question_id']) ? (int)$it['question_id'] : 0;
        $disc = isset($it['discussion_text']) ? $it['discussion_text'] : '';

        if (!$qid) continue;

        // execute update (we allow empty discussion_text)
        $stmt_upd->execute([$disc, $qid, $exam_id]);
        // count as attempted update
        $updated++;
    }

    $pdo->commit();

    ob_clean();
    echo json_encode(['success' => true, 'updated' => $updated, 'message' => 'Pembahasan disimpan.']);
    exit;

} catch (PDOException $e) {
    // rollback if in transaction
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    ob_clean();
    // jangan expose sensitive detail di production; tetapi berguna saat debugging lokal
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}

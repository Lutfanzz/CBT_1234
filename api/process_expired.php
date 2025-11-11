<?php
// api/process_expired.php
// Run via CLI cron or curl (see instruksi). This will process expired progress and submit them.
header('Content-Type: application/json; charset=utf-8');
// If run from web, allow; if running from CLI, no session required
ob_start();
try {
    $dbPath = __DIR__ . '/../config/database.php';
    if (!file_exists($dbPath)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'database.php not found']);
        exit;
    }
    include $dbPath;

    if (!isset($pdo)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'DB connection not available']);
        exit;
    }

    // Ensure progress table has processed_at column (add if not exist)
    // We'll try to add column if DB supports it; ignore failure.
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            // sqlite: can't add column safely if exists; attempt simple add (ignore errors)
            $pdo->exec("ALTER TABLE tbl_progress ADD COLUMN processed_at TEXT");
        } else {
            $pdo->exec("ALTER TABLE tbl_progress ADD COLUMN processed_at DATETIME");
        }
    } catch (Exception $e) { /* ignore */ }

    // Select expired unprocessed progress
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("SELECT * FROM tbl_progress WHERE expire_at IS NOT NULL AND expire_at <= ? AND (processed_at IS NULL OR processed_at = '')");
    $stmt->execute([$now]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $processed_count = 0;
    foreach ($rows as $row) {
        $user_id = (int)$row['user_id'];
        $exam_id = (int)$row['exam_id'];
        $answers = json_decode($row['answers_json'], true);
        if (!is_array($answers)) $answers = [];

        // Fetch question ids ordered
        $stmt_q = $pdo->prepare("SELECT id FROM tbl_questions WHERE exam_id = ? ORDER BY id");
        $stmt_q->execute([$exam_id]);
        $question_ids = $stmt_q->fetchAll(PDO::FETCH_COLUMN);

        // Fetch correct answers
        $stmt_o = $pdo->prepare("SELECT option_text FROM tbl_options WHERE question_id = ? AND is_correct = 1");
        $correct_answers = [];
        foreach ($question_ids as $q_id) {
            $stmt_o->execute([$q_id]);
            $correct_answers[] = $stmt_o->fetchColumn();
        }

        $total_questions = count($correct_answers);
        $correct_count = 0;
        $incorrect_count = 0;
        $unanswered_count = 0;

        for ($i = 0; $i < $total_questions; $i++) {
            $a = $answers[$i] ?? null;
            if ($a === null) $unanswered_count++;
            elseif ($a == $correct_answers[$i]) $correct_count++;
            else $incorrect_count++;
        }

        $score = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100, 2) : 0;

        // Insert into tbl_submissions (mark as auto_submitted)
        $stmt_ins = $pdo->prepare("INSERT INTO tbl_submissions (user_id, exam_id, score, time_taken_seconds, answers_json, auto_submitted, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $time_taken = null;
        // if we stored remaining_time when saving, we could compute time_taken; here we set to NULL or 0
        $stmt_ins->execute([$user_id, $exam_id, $score, 0, json_encode($answers), 1, date('Y-m-d H:i:s')]);

        // Mark progress processed
        $stmt_upd = $pdo->prepare("UPDATE tbl_progress SET processed_at = ? WHERE id = ?");
        $stmt_upd->execute([date('Y-m-d H:i:s'), $row['id']]);

        $processed_count++;
    }

    ob_clean();
    echo json_encode(['success' => true, 'processed' => $processed_count]);
    exit;

} catch (PDOException $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    exit;
} catch (Exception $ex) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $ex->getMessage()]);
    exit;
}

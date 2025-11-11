<?php
require __DIR__ . '/../config/database.php';
$rows = $pdo->query("SELECT id, user_id, exam_id, remaining_time_seconds, updated_at, answers_json FROM tbl_progress ORDER BY updated_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
header('Content-Type: text/plain; charset=utf-8');
foreach ($rows as $r) {
    echo "ID: {$r['id']} | user_id: {$r['user_id']} | exam_id: {$r['exam_id']} | remaining: {$r['remaining_time_seconds']} | updated: {$r['updated_at']}\nanswers_json: {$r['answers_json']}\n\n";
}

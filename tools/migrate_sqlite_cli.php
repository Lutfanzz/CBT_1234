<?php
// tools/migrate_sqlite_cli.php
$projectRoot = dirname(__DIR__); // tools/.. => project root
$configPath = $projectRoot . '/config/database.php';

echo "Project root: $projectRoot\n";
echo "Using config: $configPath\n";

if (!file_exists($configPath)) {
    echo "ERROR: config/database.php not found\n";
    exit(1);
}

require $configPath;
if (!isset($pdo) || !$pdo) {
    echo "ERROR: \$pdo not available. Check config/database.php\n";
    exit(1);
}

try {
    echo "Creating tbl_progress if not exists...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_progress (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        exam_id INTEGER NOT NULL,
        answers_json TEXT,
        remaining_time_seconds INTEGER,
        last_question_index INTEGER DEFAULT 0,
        updated_at TEXT
    );");
    echo "OK: tbl_progress created/exists\n";

    // add columns to tbl_submissions if missing
    $cols = $pdo->query("PRAGMA table_info('tbl_submissions')")->fetchAll(PDO::FETCH_ASSOC);
    $colNames = array_column($cols, 'name');

    if (!in_array('auto_submitted', $colNames)) {
        try {
            $pdo->exec("ALTER TABLE tbl_submissions ADD COLUMN auto_submitted INTEGER DEFAULT 0;");
            echo "OK: added auto_submitted\n";
        } catch (Exception $e) {
            echo "WARN: cannot add auto_submitted: " . $e->getMessage() . "\n";
        }
    } else echo "SKIP: auto_submitted exists\n";

    if (!in_array('submitted_at', $colNames)) {
        try {
            $pdo->exec("ALTER TABLE tbl_submissions ADD COLUMN submitted_at TEXT;");
            echo "OK: added submitted_at\n";
        } catch (Exception $e) {
            echo "WARN: cannot add submitted_at: " . $e->getMessage() . "\n";
        }
    } else echo "SKIP: submitted_at exists\n";

    echo "Migrations finished.\n";
    exit(0);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

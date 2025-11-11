<?php
// config/database.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

$db_path = __DIR__ . '/../db/cbt_database.sqlite';
$db_exists = file_exists($db_path);

try {
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');

} catch (PDOException $e) {
    die("ERROR: Tidak bisa terhubung ke database SQLite. " . $e->getMessage());
}

if (!$db_exists) {
    // --- Database baru dibuat, mari kita isi strukturnya ---
    try {
        // ... (Semua CREATE TABLE dari 1 sampai 6 tetap SAMA) ...
        
        // 1. Tabel Pengguna (Admin & Peserta)
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255),
            role TEXT CHECK( role IN ('admin', 'participant') ) NOT NULL 
        )");

        // 2. Tabel Ujian (Paket Soal)
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_exams (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_name VARCHAR(255) NOT NULL,
            duration_minutes INT NOT NULL,
            attempt_setting TEXT CHECK( attempt_setting IN ('single', 'multiple') ) DEFAULT 'single'
        )");

        // 3. Tabel Soal
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_id INT,
            context TEXT,
            question_text TEXT NOT NULL,
            question_image_url VARCHAR(255),
            discussion_text TEXT,
            FOREIGN KEY (exam_id) REFERENCES tbl_exams(id) ON DELETE CASCADE
        )");

        // 4. Tabel Opsi Jawaban
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            question_id INT,
            option_text TEXT NOT NULL,
            is_correct BOOLEAN DEFAULT 0,
            FOREIGN KEY (question_id) REFERENCES tbl_questions(id) ON DELETE CASCADE
        )");

        // 5. Tabel Token Ujian
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_id INT,
            token_code VARCHAR(10) UNIQUE NOT NULL,
            is_active BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (exam_id) REFERENCES tbl_exams(id) ON DELETE CASCADE
        )");

        // 6. Tabel Hasil/Submission Peserta
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_submissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT,
            exam_id INT,
            score DECIMAL(5, 2),
            time_taken_seconds INT,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            answers_json TEXT,
            FOREIGN KEY (user_id) REFERENCES tbl_users(id),
            FOREIGN KEY (exam_id) REFERENCES tbl_exams(id)
        )");


        // --- [PERBAIKAN] Buat Admin Default (Tanpa Hashing) ---
        $admin_user = 'admin';
        $admin_pass = 'admin123'; // Password disimpan sebagai teks biasa
        
        $stmt = $pdo->prepare("INSERT INTO tbl_users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
        // Simpan password "admin123" langsung ke kolom password_hash
        $stmt->execute([$admin_user, $admin_pass, 'Administrator', 'admin']);

    } catch (PDOException $e) {
        die("ERROR: Gagal membuat struktur tabel. " . $e->getMessage());
    }
}
?>
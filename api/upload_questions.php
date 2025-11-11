<?php
include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

$exam_id = $_POST['upload-exam-id'] ?? null;
$txt_file = $_FILES['questions-file-txt'] ?? null;
$zip_file = $_FILES['questions-file-zip'] ?? null;

if (!$exam_id || !$txt_file || $txt_file['error'] != 0) {
    die(json_encode(['success' => false, 'message' => 'Data form tidak lengkap atau file TXT gagal diupload.']));
}

// 1. Hapus soal lama (jika ada) untuk ujian ini
$pdo->prepare("DELETE FROM tbl_questions WHERE exam_id = ?")->execute([$exam_id]);
// (Karena ON DELETE CASCADE, tbl_options juga akan terhapus)

// 2. Handle Upload ZIP (jika ada)
$upload_dir = __DIR__ . '/../uploads/questions/';
if ($zip_file && $zip_file['error'] == 0) {
    $zip = new ZipArchive;
    if ($zip->open($zip_file['tmp_name']) === TRUE) {
        $zip->extractTo($upload_dir);
        $zip->close();
    } else {
        die(json_encode(['success' => false, 'message' => 'Gagal mengekstrak file ZIP.']));
    }
}

// 3. Baca dan Parse file TXT
$content = file_get_contents($txt_file['tmp_name']);
$questions_data = explode("===", $content); // Pisahkan per soal
$imported_count = 0;

$pdo->beginTransaction(); // Mulai transaksi DB

try {
    foreach ($questions_data as $q_data) {
        $q_data = trim($q_data);
        if (empty($q_data)) continue;

        $parts = preg_split('/^---$/m', $q_data, 2); // Pisahkan Konteks dan sisanya
        $konteks = trim(str_replace('Konteks:', '', $parts[0] ?? ''));
        $body = $parts[1] ?? $parts[0]; // Jika tidak ada '---', anggap semua adalah body

        // Regex untuk parsing body soal
        $data = [
            'soal' => null, 'gambar' => null, 'A' => null, 'B' => null,
            'C' => null, 'D' => null, 'E' => null, // Support s/d E
            'kunci' => null, 'pembahasan' => null
        ];

        // Ini adalah regex magic-nya
        preg_match('/Soal:(.*?)(Gambar:|A:|B:|C:|D:|E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['soal'] = trim($m[1] ?? '');

        preg_match('/Gambar:(.*?)(A:|B:|C:|D:|E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['gambar'] = trim($m[1] ?? '');

        preg_match('/A:(.*?)(B:|C:|D:|E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['A'] = trim($m[1] ?? '');

        preg_match('/B:(.*?)(C:|D:|E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['B'] = trim($m[1] ?? '');
        
        preg_match('/C:(.*?)(D:|E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['C'] = trim($m[1] ?? '');
        
        preg_match('/D:(.*?)(E:|Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['D'] = trim($m[1] ?? '');
        
        preg_match('/E:(.*?)(Kunci:|Pembahasan:|$)/s', $body, $m);
        $data['E'] = trim($m[1] ?? '');

        preg_match('/Kunci:(.*?)(Pembahasan:|$)/s', $body, $m);
        $data['kunci'] = trim($m[1] ?? '');
        
        preg_match('/Pembahasan:(.*$)/s', $body, $m);
        $data['pembahasan'] = trim($m[1] ?? '');

        if (empty($data['soal']) || empty($data['kunci'])) {
            continue; // Skip soal jika tidak valid
        }
        
        // Simpan ke DB
        $stmt_q = $pdo->prepare("INSERT INTO tbl_questions (exam_id, context, question_text, question_image_url, discussion_text) 
                                VALUES (?, ?, ?, ?, ?)");
        $stmt_q->execute([
            $exam_id,
            $konteks,
            $data['soal'],
            $data['gambar'],
            $data['pembahasan']
        ]);
        $question_id = $pdo->lastInsertId();

        // Simpan Opsi
        $stmt_o = $pdo->prepare("INSERT INTO tbl_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
        
        $options = ['A', 'B', 'C', 'D', 'E'];
        foreach ($options as $opt_key) {
            if (!empty($data[$opt_key])) {
                $is_correct = (strtoupper($opt_key) == strtoupper($data['kunci']));
                $stmt_o->execute([$question_id, $data[$opt_key], $is_correct]);
            }
        }
        $imported_count++;
    }

    $pdo->commit(); // Selesaikan transaksi
    echo json_encode(['success' => true, 'imported' => $imported_count]);

} catch (Exception $e) {
    $pdo->rollBack(); // Batalkan jika ada error
    die(json_encode(['success' => false, 'message' => $e->getMessage()]));
}
?>
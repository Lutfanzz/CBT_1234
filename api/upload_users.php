<?php
include '../config/database.php';
header('Content-Type: application/json');

// Cek otentikasi admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die(json_encode(['success' => false, 'message' => 'Tidak terotentikasi.']));
}

if (isset($_FILES['users_csv'])) {
    $file = $_FILES['users_csv']['tmp_name'];
    
    $imported = 0;
    $skipped = 0;

    if (($handle = fopen($file, "r")) !== FALSE) {
        fgetcsv($handle); // Lewati baris header

        $stmt = $pdo->prepare("INSERT INTO tbl_users (username, password_hash, full_name, role) VALUES (?, ?, ?, 'participant')");

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $username = $data[0] ?? null;
            $password = $data[1] ?? null; // Password teks biasa
            $full_name = $data[2] ?? null;

            if (!$username || !$password || !$full_name) {
                $skipped++;
                continue;
            }

            // --- [PERBAIKAN] Hapus Hashing ---
            // $password_hash = password_hash($password, PASSWORD_DEFAULT); // INI DIHAPUS

            try {
                // Simpan password teks biasa langsung ke database
                $stmt->execute([$username, $password, $full_name]);
                $imported++;
            } catch (PDOException $e) {
                // Kemungkinan username duplikat
                $skipped++;
            }
        }
        fclose($handle);
        echo json_encode(['success' => true, 'imported' => $imported, 'skipped' => $skipped]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal membuka file CSV.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'File tidak ditemukan.']);
}
?>
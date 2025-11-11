<?php
include '../config/database.php'; // Mulai session dan konek DB
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

try {
    $stmt = $pdo->prepare("SELECT * FROM tbl_users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // --- [PERBAIKAN] Ganti password_verify dengan perbandingan biasa ---
    if ($admin && $password == $admin['password_hash']) {
        // Login sukses
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_fullname'] = $admin['full_name'];
        $_SESSION['user_role'] = $admin['role'];
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Username atau password salah.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
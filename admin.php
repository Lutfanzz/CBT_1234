<?php
include 'includes/header.php'; // Memulai session dan memuat header (pastikan session_start() ada di sini)
?>

<?php
// Jika admin sudah login, tampilkan dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
?>
    <div id="admin-dashboard-page" class="page active">
        <header class="exam-header">
            <h1>Admin Dashboard</h1>
            <div>
                <span style="margin-right: 15px;">Halo, <?php echo htmlspecialchars($_SESSION['user_fullname']); ?>!</span>
                <a href="logout.php" class="btn btn-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </header>

        <div id="admin-tabs" style="margin-bottom: 1rem; display: flex; gap: 10px; border-bottom: 2px solid var(--medium-gray); padding-bottom: 10px;">
            <button class="btn btn-primary tab-btn" data-tab="tab-exams">📘 Manajemen Ujian</button>
            <button class="btn btn-secondary tab-btn" data-tab="tab-tokens">🔑 Manajemen Token</button>
            <button class="btn btn-secondary tab-btn" data-tab="tab-users">👥 Manajemen Peserta</button>
            <button class="btn btn-secondary tab-btn" data-tab="tab-results">📊 Hasil Ujian</button>
        </div>

        <div id="tab-exams" class="admin-tab-content card active">
            <div class="card" style="background: var(--light-gray);">
                <h3>Buat Ujian Baru</h3>
                <form id="create-exam-form">
                    <div class="input-group">
                        <label>Nama Ujian</label>
                        <input type="text" id="exam-name" placeholder="cth: Try Out 1 - PPU" required>
                    </div>
                    <div class="input-group">
                        <label>Durasi (menit)</label>
                        <input type="number" id="exam-duration" placeholder="cth: 90" required>
                    </div>
                    <div class="input-group">
                        <label>Mode Pengerjaan</label>
                        <select id="exam-attempt">
                            <option value="single">Hanya Sekali</option>
                            <option value="multiple">Bisa Berkali-kali</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Buat Ujian</button>
                </form>
            </div>

            <hr>

            <h3>Daftar Ujian</h3>
            <table id="exams-table" class="card" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--medium-gray);">
                        <th style="padding: 10px; text-align: left;">Nama Ujian</th>
                        <th style="padding: 10px; text-align: left;">Durasi</th>
                        <th style="padding: 10px; text-align: left;">Jml. Soal</th>
                        <th style="padding: 10px; text-align: left;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="exams-table-body">
                </tbody>
            </table>
        </div>

        <div id="tab-tokens" class="admin-tab-content card" style="display:none;">
            <h3>Generate Token Baru</h3>
            <form id="generate-token-form">
                <div class="input-group">
                    <label>Pilih Ujian</label>
                    <select id="token-exam-select" required>
                    </select>
                </div>
                <div class="input-group">
                    <label>Kode Token (6 Karakter)</label>
                    <input type="text" id="token-code" maxlength="6" minlength="6" required>
                    <button type="button" id="generate-random-token" class="btn btn-secondary">Acak</button>
                </div>
                <button type="submit" class="btn btn-primary">Generate Token</button>
            </form>
            <hr>
            <h3>Token Aktif</h3>
            <table id="tokens-table" class="card" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="padding: 10px; text-align: left;">Token</th>
                        <th style="padding: 10px; text-align: left;">Untuk Ujian</th>
                        <th style="padding: 10px; text-align: left;">Status</th>
                        <th style="padding: 10px; text-align: left;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tokens-table-body">
                </tbody>
            </table>
        </div>

        <div id="tab-users" class="admin-tab-content card" style="display:none;">
            <h3>Upload Daftar Peserta (.csv)</h3>
            <p>Format: `username,password,full_name`</p>
            <form id="upload-users-form">
                <div class="input-group">
                    <label>File CSV</label>
                    <input type="file" id="users-file" name="users_csv" accept=".csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload Peserta</button>
            </form>
            <div id="users-upload-status" style="margin-top: 15px;"></div>

            <hr style="margin-top: 2rem;">

            <h3>Daftar Peserta Aktif</h3>
            <table id="users-table" class="card" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--medium-gray);">
                        <th style="padding: 10px; text-align: left;">Username</th>
                        <th style="padding: 10px; text-align: left;">Nama Lengkap</th>
                        <th style="padding: 10px; text-align: left;">Password</th>
                        <th style="padding: 10px; text-align: left;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="users-table-body">
                </tbody>
            </table>
        </div>

        <div id="tab-results" class="admin-tab-content card" style="display:none;">
            <h3>Lihat Hasil Ujian</h3>
            <div class="input-group">
                <label>Filter berdasarkan Ujian</label>
                <select id="result-exam-filter">
                </select>
            </div>
            <table id="results-table" class="card" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="padding: 10px; text-align: left;">Nama Peserta</th>
                        <th style="padding: 10px; text-align: left;">Ujian</th>
                        <th style="padding: 10px; text-align: left;">Nilai</th>
                        <th style="padding: 10px; text-align: left;">Waktu Selesai</th>
                    </tr>
                </thead>
                <tbody id="results-table-body">
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upload Soal Modal (sudah ada sebelumnya) -->
    <div id="upload-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); justify-content: center; align-items: center;">
        <div class="card login-card" style="width: 500px; max-width: 90%;">
            <span id="close-modal" style="position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer;">&times;</span>
            <h3 id="upload-modal-title">Upload Soal</h3>
            <form id="upload-questions-form">
                <input type="hidden" id="upload-exam-id" name="upload-exam-id">
                <div class="input-group">
                    <label>File Soal (.txt)</label>
                    <input type="file" id="questions-file-txt" name="questions-file-txt" accept=".txt" required>
                </div>
                <div class="input-group">
                    <label>File Gambar (.zip) (Opsional)</label>
                    <input type="file" id="questions-file-zip" name="questions-file-zip" accept=".zip">
                </div>
                <button type="submit" class="btn btn-primary">Upload Soal</button>
            </form>
            <div id="question-upload-status" style="margin-top: 15px;"></div>
        </div>
    </div>

    <!-- ============================
         Modal Manage Explanations
         ============================ -->
    <div id="explanations-modal" style="display: none; position: fixed; z-index: 1100; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.45); justify-content: center; align-items: center;">
        <div class="card login-card" style="width: 900px; max-width: 96%; max-height: 90vh; overflow: auto; padding: 1rem;">
            <span id="close-explanations-modal" style="position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer;">&times;</span>
            <h3 id="explanations-modal-title">Kelola Pembahasan - <span id="explanations-exam-name"></span></h3>
            <p>Di sini Anda bisa menambahkan atau mengedit pembahasan untuk setiap soal. Simpan perubahan setelah selesai.</p>

            <div id="explanations-list" style="margin-top: 1rem;">
                <!-- Isi lewat JS: setiap soal -> textarea pembahasan -->
            </div>

            <div style="margin-top: 1rem; display:flex; gap:10px; justify-content: flex-end;">
                <button id="save-explanations-btn" class="btn btn-primary">Simpan Pembahasan</button>
                <button id="close-explanations-btn" class="btn btn-secondary">Tutup</button>
            </div>
        </div>
    </div>

<?php
} else {
    // --- BELUM LOGIN: TAMPILKAN FORM LOGIN ADMIN ---
?>
    <div id="admin-login-page" class="page active">
        <div class="card login-card" style="margin: 5rem auto;">
            <div class="card-header">
                <i class="bi-person-gear"></i>
                <h2><span class="highlight">Admin</span> Login</h2>
            </div>
            <form id="admin-login-form">
                <div class="input-group">
                    <label for="admin-username"><i class="bi bi-person"></i> Username</label>
                    <input type="text" id="admin-username" required>
                </div>
                <div class="input-group">
                    <label for="admin-password"><i class="bi bi-key"></i> Password</label>
                    <input type="password" id="admin-password" required>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
                <p id="admin-login-error" class="error-message"></p>
            </form>
        </div>
    </div>
<?php
}
?>

<?php include 'includes/footer.php'; // Memuat admin.js ?>

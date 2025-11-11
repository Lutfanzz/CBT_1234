<?php 
include 'includes/header.php'; // Memuat <head> dan CSS
?>

<div id="login-container" class="page active">
    <div class="card login-card">
        <div class="card-header">
            <i class="bi-lightbulb-fill"></i>
            <h2><span class="highlight">Simulasi Ujian</span></h2>
            <h1 class="highlight">Pengetahuan & Pemahaman Umum</h1>
        </div>
        
        <form id="login-form">
            <div class="input-group">
                <label for="exam-select"><i class="bi bi-collection"></i> Pilih Ujian</label>
                <select id="exam-select" required style="width: 100%; padding: 1rem; border-radius: 12px; border: 2px solid rgba(0,122,255,0.15); font-size: 1rem;">
                    <option value="">Memuat ujian...</option>
                </select>
            </div>
            
            <div class="input-group">
                <label for="token"><i class="bi bi-shield-lock"></i> Token Ujian</label>
                <input type="text" id="token" placeholder="Masukkan token" required>
            </div>
            
            <hr style="margin: 1.5rem 0; border-color: var(--medium-gray);">

            <div class="input-group">
                <label for="username"><i class="bi bi-person"></i> Username</label>
                <input type="text" id="username" placeholder="Masukkan username Anda" required>
            </div>
            
            <div class="input-group">
                <label for="password"><i class="bi bi-key"></i> Password</label>
                <div style="position: relative; display: flex; align-items: center;">
                    <input type="password" id="password" placeholder="Masukkan password" required 
                           style="padding-right: 3.5rem;">
                    <i id="toggle-password" class="bi bi-eye-slash" 
                       style="position: absolute; right: 1rem; cursor: pointer; font-size: 1.4rem; color: var(--dark-gray);">
                    </i>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Mulai Ujian</button>
            <p id="login-error" class="error-message"></p>
        </form>
    </div>
</div>

<div id="exam-container" class="page">
    <header class="exam-header">
        <div class="header-info">
            <h1>Pengetahuan & Pemahaman Umum</h1>
            <span class="user-greeting" id="user-greeting">Peserta: ...</span>
        </div>
        <div class="timer-box">
            <i class="bi bi-clock-history"></i>
            <span>Sisa Waktu</span>
            <strong id="timer">90:00</strong>
        </div>
    </header>

    <main class="exam-body">
        <div class="question-panel card">
            <div class="question-header">
                <span id="question-number">Soal Nomor 1 dari 30</span>
                <button id="doubtful-btn" class="btn btn-doubtful"><i class="bi bi-flag"></i> Ragu-ragu</button>
            </div>

            <div class="question-content" id="question-content">
                <div class="question-context" id="question-context"></div>
                <p id="question-text"></p>
                <div id="options-container"></div>
            </div>
            <div class="question-footer">
                <button id="prev-btn" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Sebelumnya</button>
                <button id="next-btn" class="btn btn-primary">Selanjutnya <i class="bi bi-arrow-right"></i></button>
            </div>
        </div>

        <aside class="navigation-panel card">
            <h4>Navigasi Soal</h4>
            <div id="question-nav"></div>
            <button id="submit-btn" class="btn btn-danger"><i class="bi bi-check2-circle"></i> Selesaikan Ujian</button>
        </aside>
    </main>
</div>

<div id="result-container" class="page">
    <div class="card result-card">
        <div class="result-header">
            <h2 class="result-title" id="result-greeting">Selamat, User!</h2>
            <p class="result-subtitle">Terus coba lebih baik</p>
        </div>
        
        <div class="result-content">
            <div class="result-main">
                <div class="score-container">
                    <div class="score-circle" id="score-circle">
                        <div class="score-circle-inner">
                            <span class="score-number" id="score-number">70</span>
                            <span class="score-label">Nilai</span>
                        </div>
                    </div>
                    <div class="score-percentage" id="score-percentage">70% Benar</div>
                </div>
                
                <div class="result-section">
                    <h3>Pengetahuan dan Pemahaman Umum 1</h3>
                    <p>Pengetahuan dan Pemahaman Umum</p>
                </div>
                
                <div class="result-stats-grid">
                    <div class="stat-item">
                        <span class="stat-value" id="correct-count">14</span>
                        <span class="stat-label">Benar</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="incorrect-count">6</span>
                        <span class="stat-label">Salah</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="unanswered-count">0</span>
                        <span class="stat-label">Dilewati</span>
                    </div>
                </div>
                
                <div class="result-time">
                    <div class="time-label">Waktu pengerjaan</div>
                    <div class="time-value" id="time-taken">00:02:17</div>
                </div>
            </div>
        </div>
        
        <div class="result-actions">
            <button id="restart-btn" class="btn btn-primary">Kerjakan Ulang</button>
            <button id="review-btn" class="btn btn-secondary">Lihat Pembahasan</button>
        </div>
    </div>
</div>

<div id="review-container" class="page">
    <header class="exam-header">
        <h1>Pembahasan Soal</h1>
        <button id="back-to-home-btn" class="btn btn-secondary"><i class="bi bi-house-door"></i> Kembali</button>
    </header>

    <div id="review-content"></div>

</div>

<?php 
include 'includes/footer.php'; // Memuat script.js
?>
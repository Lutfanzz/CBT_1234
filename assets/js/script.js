// assets/js/script.js (FULL) 
// - Tidak menampilkan pembahasan saat pengerjaan
// - Defensive parsing untuk fetch yang mengembalikan non-JSON
// - Toggle password (satu ikon)
// - Semua event listener dan fungsi utama ujian
// - Ditambahkan: autosave, logout-on-tab-switch, save-on-unload, autosubmit-support (server-side)
document.addEventListener('DOMContentLoaded', () => {
    // --- Global state ---
    let username = "";
    let currentQuestionIndex = 0;
    let userAnswers = [];
    let doubtfulQuestions = new Set();
    let timerInterval = null;
    let examSubmitted = false;
    let currentReviewIndex = 0;
    let remainingTime = 0;
    let currentExamId = null;
    let submissionId = null;
    let currentQuestions = [];
    let EXAM_DURATION_SECONDS = 0;

    // Autosave settings
    let autosaveIntervalId = null;
    const AUTOSAVE_INTERVAL_MS = 20000; // autosave tiap 20 detik

    // --- DOM elements (pages) ---
    const pages = {
        login: document.getElementById('login-container'),
        exam: document.getElementById('exam-container'),
        result: document.getElementById('result-container'),
        review: document.getElementById('review-container')
    };

    function showPage(pageName) {
        Object.values(pages).forEach(p => { if (p) p.classList.remove('active'); });
        if (pages[pageName]) pages[pageName].classList.add('active');
        else console.error('Page not found:', pageName);
    }

    // --------------------
    // Load list of exams for select
    // --------------------
    async function loadExams() {
        const selectEl = document.getElementById('exam-select');
        if (!selectEl) return;
        try {
            const res = await fetch('api/get_exams.php');
            // defensive
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                selectEl.innerHTML = '<option value="">Gagal memuat ujian</option>';
                console.error('get_exams returned non-json:', await res.text());
                return;
            }
            const exams = await res.json();
            selectEl.innerHTML = '<option value="">-- Pilih Ujian --</option>';
            exams.forEach(exam => {
                selectEl.innerHTML += `<option value="${exam.id}">${escapeHtml(exam.exam_name)}</option>`;
            });
        } catch (e) {
            selectEl.innerHTML = '<option value="">Gagal memuat ujian</option>';
            console.error('Error loadExams:', e);
        }
    }

    // --------------------
    // Start exam (participant login)
    // --------------------
    async function startExam(e) {
        e.preventDefault();
        const loginError = document.getElementById('login-error');
        if (loginError) loginError.textContent = 'Memvalidasi...';

        const exam_id = document.getElementById('exam-select').value;
        const token = document.getElementById('token').value;
        const username_val = document.getElementById('username').value;
        const password_val = document.getElementById('password').value;

        try {
            const res = await fetch('api/participant_login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ exam_id, token, username: username_val, password: password_val })
            });

            // Defensive: if server returned HTML error, show message
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await res.text();
                if (loginError) loginError.textContent = 'Server error saat login. Lihat console/network.';
                console.error('participant_login non-json response:', txt);
                return;
            }

            const result = await res.json();

            // di startExam(), setelah mendapat result dari participant_login.php
            if (result.success) {
                username = result.full_name;
                currentExamId = result.exam.id;
                currentQuestions = result.exam.questions || [];
                // userAnswers: jika ada progress -> pakai progress.answers, else init nulls
                if (result.progress && result.progress.answers) {
                    userAnswers = result.progress.answers;
                    // Pastikan panjang userAnswers = currentQuestions.length
                    if (!Array.isArray(userAnswers) || userAnswers.length !== currentQuestions.length) {
                        // normalize: fill missing
                        const tmp = new Array(currentQuestions.length).fill(null);
                        for (let i=0;i<Math.min(userAnswers.length,tmp.length);i++){
                            tmp[i] = userAnswers[i];
                        }
                        userAnswers = tmp;
                    }
                    remainingTime = typeof result.progress.remaining_time_seconds === 'number' ? result.progress.remaining_time_seconds : (result.exam.duration_minutes * 60);
                    currentQuestionIndex = result.progress.last_question_index || 0;
                    // jangan tampilkan pembahasan; hanya beri tahu user progress dimuat
                    alert("Progress ditemukan — melanjutkan dari posisi terakhir.");
                } else {
                    userAnswers = new Array(currentQuestions.length).fill(null);
                    remainingTime = result.exam.duration_minutes * 60;
                    currentQuestionIndex = 0;
                }

                // Pastikan tidak ada pembahasan yang tersisip: bersihkan setiap question object dari discussion_text
                currentQuestions = currentQuestions.map(q => {
                    if (q.discussion_text) delete q.discussion_text;
                    return q;
                });

                // render
                document.getElementById('user-greeting').textContent = `Peserta: ${username}`;
                buildQuestionNav();
                loadQuestion(currentQuestionIndex);
                startTimer(remainingTime);
                showPage('exam');

                // aktifkan autosave/handlers (jika ada)
                if (window._startAutosave) window._startAutosave();
                document.addEventListener('visibilitychange', onVisibilityChangeHandler);
                window.addEventListener('beforeunload', onBeforeUnloadHandler);
            } else {
                if (loginError) loginError.textContent = result.message || 'Login gagal';
            }
        } catch (err) {
            if (loginError) loginError.textContent = 'Error koneksi ke server: ' + err.message;
            console.error('startExam error:', err);
        }
    }

    // --------------------
    // Submit exam
    // --------------------
    async function submitExam() {
        const unansweredCount = userAnswers.filter(a => a === null).length;
        const confirmationMessage = unansweredCount > 0
            ? `Anda belum menjawab ${unansweredCount} soal. Apakah Anda yakin ingin menyelesaikan ujian?`
            : "Apakah Anda yakin ingin menyelesaikan ujian?";

        if (!confirm(confirmationMessage)) return;

        try {
            examSubmitted = true;
            clearInterval(timerInterval);
            const timeTaken = EXAM_DURATION_SECONDS - remainingTime;

            const res = await fetch('api/submit_exam.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ exam_id: currentExamId, answers: userAnswers, time_taken_seconds: timeTaken })
            });

            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await res.text();
                alert('Gagal menyimpan hasil: server tidak merespon JSON. Cek console/network.');
                console.error('submit_exam non-json response:', txt);
                return;
            }

            const result = await res.json();
            if (result.success) {
                submissionId = result.submission_id;
                document.getElementById('result-greeting').textContent = `Selamat, ${escapeHtml(username)}!`;
                document.getElementById('score-number').textContent = String(result.score);
                document.getElementById('score-percentage').textContent = `${result.score}% Benar`;
                document.getElementById('correct-count').textContent = String(result.correct_count);
                document.getElementById('incorrect-count').textContent = String(result.incorrect_count);
                document.getElementById('unanswered-count').textContent = String(result.unanswered_count);

                const timeTakenStr = new Date(timeTaken * 1000).toISOString().substr(11, 8);
                document.getElementById('time-taken').textContent = timeTakenStr;

                // visual score class
                const scoreCircle = document.getElementById('score-circle');
                if (scoreCircle) {
                    scoreCircle.classList.remove('excellent', 'good', 'average', 'poor');
                    if (result.score >= 90) scoreCircle.classList.add('excellent');
                    else if (result.score >= 70) scoreCircle.classList.add('good');
                    else if (result.score >= 50) scoreCircle.classList.add('average');
                    else scoreCircle.classList.add('poor');
                }

                // cleanup autosave & handlers
                await onExamSubmittedCleanup();

                showPage('result');
            } else {
                alert('Gagal menyimpan hasil: ' + (result.message || 'unknown'));
            }
        } catch (err) {
            console.error('submitExam error:', err);
            alert('Terjadi error saat menyelesaikan ujian. Silakan coba lagi.');
        }
    }

    // --------------------
    // Generate review / show pembahasan (defensive)
    // --------------------
    async function generateReview() {
        if (!submissionId) {
            alert("ID Hasil tidak ditemukan. Silakan kerjakan ulang.");
            return;
        }

        try {
            const response = await fetch(`api/get_review.php?id=${submissionId}`);
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                const text = await response.text();
                console.error('get_review returned non-json:', text);
                alert('Gagal memuat pembahasan. Server merespon non-JSON. Cek console/network.');
                return;
            }
            const result = await response.json();

            if (result.success) {
                // server returns discussion_text in reviewData.questions
                currentQuestions = result.reviewData.questions || [];
                userAnswers = currentQuestions.map(q => q.user_answer ?? null);
                currentReviewIndex = 0;
                loadReviewQuestion(0);
                showPage('review');
            } else {
                alert("Gagal memuat pembahasan: " + (result.message || 'unknown'));
            }
        } catch (e) {
            console.error('generateReview error:', e);
            alert("Error koneksi saat memuat pembahasan: " + e.message);
        }
    }

    // --------------------
    // Build question navigation
    // --------------------
    function buildQuestionNav() {
        const navContainer = document.getElementById('question-nav');
        if (!navContainer) return;
        navContainer.innerHTML = currentQuestions.map((_, i) =>
            `<button type="button" class="nav-btn" data-index="${i}">${i + 1}</button>`
        ).join('');
        navContainer.addEventListener('click', (e) => {
            if (e.target.matches('.nav-btn')) {
                loadQuestion(parseInt(e.target.dataset.index, 10));
            }
        });
    }

    // --------------------
    // Load question (DO NOT show discussion here)
    // --------------------
    function loadQuestion(index) {
        currentQuestionIndex = index;
        const q = currentQuestions[index];
        if (!q) return;

        const contextEl = document.getElementById('question-context');
        document.getElementById('question-number').textContent = `Soal Nomor ${index + 1} dari ${currentQuestions.length}`;

        if (q.context) {
            if (contextEl) { contextEl.style.display = 'block'; contextEl.textContent = q.context; }
        } else {
            if (contextEl) { contextEl.style.display = 'none'; contextEl.textContent = ''; }
        }

        const questionTextEl = document.getElementById('question-text');
        if (questionTextEl) questionTextEl.textContent = q.question_text || '';

        const questionContentEl = document.getElementById("question-content");
        // Remove any old image
        const oldImg = questionContentEl ? questionContentEl.querySelector('.question-image') : null;
        if (oldImg) oldImg.remove();
        if (q.question_image_url && questionContentEl) {
            const img = document.createElement('img');
            img.src = `uploads/questions/${q.question_image_url}`;
            img.className = 'question-image';
            img.style.maxWidth = '100%';
            img.style.marginBottom = '1rem';
            questionContentEl.insertBefore(img, document.getElementById('options-container'));
        }

        // Remove leftover discussion elements (safety)
        if (questionContentEl) {
            const discussionEls = questionContentEl.querySelectorAll('.discussion-text, .pembahasan');
            discussionEls.forEach(el => el.remove());
        }

        const optionsContainer = document.getElementById('options-container');
        optionsContainer.innerHTML = '';
        (q.options || []).forEach(option => {
            const isChecked = userAnswers[index] === option.option_text;
            const optionEl = document.createElement('label');
            optionEl.className = 'option' + (isChecked ? ' selected' : '');
            // Use safe insertion for option text
            optionEl.innerHTML = `
                <input type="radio" name="answer" value="${escapeHtml(option.option_text)}" ${isChecked ? 'checked' : ''}>
                <span>${escapeHtml(option.option_text)}</span>
            `;
            optionEl.addEventListener('click', () => {
                selectAnswer(index, option.option_text);
                document.querySelectorAll('.option').forEach(opt => opt.classList.remove('selected'));
                optionEl.classList.add('selected');
            });
            optionsContainer.appendChild(optionEl);
        });

        updateNavAndButtons();
    }

    // --------------------
    // Select answer
    // --------------------
    function selectAnswer(index, answer) {
        userAnswers[index] = answer;
        if (doubtfulQuestions.has(index)) doubtfulQuestions.delete(index);
        updateNavAndButtons();
    }

    // --------------------
    // Toggle doubtful mark
    // --------------------
    function toggleDoubtful() {
        const btn = document.getElementById('doubtful-btn');
        if (doubtfulQuestions.has(currentQuestionIndex)) {
            doubtfulQuestions.delete(currentQuestionIndex);
            if (btn) btn.classList.remove('active');
        } else {
            doubtfulQuestions.add(currentQuestionIndex);
            if (btn) btn.classList.add('active');
        }
        updateNavAndButtons();
    }

    // --------------------
    // Update nav and prev/next buttons
    // --------------------
    function updateNavAndButtons() {
        const navButtons = document.querySelectorAll('.nav-btn');
        navButtons.forEach((btn, i) => {
            btn.className = 'nav-btn';
            if (userAnswers[i] !== null) btn.classList.add('answered');
            if (doubtfulQuestions.has(i)) btn.classList.add('doubtful');
            if (i === currentQuestionIndex) btn.classList.add('current');
        });

        const doubtfulBtn = document.getElementById('doubtful-btn');
        if (doubtfulBtn) doubtfulBtn.classList.toggle('active', doubtfulQuestions.has(currentQuestionIndex));

        const prevBtn = document.getElementById('prev-btn');
        if (prevBtn) prevBtn.disabled = currentQuestionIndex === 0;

        const nextBtn = document.getElementById('next-btn');
        if (nextBtn) nextBtn.disabled = currentQuestionIndex === currentQuestions.length - 1;
    }

    // --------------------
    // Timer
    // --------------------
    function startTimer(duration) {
        let timer = duration;
        remainingTime = duration;
        const timerEl = document.getElementById('timer');
        if (!timerEl) return;

        if (timerInterval) clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            const minutes = String(Math.floor(timer / 60)).padStart(2, '0');
            const seconds = String(timer % 60).padStart(2, '0');
            timerEl.textContent = `${minutes}:${seconds}`;
            remainingTime = timer;

            if (--timer < 0) {
                clearInterval(timerInterval);
                alert("Waktu habis! Ujian akan diselesaikan secara otomatis.");
                examSubmitted = true;
                // Ensure we try final save before submit (best-effort)
                saveProgress().finally(() => {
                    submitExam();
                });
            }
        }, 1000);
    }

    // --------------------
    // Visibility change (anti-cheat) -> NEW BEHAVIOR: save & logout when tab hidden
    // --------------------
    async function onVisibilityChangeHandler() {
        if (document.hidden && !examSubmitted && currentExamId) {
            // Best-effort save using sendBeacon (synchronous-ish)
            try {
                const payload = JSON.stringify({
                    exam_id: currentExamId,
                    answers: userAnswers,
                    remaining_time_seconds: remainingTime
                });
                if (navigator.sendBeacon) {
                    const blob = new Blob([payload], { type: 'application/json' });
                    navigator.sendBeacon('api/save_progress.php', blob);
                } else {
                    // fallback: fire-and-forget async
                    fetch('api/save_progress.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload })
                        .catch(e => console.warn('fallback save_progress failed', e));
                }
            } catch (e) {
                console.warn('visibility saveProgress failed', e);
            }

            // Logout and redirect after short delay
            setTimeout(() => {
                logoutParticipantAndRedirect();
            }, 300);
        }
    }

    // --------------------
    // beforeunload handler: best-effort save
    // --------------------
    function onBeforeUnloadHandler(e) {
        try {
            const payload = JSON.stringify({
                exam_id: currentExamId,
                answers: userAnswers,
                remaining_time_seconds: remainingTime
            });
            if (navigator.sendBeacon) {
                const blob = new Blob([payload], { type: 'application/json' });
                navigator.sendBeacon('api/save_progress.php', blob);
            } else {
                // not guaranteed, but attempt
                fetch('api/save_progress.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload })
                    .catch(() => {});
            }
        } catch (err) {
            console.warn('beforeunload save failed', err);
        }
        // no return value needed
    }

    // --------------------
    // Review question renderer
    // --------------------
    function loadReviewQuestion(index) {
        if (index < 0) index = 0;
        if (index >= currentQuestions.length) index = currentQuestions.length - 1;
        currentReviewIndex = index;

        const reviewContent = document.getElementById('review-content');
        if (!reviewContent) return;
        const q = currentQuestions[index];
        const userAnswer = userAnswers[index];

        reviewContent.innerHTML = '';

        const navTop = document.createElement('div');
        navTop.className = 'review-nav-top';
        navTop.innerHTML = currentQuestions.map((question, i) => {
            const correctOpt = (question.options || []).find(opt => opt.is_correct)?.option_text;
            const isCorrect = userAnswers[i] === correctOpt;
            const isIncorrect = userAnswers[i] !== null && userAnswers[i] !== correctOpt;
            const classes = ['review-nav-btn', i === index ? 'active' : '', isCorrect ? 'correct' : '', isIncorrect ? 'incorrect' : ''].join(' ').trim();
            return `<button class="${classes}" data-index="${i}">${i + 1}</button>`;
        }).join('');
        reviewContent.appendChild(navTop);
        navTop.querySelectorAll('.review-nav-btn').forEach(btn => {
            btn.addEventListener('click', () => loadReviewQuestion(parseInt(btn.dataset.index, 10)));
        });

        const reviewItem = document.createElement('div');
        reviewItem.className = 'review-item two-column';

        const leftColumn = document.createElement('div');
        leftColumn.className = 'review-left';
        leftColumn.innerHTML = `
            ${q.context ? `<div class="question-context">${escapeHtml(q.context)}</div>` : ''}
            <p class="review-question"><strong>${index + 1}. ${escapeHtml(q.question_text)}</strong></p>
            ${q.question_image_url ? `<img src="uploads/questions/${escapeHtml(q.question_image_url)}" style="max-width:100%;">` : ''}
            <ul class="review-answer-list">
                ${(q.options || []).map(option => {
                    let className = '';
                    let icon = '<i class="bi bi-circle"></i>';
                    if (option.is_correct) {
                        className = 'correct';
                        icon = '<i class="bi bi-check-circle-fill"></i>';
                    } else if (option.option_text === userAnswer) {
                        className = 'incorrect';
                        icon = '<i class="bi bi-x-circle-fill"></i>';
                    }
                    return `<li class="${className}">${icon}<span style="margin-left:8px">${escapeHtml(option.option_text)}</span></li>`;
                }).join('')}
            </ul>
        `;

        const rightColumn = document.createElement('div');
        rightColumn.className = 'review-right';
        const correctOpt = (q.options || []).find(opt => opt.is_correct)?.option_text;
        const correctness = userAnswer === correctOpt ? 'Benar' : 'Salah';
        const colorClass = userAnswer === correctOpt ? 'correct' : 'incorrect';
        rightColumn.innerHTML = `
            <div class="discussion">
                <h3>Pembahasan soal:</h3>
                <p><strong>Jawaban yang benar adalah: ${escapeHtml(correctOpt || '-')}</strong></p>
                <div class="explanation-text">${q.discussion_text || 'Pembahasan tidak tersedia.'}</div>
                <div class="answer-feedback ${colorClass}">
                    <p>Jawaban kamu: <strong>${escapeHtml(userAnswer || 'Tidak dijawab')}</strong></p>
                    <p class="status"><strong>Status: ${correctness}</strong></p>
                </div>
            </div>
        `;

        reviewItem.appendChild(leftColumn);
        reviewItem.appendChild(rightColumn);
        reviewContent.appendChild(reviewItem);

        const bottomNav = document.createElement('div');
        bottomNav.className = 'review-navigation';
        bottomNav.innerHTML = `
            <button id="review-prev-btn" class="btn btn-secondary"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
            <span id="review-page-info">Soal ${index + 1} dari ${currentQuestions.length}</span>
            <button id="review-next-btn" class="btn btn-primary">Selanjutnya <i class="bi bi-chevron-right"></i></button>
        `;
        reviewContent.appendChild(bottomNav);

        const prevBtn = document.getElementById('review-prev-btn');
        const nextBtn = document.getElementById('review-next-btn');
        if (prevBtn) { prevBtn.disabled = index === 0; prevBtn.addEventListener('click', () => loadReviewQuestion(currentReviewIndex - 1)); }
        if (nextBtn) { nextBtn.disabled = index === (currentQuestions.length - 1); nextBtn.addEventListener('click', () => loadReviewQuestion(currentReviewIndex + 1)); }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // --------------------
    // Initialize event listeners
    // --------------------
    const loginForm = document.getElementById('login-form');
    if (loginForm) loginForm.addEventListener('submit', startExam);

    const nextBtn = document.getElementById('next-btn');
    if (nextBtn) nextBtn.addEventListener('click', () => loadQuestion(currentQuestionIndex + 1));

    const prevBtn = document.getElementById('prev-btn');
    if (prevBtn) prevBtn.addEventListener('click', () => loadQuestion(currentQuestionIndex - 1));

    const doubtfulBtn = document.getElementById('doubtful-btn');
    if (doubtfulBtn) doubtfulBtn.addEventListener('click', toggleDoubtful);

    const submitBtn = document.getElementById('submit-btn');
    if (submitBtn) submitBtn.addEventListener('click', submitExam);

    const reviewBtn = document.getElementById('review-btn');
    if (reviewBtn) reviewBtn.addEventListener('click', generateReview);

    const restartBtn = document.getElementById('restart-btn');
    if (restartBtn) restartBtn.addEventListener('click', () => location.reload());

    const backToHomeBtn = document.getElementById('back-to-home-btn');
    if (backToHomeBtn) backToHomeBtn.addEventListener('click', () => location.reload());

    // Toggle password icon (single)
    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            if (type === 'password') {
                togglePassword.classList.remove('bi-eye');
                togglePassword.classList.add('bi-eye-slash');
            } else {
                togglePassword.classList.remove('bi-eye-slash');
                togglePassword.classList.add('bi-eye');
            }
        });
    }

    // Load exams on login page
    if (pages.login && pages.login.classList.contains('active')) {
        loadExams();
    } else {
        // still attempt to load exams (safe)
        loadExams();
    }

    // --------------------
    // Autosave & server-sync functions (NEW)
    // --------------------
    async function saveProgress() {
        if (!currentExamId) return { success: false, message: 'No active exam' };
        try {
            const payload = {
                exam_id: currentExamId,
                answers: userAnswers,
                remaining_time_seconds: remainingTime
            };
            const res = await fetch('api/save_progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await res.text();
                console.warn('save_progress returned non-json:', txt);
                return { success: false, message: 'Non-JSON response' };
            }
            return await res.json();
        } catch (err) {
            console.warn('saveProgress error:', err);
            return { success: false, message: err.message };
        }
    }

    function startAutosave() {
        stopAutosave();
        autosaveIntervalId = setInterval(() => {
            saveProgress().then(r => {
                if (!r.success) console.debug('Autosave warn:', r.message);
            }).catch(e => console.debug('Autosave exception:', e));
        }, AUTOSAVE_INTERVAL_MS);
    }

    function stopAutosave() {
        if (autosaveIntervalId) {
            clearInterval(autosaveIntervalId);
            autosaveIntervalId = null;
        }
    }

    // Logout participant endpoint + redirect to login
    async function logoutParticipantAndRedirect() {
        try {
            // best-effort save (async)
            await saveProgress().catch(() => { /* ignore */ });
        } catch (e) {
            console.warn('save before logout failed', e);
        } finally {
            // call logout endpoint if exists
            try {
                await fetch('api/logout_participant.php', { method: 'POST' }).catch(() => {});
            } catch (e) { /* ignore */ }
            // redirect to index/login
            window.location.href = 'index.php';
        }
    }

    // Cleanup after exam submission
    async function onExamSubmittedCleanup() {
        stopAutosave();
        try {
            document.removeEventListener('visibilitychange', onVisibilityChangeHandler);
            window.removeEventListener('beforeunload', onBeforeUnloadHandler);
        } catch (e) { /* ignore */ }
    }

    // --------------------
    // Utility functions
    // --------------------
    // saveProgress: kirim currentAnswers dan remainingTime ke server
    async function saveProgress() {
        if (!currentExamId) return { success:false, message:'No active exam' };
        try {
            const payload = {
                exam_id: currentExamId,
                answers: userAnswers,
                remaining_time_seconds: remainingTime,
                last_question_index: currentQuestionIndex
            };
            const res = await fetch('api/save_progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await res.text();
                console.warn('save_progress non-json:', txt);
                return { success:false, message:'Non-JSON response' };
            }
            return await res.json();
        } catch (e) {
            console.warn('saveProgress error:', e);
            return { success:false, message: e.message };
        }
    }


    async function safeJsonResponse(response) {
        const ct = response.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
            const text = await response.text();
            return { success: false, __raw: text, message: 'Server did not return JSON' };
        }
        try {
            const j = await response.json();
            return j;
        } catch (e) {
            return { success: false, message: 'Failed parse JSON: ' + e.message };
        }
    }

    function escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return '';
        return String(unsafe)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Expose some internals for debug or external use
    window._saveProgress = saveProgress;
    window._startAutosave = startAutosave;
    window._stopAutosave = stopAutosave;
    window._logoutParticipantAndRedirect = logoutParticipantAndRedirect;
    window._onExamSubmittedCleanup = onExamSubmittedCleanup;
    window._safeJsonResponse = safeJsonResponse;

    // End of DOMContentLoaded
});

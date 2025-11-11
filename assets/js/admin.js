// assets/js/admin.js (FULL - Dashboard Admin, Tokens, Uploads, Explanations, Delete Question, Delete Exam)
// Author: ChatGPT-assisted patch
document.addEventListener("DOMContentLoaded", () => {

    // ---------------------------
    // 1) ADMIN LOGIN
    // ---------------------------
    const loginForm = document.getElementById("admin-login-form");
    if (loginForm) {
        loginForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const username = document.getElementById("admin-username").value.trim();
            const password = document.getElementById("admin-password").value;
            const errorEl = document.getElementById("admin-login-error");
            if (errorEl) errorEl.textContent = "";

            try {
                const res = await fetch("api/admin_login.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ username, password })
                });
                const ct = res.headers.get('content-type') || '';
                if (!ct.includes('application/json')) {
                    const txt = await res.text();
                    throw new Error("Server tidak merespon JSON: " + txt);
                }
                const j = await res.json();
                if (j.success) {
                    location.reload();
                } else {
                    if (errorEl) errorEl.textContent = j.message || "Login gagal";
                }
            } catch (err) {
                if (errorEl) errorEl.textContent = "Error koneksi: " + err.message;
            }
        });
    }

    // ---------------------------
    // 2) DASHBOARD INITIALIZATION
    // ---------------------------
    const dashboard = document.getElementById("admin-dashboard-page");
    if (dashboard) {
        // Tab switching
        const tabButtons = document.querySelectorAll(".tab-btn");
        const tabContents = document.querySelectorAll(".admin-tab-content");

        tabButtons.forEach(btn => {
            btn.addEventListener("click", () => {
                tabButtons.forEach(b => b.classList.replace("btn-primary", "btn-secondary"));
                tabContents.forEach(c => c.style.display = "none");
                btn.classList.replace("btn-secondary", "btn-primary");
                document.getElementById(btn.dataset.tab).style.display = "block";
            });
        });

        // Wire up forms and buttons
        const createExamForm = document.getElementById("create-exam-form");
        if (createExamForm) createExamForm.addEventListener("submit", createExamHandler);

        const uploadUsersForm = document.getElementById("upload-users-form");
        if (uploadUsersForm) uploadUsersForm.addEventListener("submit", uploadUsersHandler);

        const genRandomBtn = document.getElementById("generate-random-token");
        if (genRandomBtn) genRandomBtn.addEventListener("click", () => {
            const tokenInput = document.getElementById("token-code");
            if (tokenInput) tokenInput.value = Math.random().toString(36).substring(2, 8).toUpperCase();
        });

        const genTokenForm = document.getElementById("generate-token-form");
        if (genTokenForm) genTokenForm.addEventListener("submit", generateTokenHandler);

        // Upload questions modal logic
        const modal = document.getElementById("upload-modal");
        const closeModal = document.getElementById("close-modal");
        if (closeModal) closeModal.onclick = () => { if (modal) modal.style.display = "none"; };
        window.addEventListener("click", (e) => { if (e.target === modal) modal.style.display = "none"; });
        const uploadQuestionsForm = document.getElementById("upload-questions-form");
        if (uploadQuestionsForm) uploadQuestionsForm.addEventListener("submit", uploadQuestionsHandler);

        // Explanations modal close buttons
        const closeExplanationsBtn = document.getElementById('close-explanations-btn');
        const closeExplanationsX = document.getElementById('close-explanations-modal');
        if (closeExplanationsBtn) closeExplanationsBtn.addEventListener('click', () => document.getElementById('explanations-modal').style.display = 'none');
        if (closeExplanationsX) closeExplanationsX.addEventListener('click', () => document.getElementById('explanations-modal').style.display = 'none');

        // Save explanations handled via delegated click listener below

        // Load initial data
        loadDashboardData();
    }

    // ---------------------------
    // 3) FUNCTIONS: Handlers
    // ---------------------------
    async function createExamHandler(e) {
        e.preventDefault();
        const name = document.getElementById("exam-name").value.trim();
        const duration = document.getElementById("exam-duration").value;
        const attempt = document.getElementById("exam-attempt").value;
        try {
            const r = await fetch("api/create_exam.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ name, duration, attempt })
            });
            const j = await parseJsonResponse(r);
            if (j.success) {
                loadDashboardData();
                e.target.reset();
            } else alert("Gagal membuat ujian: " + (j.message || 'unknown'));
        } catch (err) { alert("Error createExam: " + err.message); }
    }

    async function uploadUsersHandler(e) {
        e.preventDefault();
        const fileInput = document.getElementById("users-file");
        const statusEl = document.getElementById("users-upload-status");
        if (!fileInput || fileInput.files.length === 0) {
            if (statusEl) statusEl.textContent = "Pilih file CSV terlebih dahulu.";
            return;
        }
        const formData = new FormData();
        formData.append("users_csv", fileInput.files[0]);
        if (statusEl) statusEl.textContent = "Mengupload...";
        try {
            const r = await fetch("api/upload_users.php", { method: "POST", body: formData });
            const j = await parseJsonResponse(r);
            if (j.success) {
                if (statusEl) statusEl.textContent = `Sukses! ${j.imported} peserta ditambahkan, ${j.skipped} dilewati.`;
                e.target.reset();
                loadDashboardData();
            } else {
                if (statusEl) statusEl.textContent = "Error: " + (j.message || 'unknown');
            }
        } catch (err) {
            if (statusEl) statusEl.textContent = "Error koneksi: " + err.message;
        }
    }

    async function generateTokenHandler(e) {
        e.preventDefault();
        const exam_id = document.getElementById("token-exam-select").value;
        const token_code = document.getElementById("token-code").value.trim().toUpperCase();
        try {
            const r = await fetch("api/generate_token.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ exam_id, token_code })
            });
            const j = await parseJsonResponse(r);
            if (j.success) {
                loadDashboardData();
                e.target.reset();
            } else alert("Gagal buat token: " + (j.message || 'unknown'));
        } catch (err) { alert("Error generate token: " + err.message); }
    }

    async function uploadQuestionsHandler(e) {
        e.preventDefault();
        const statusEl = document.getElementById("question-upload-status");
        const uploadForm = document.getElementById("upload-questions-form");
        const formData = new FormData(uploadForm);
        if (statusEl) statusEl.textContent = "Mengupload... Ini mungkin butuh waktu lama.";
        try {
            const r = await fetch("api/upload_questions.php", { method: "POST", body: formData });
            const j = await parseJsonResponse(r);
            if (j.success) {
                if (statusEl) statusEl.textContent = `Sukses! ${j.imported} soal diimpor.`;
                loadDashboardData();
                setTimeout(() => {
                    const modal = document.getElementById("upload-modal");
                    if (modal) modal.style.display = "none";
                    uploadForm.reset();
                    if (statusEl) statusEl.textContent = "";
                }, 1500);
            } else {
                if (statusEl) statusEl.textContent = "Error: " + (j.message || 'unknown');
            }
        } catch (err) {
            if (statusEl) statusEl.textContent = "Error koneksi: " + err.message;
        }
    }

    // ---------------------------
    // 4) MAIN: loadDashboardData
    // ---------------------------
    async function loadDashboardData(resultFilterExamId = 'all') {
        try {
            const response = await fetch(`api/get_admin_data.php?result_filter=${encodeURIComponent(resultFilterExamId)}&t=${Date.now()}`);
            const data = await parseJsonResponse(response);
            if (!data.success) {
                alert("Gagal memuat data dashboard: " + (data.message || 'unknown'));
                return;
            }

            // 1. Exams table
            const examsTableBody = document.getElementById("exams-table-body");
            examsTableBody.innerHTML = "";
            data.exams.forEach(exam => {
                examsTableBody.innerHTML += `
                    <tr>
                        <td style="padding: 10px;">${escapeHtml(exam.exam_name)}</td>
                        <td style="padding: 10px;">${escapeHtml(String(exam.duration_minutes))} Menit</td>
                        <td style="padding: 10px;">${escapeHtml(String(exam.question_count))} Soal</td>
                        <td style="padding: 10px; display: flex; gap: 5px;">
                            <button class="btn btn-primary" onclick="openUploadModal(${exam.id}, '${escapeSingle(exam.exam_name)}')">
                                <i class="bi bi-upload"></i> Upload Soal
                            </button>
                            <button class="btn btn-secondary" onclick="openExplanationsModal(${exam.id}, '${escapeSingle(exam.exam_name)}')">
                                ✍️ Kelola Pembahasan
                            </button>
                            <button class="btn btn-danger" onclick="deleteExam(${exam.id}, '${escapeSingle(exam.exam_name)}')">
                                <i class="bi bi-trash"></i> Hapus Ujian
                            </button>
                        </td>
                    </tr>
                `;
            });

            // 2. Dropdowns
            const tokenExamSelect = document.getElementById("token-exam-select");
            const resultExamFilter = document.getElementById("result-exam-filter");
            tokenExamSelect.innerHTML = "<option value=''>-- Pilih Ujian --</option>";
            resultExamFilter.innerHTML = "<option value='all'>Semua Ujian</option>";
            data.exams.forEach(exam => {
                tokenExamSelect.innerHTML += `<option value="${exam.id}">${escapeHtml(exam.exam_name)}</option>`;
                resultExamFilter.innerHTML += `<option value="${exam.id}">${escapeHtml(exam.exam_name)}</option>`;
            });
            resultExamFilter.value = resultFilterExamId;

            // 3. Tokens table
            const tokensTableBody = document.getElementById("tokens-table-body");
            tokensTableBody.innerHTML = "";
            data.tokens.forEach(token => {
                const isActive = parseInt(token.is_active, 10) === 1;
                const status = isActive ? '<span style="color: green; font-weight: bold;">Aktif</span>' : '<span style="color: red; font-weight: bold;">Nonaktif</span>';
                const buttonText = isActive ? 'Nonaktifkan' : 'Aktifkan';
                const buttonClass = isActive ? 'btn-danger' : 'btn-primary';
                const newStatus = isActive ? 0 : 1;

                tokensTableBody.innerHTML += `
                    <tr>
                        <td style="padding: 10px; font-weight: bold;">${escapeHtml(token.token_code)}</td>
                        <td style="padding: 10px;">${escapeHtml(token.exam_name)}</td>
                        <td style="padding: 10px;">${status}</td>
                        <td style="padding: 10px; display: flex; gap: 5px;">
                            <button class="btn ${buttonClass}" onclick="toggleTokenStatus(${token.id}, ${newStatus})">
                                ${buttonText}
                            </button>
                            <button class="btn btn-secondary" onclick="deleteToken(${token.id}, '${escapeSingle(token.token_code)}')">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>
                `;
            });

            // 4. Results
            const resultsTableBody = document.getElementById("results-table-body");
            resultsTableBody.innerHTML = "";
            data.results.forEach(res => {
                resultsTableBody.innerHTML += `
                    <tr>
                        <td style="padding: 10px;">${escapeHtml(res.full_name)}</td>
                        <td style="padding: 10px;">${escapeHtml(res.exam_name)}</td>
                        <td style="padding: 10px; font-weight: bold;">${escapeHtml(String(res.score))}</td>
                        <td style="padding: 10px;">${escapeHtml(new Date(res.submitted_at).toLocaleString('id-ID'))}</td>
                    </tr>
                `;
            });

            // 5. Users
            const usersTableBody = document.getElementById("users-table-body");
            usersTableBody.innerHTML = "";
            data.users.forEach(user => {
                usersTableBody.innerHTML += `
                    <tr>
                        <td style="padding: 10px;">${escapeHtml(user.username)}</td>
                        <td style="padding: 10px;">${escapeHtml(user.full_name)}</td>
                        <td style="padding: 10px; font-family: monospace;">${escapeHtml(user.password_hash)}</td>
                        <td style="padding: 10px;">
                            <button class="btn btn-danger" onclick="deleteUser(${user.id}, '${escapeSingle(user.username)}')">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>
                `;
            });

        } catch (err) {
            alert("Gagal memuat dashboard: " + err.message);
        }
    }

    // ---------------------------
    // 5) TOKEN / USER / DELETE ACTIONS (global functions used inline in HTML)
    // ---------------------------
    window.toggleTokenStatus = async function(tokenId, newStatus) {
        const action = newStatus === 1 ? 'mengaktifkan' : 'menonaktifkan';
        if (!confirm(`Apakah Anda yakin ingin ${action} token ini?`)) return;
        try {
            const r = await fetch('api/toggle_token.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ token_id: tokenId, new_status: newStatus })
            });
            const j = await parseJsonResponse(r);
            if (j.success) loadDashboardData(); else alert('Gagal mengubah status: ' + (j.message || 'unknown'));
        } catch (err) { alert('Error koneksi: ' + err.message); }
    };

    window.deleteToken = async function(tokenId, tokenCode) {
        if (!confirm(`Apakah Anda YAKIN ingin menghapus token "${tokenCode}" secara permanen?`)) return;
        try {
            const r = await fetch('api/delete_token.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ token_id: tokenId })
            });
            const j = await parseJsonResponse(r);
            if (j.success) loadDashboardData(); else alert('Gagal menghapus token: ' + (j.message || 'unknown'));
        } catch (err) { alert('Error koneksi: ' + err.message); }
    };

    window.deleteUser = async function(userId, username) {
        if (!confirm(`Apakah Anda YAKIN ingin menghapus peserta "${username}"? Aksi ini tidak bisa dibatalkan.`)) return;
        try {
            const r = await fetch('api/delete_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            });
            const j = await parseJsonResponse(r);
            if (j.success) loadDashboardData(); else alert('Gagal menghapus peserta: ' + (j.message || 'unknown'));
        } catch (err) { alert('Error koneksi: ' + err.message); }
    };

    // ---------------------------
    // 6) UPLOAD MODAL OPENER
    // ---------------------------
    window.openUploadModal = function(examId, examName) {
        const uploadExamInput = document.getElementById("upload-exam-id");
        if (uploadExamInput) uploadExamInput.value = examId;
        const uploadTitle = document.getElementById("upload-modal-title");
        if (uploadTitle) uploadTitle.textContent = `Upload Soal untuk: ${examName}`;
        const modal = document.getElementById("upload-modal");
        if (modal) modal.style.display = "flex";
    };

    // ---------------------------
    // 7) EXPLANATIONS: Open Modal & Load
    // ---------------------------
    window.openExplanationsModal = async function(examId, examName) {
        const modal = document.getElementById('explanations-modal');
        const title = document.getElementById('explanations-exam-name');
        const list = document.getElementById('explanations-list');
        if (!modal || !title || !list) {
            alert('Modal pembahasan tidak ditemukan di DOM.');
            return;
        }
        title.textContent = examName;
        list.innerHTML = '<p>Memuat soal...</p>';
        modal.style.display = 'flex';
        const saveBtn = document.getElementById('save-explanations-btn');
        if (saveBtn) saveBtn.dataset.examId = examId;
        await loadExplanationsForExam(examId);
    };

    // loadExplanationsForExam (robust + delete button)
    async function loadExplanationsForExam(examId) {
        const list = document.getElementById('explanations-list');
        if (!list) return;
        list.innerHTML = '<p>Memuat soal... (mungkin butuh beberapa detik)</p>';

        try {
            const r = await fetch(`api/get_questions_for_exam.php?exam_id=${encodeURIComponent(examId)}&t=${Date.now()}`);
            const ct = r.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await r.text();
                list.innerHTML = `<pre style="color: red; white-space: pre-wrap;">Server response (not JSON):\n${escapeHtml(txt)}</pre>`;
                return;
            }
            const data = await r.json();
            if (!data.success) {
                list.innerHTML = `<p style="color: red;">Gagal memuat soal: ${escapeHtml(data.message || 'unknown')}</p>`;
                return;
            }

            const questions = data.questions || [];
            if (!questions.length) {
                list.innerHTML = '<p>Tidak ada soal untuk ujian ini.</p>';
                return;
            }

            // Build UI
            list.innerHTML = '';
            questions.forEach((q, idx) => {
                const wrapper = document.createElement('div');
                wrapper.className = 'explanation-item card';
                wrapper.style.padding = '1rem';
                wrapper.style.marginBottom = '0.75rem';

                const header = document.createElement('div');
                header.style.display = 'flex';
                header.style.justifyContent = 'space-between';
                header.style.alignItems = 'center';

                const titleEl = document.createElement('strong');
                titleEl.textContent = `Soal ${idx+1} (ID: ${q.id})`;
                header.appendChild(titleEl);

                // delete button
                const delBtn = document.createElement('button');
                delBtn.className = 'btn btn-danger';
                delBtn.style.marginLeft = '10px';
                delBtn.textContent = 'Hapus Soal';
                delBtn.onclick = async () => {
                    if (!confirm(`Hapus soal ID ${q.id}? Aksi ini tidak dapat dikembalikan.`)) return;
                    try {
                        const rr = await fetch('api/delete_question.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({ question_id: q.id })
                        });
                        const ct2 = rr.headers.get('content-type') || '';
                        if (!ct2.includes('application/json')) {
                            const txt = await rr.text();
                            alert('Server tidak merespons JSON: ' + txt);
                            return;
                        }
                        const jr = await rr.json();
                        if (jr.success) {
                            alert('Soal dihapus.');
                            await loadExplanationsForExam(examId);
                            loadDashboardData();
                        } else {
                            alert('Gagal menghapus: ' + (jr.message || 'unknown'));
                        }
                    } catch (err) {
                        alert('Error koneksi: ' + err.message);
                    }
                };
                header.appendChild(delBtn);
                wrapper.appendChild(header);

                const soalEl = document.createElement('div');
                soalEl.style.margin = '0.5rem 0';
                soalEl.innerHTML = `<div style="font-weight:600;">${escapeHtml(q.question_text)}</div>`;
                if (q.question_image_url) {
                    soalEl.innerHTML += `<div style="margin-top:8px;"><img src="uploads/questions/${escapeHtml(q.question_image_url)}" style="max-width:320px; border-radius:6px;"></div>`;
                }
                wrapper.appendChild(soalEl);

                const opts = document.createElement('div');
                opts.style.marginBottom = '0.5rem';
                opts.innerHTML = (q.options || []).map(o => `<div style="margin-bottom:4px;"><small>${escapeHtml(o.option_text)}${o.is_correct ? ' ✅' : ''}</small></div>`).join('');
                wrapper.appendChild(opts);

                const ta = document.createElement('textarea');
                ta.className = 'explanation-textarea';
                ta.dataset.questionId = q.id;
                ta.style.width = '100%';
                ta.style.minHeight = '120px';
                ta.placeholder = 'Tulis pembahasan di sini...';
                ta.value = q.discussion_text || '';
                wrapper.appendChild(ta);

                list.appendChild(wrapper);
            });

            list.scrollTop = 0;

        } catch (err) {
            list.innerHTML = `<p style="color: red;">Error koneksi: ${escapeHtml(err.message)}</p>`;
        }
    }

    // Save explanations (delegated, so we can bind before modal exists)
    document.addEventListener('click', async (ev) => {
        if (ev.target && ev.target.id === 'save-explanations-btn') {
            const saveBtn = ev.target;
            const examId = saveBtn.dataset.examId;
            if (!examId) { alert('Exam ID tidak tersedia.'); return; }
            const textareas = Array.from(document.querySelectorAll('.explanation-textarea'));
            const payload = textareas.map(ta => ({ question_id: ta.dataset.questionId, discussion_text: ta.value }));

            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan...';
            try {
                const r = await fetch('api/update_explanations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ exam_id: examId, items: payload })
                });
                const j = await parseJsonResponse(r);
                if (j.success) {
                    alert('Pembahasan berhasil disimpan.');
                    loadDashboardData();
                } else {
                    alert('Gagal simpan: ' + (j.message || 'unknown'));
                }
            } catch (err) {
                alert('Error koneksi: ' + err.message);
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Simpan Pembahasan';
            }
        }
    });

    // ---------------------------
    // 8) UTIL: parseJsonResponse, escape helpers
    // ---------------------------
    async function parseJsonResponse(response) {
        const ct = response.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
            const txt = await response.text();
            // return a synthetic error object so caller can handle gracefully
            return { success: false, message: 'Server tidak merespon JSON. Response: ' + txt };
        }
        try {
            const j = await response.json();
            return j;
        } catch (err) {
            return { success: false, message: 'Failed parse JSON: ' + err.message };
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

    function escapeSingle(s) {
        if (!s) return '';
        return String(s).replace(/'/g, "\\'");
    }

    // ---------------------------
    // 9) DELETE EXAM - global function
    // ---------------------------
    window.deleteExam = async function(examId, examName) {
        if (!confirm(`Hapus ujian "${examName}" beserta seluruh soal, token, dan hasilnya? Tindakan ini tidak bisa dibatalkan.`)) {
            return;
        }

        try {
            const r = await fetch('api/delete_exam.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ exam_id: examId })
            });

            const ct = r.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                const txt = await r.text();
                alert('Server tidak merespon JSON: ' + txt);
                return;
            }

            const j = await r.json();
            if (j.success) {
                alert('Ujian berhasil dihapus.');
                loadDashboardData();
            } else {
                alert('Gagal hapus ujian: ' + (j.message || 'unknown'));
            }
        } catch (err) {
            alert('Error koneksi: ' + err.message);
        }
    };

}); // end DOMContentLoaded

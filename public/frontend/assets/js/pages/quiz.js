import {
  getQuizzes,
  startQuizAttempt,
  saveQuizAnswer,
  submitQuizAttempt,
  getQuizAttemptResult,
  getQuizHistory,
} from '../api/quiz.js';
import { initLayout } from '../ui/layout.js';
import { buildLoginUrl } from '../auth/guard.js';
import { getPlanetMeta, escapeHtml } from '../utils/planets.js';

const root = document.getElementById('quiz-root');
const params = new URLSearchParams(location.search);
const quizSlug = params.get('slug');
const attemptIdParam = params.get('attemptId');

const auth = await initLayout({ activeKey: 'quiz' });
let timerHandle = null;

if (attemptIdParam) {
  if (!auth) {
    location.replace(buildLoginUrl());
  } else {
    await renderAttemptResult(attemptIdParam);
  }
} else if (quizSlug) {
  if (!auth) {
    location.replace(buildLoginUrl());
  } else {
    await startAndRunHud(quizSlug);
  }
} else {
  await renderLobby('list');
}

async function renderLobby(activeTab = 'list') {
  clearInterval(timerHandle);
  root.innerHTML = `
    <section class="quiz-hero">
      <div class="container">
        <h1 class="display-heading">SPACE QUIZ CHALLENGE</h1>
        <p>Uji pemahamanmu di setiap sektor Tata Surya. Kumpulkan XP terbaikmu dan raih badge pencapaian di halaman Profile.</p>
        <div class="quiz-tabs">
          <button type="button" class="quiz-tab ${activeTab === 'list' ? 'is-active' : ''}" id="tab-list">Daftar Quiz Sektor</button>
          <button type="button" class="quiz-tab ${activeTab === 'history' ? 'is-active' : ''}" id="tab-history">Riwayat Quiz</button>
        </div>
      </div>
    </section>
    <section class="container" id="quiz-lobby-content">
      <p style="padding:36px 0;color:var(--text-muted);">Memuat data...</p>
    </section>
  `;

  document.getElementById('tab-list').addEventListener('click', () => renderLobby('list'));
  document.getElementById('tab-history').addEventListener('click', () => renderLobby('history'));

  const content = document.getElementById('quiz-lobby-content');

  if (activeTab === 'history') {
    if (!auth) {
      content.innerHTML = `
        <div style="padding:48px 0;text-align:center;">
          <p style="color:var(--text-muted);margin-bottom:18px;">Masuk terlebih dahulu untuk melihat riwayat pengerjaan quiz dan skor terbaik Anda.</p>
          <a class="btn-primary" href="${escapeHtml(buildLoginUrl('quiz.html'))}">Login Sekarang</a>
        </div>
      `;
      return;
    }

    try {
      const { data } = await getQuizHistory({ limit: 20 }, auth.token);
      const rows = data?.history || [];
      if (!rows.length) {
        content.innerHTML = `<p style="padding:48px 0;color:var(--text-muted);">Belum ada riwayat quiz yang diselesaikan.</p>`;
        return;
      }
      content.innerHTML = `
        <div class="history-list">
          ${rows.map((r) => `
            <div class="history-row">
              <div>
                <strong>${escapeHtml(r.quiz_title)}</strong>
                <div style="font-size:13px;color:var(--text-muted);margin-top:4px;">
                  Skor: ${escapeHtml(r.score_percentage)}% (${escapeHtml(r.correct_count)}/${escapeHtml(r.total_questions)} benar) • ${escapeHtml(r.xp_earned)} XP • Streak ${escapeHtml(r.max_streak)}
                </div>
              </div>
              <div style="display:flex;align-items:center;gap:10px;">
                <span class="badge-chip ${r.passed ? 'is-done' : 'is-muted'}">${r.passed ? 'Lulus' : 'Belum Lulus'}</span>
                <a class="btn-secondary" href="quiz.html?attemptId=${encodeURIComponent(r.attempt_id)}">Pembahasan</a>
              </div>
            </div>
          `).join('')}
        </div>
      `;
    } catch (error) {
      content.innerHTML = `<div class="alert-banner" style="margin-top:24px;">${escapeHtml(error.message)}</div>`;
    }
    return;
  }

  try {
    const { data } = await getQuizzes({}, auth?.token || null);
    const quizzes = data?.quizzes || [];
    content.innerHTML = `
      <div class="quiz-grid">
        ${quizzes.map((q) => {
          const meta = getPlanetMeta(q.material?.slug || 'bumi');
          const best = q.user_best;
          return `
            <article class="quiz-card">
              <img class="quiz-thumb" src="${escapeHtml(meta.globeImg)}" alt="${escapeHtml(q.title)}">
              <div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                  <h2 style="margin:0;">${escapeHtml(q.title)}</h2>
                  ${best ? `<span class="badge-chip ${best.passed ? 'is-done' : ''}">Terbaik: ${escapeHtml(best.best_score_percentage)}% (${escapeHtml(best.best_xp)} XP)</span>` : ''}
                </div>
                <p>${escapeHtml(q.description)}</p>
                <div class="quiz-meta-row">
                  <span class="quiz-meta-pill">${escapeHtml(q.questions_count)} Soal</span>
                  <span class="quiz-meta-pill">${escapeHtml(q.time_limit_minutes || 15)} Menit</span>
                  <span class="quiz-meta-pill">Lulus ≥ ${escapeHtml(q.passing_score)}%</span>
                  <span class="quiz-meta-pill">Maks ${escapeHtml(q.total_possible_xp)} XP</span>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                  <button type="button" class="btn-primary start-quiz-btn" data-slug="${escapeHtml(q.slug)}">
                    ${best ? 'Kerjakan Lagi' : 'Mulai Quiz'}
                  </button>
                  ${q.material?.slug ? `<a class="btn-secondary" href="planetarium.html?slug=${encodeURIComponent(q.material.slug)}">Pelajari Materi</a>` : ''}
                </div>
              </div>
            </article>
          `;
        }).join('')}
      </div>
    `;

    content.querySelectorAll('.start-quiz-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetSlug = btn.dataset.slug;
        if (!auth) {
          location.href = buildLoginUrl(`quiz.html?slug=${encodeURIComponent(targetSlug)}`);
          return;
        }
        history.pushState(null, '', `quiz.html?slug=${encodeURIComponent(targetSlug)}`);
        startAndRunHud(targetSlug);
      });
    });
  } catch (error) {
    content.innerHTML = `<div class="alert-banner" style="margin-top:24px;">${escapeHtml(error.message)}</div>`;
  }
}

async function startAndRunHud(slug) {
  clearInterval(timerHandle);
  root.innerHTML = `<div class="container hud-shell"><p style="color:var(--text-muted);">Menyiapkan sesi quiz...</p></div>`;

  try {
    const { data } = await startQuizAttempt(slug, auth.token);
    const { attempt, quiz, questions, saved_answers: savedList } = data;
    const answers = new Map();
    (savedList || []).forEach((item) => {
      answers.set(item.question_id, {
        selected_option_id: item.selected_option_id,
        is_skipped: Boolean(item.is_skipped),
      });
    });

    let currentIndex = 0;
    const firstUnanswered = questions.findIndex((q) => !answers.has(q.id));
    if (firstUnanswered >= 0) currentIndex = firstUnanswered;

    const renderQuestion = (alertMsg = '') => {
      const q = questions[currentIndex];
      const saved = answers.get(q.id) || { selected_option_id: null, is_skipped: false };

      root.innerHTML = `
        <section class="container hud-shell">
          <div class="hud-topbar">
            <div>
              <span class="badge-chip">${escapeHtml(quiz.sector_name || 'ASTRONET QUIZ')}</span>
              <h1 style="margin:6px 0 0;font-size:22px;">${escapeHtml(quiz.title)}</h1>
            </div>
            <div style="display:flex;align-items:center;gap:12px;">
              <span class="hud-timer" id="hud-timer">--:--</span>
              <button type="button" class="btn-secondary" id="hud-submit-now">Submit Quiz</button>
            </div>
          </div>

          <div id="hud-alert" class="alert-banner" ${alertMsg ? '' : 'hidden'}>${escapeHtml(alertMsg)}</div>

          <div class="hud-nav-dots" aria-label="Navigasi nomor soal">
            ${questions.map((item, idx) => {
              const st = answers.get(item.id);
              const cls = [
                'hud-dot',
                idx === currentIndex ? 'is-current' : '',
                st && !st.is_skipped && st.selected_option_id ? 'is-answered' : '',
                st && st.is_skipped ? 'is-skipped' : '',
              ].filter(Boolean).join(' ');
              return `<button type="button" class="${cls}" data-idx="${idx}">${idx + 1}</button>`;
            }).join('')}
          </div>

          <article class="hud-question-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
              <span style="font-size:13px;color:var(--text-muted);font-weight:700;">SOAL ${currentIndex + 1} DARI ${questions.length}</span>
              <div style="display:flex;gap:8px;">
                <span class="badge-chip is-muted">${escapeHtml((q.difficulty || '').toUpperCase())}</span>
                <span class="badge-chip">+${escapeHtml(q.xp_reward)} XP</span>
              </div>
            </div>

            <p class="hud-q-text">${escapeHtml(q.question_text)}</p>

            <div class="options-list">
              ${q.options.map((opt) => {
                const selected = saved.selected_option_id === opt.id && !saved.is_skipped;
                return `
                  <button type="button" class="option-btn ${selected ? 'is-selected' : ''}" data-opt-id="${opt.id}">
                    <span class="option-key">${escapeHtml(opt.option_key)}</span>
                    <span>${escapeHtml(opt.option_text)}</span>
                  </button>
                `;
              }).join('')}
            </div>

            <div class="hud-controls">
              <div style="display:flex;gap:10px;">
                <button type="button" class="btn-secondary" id="btn-prev" ${currentIndex === 0 ? 'disabled' : ''}>← Sebelumnya</button>
                <button type="button" class="btn-secondary" id="btn-skip">Lewati Soal</button>
              </div>
              <button type="button" class="btn-primary" id="btn-lock-next">
                ${currentIndex === questions.length - 1 ? 'Kunci Jawaban & Submit' : 'Kunci Jawaban & Lanjut →'}
              </button>
            </div>
          </article>
        </section>
      `;

      const showHudAlert = (msg) => {
        const box = document.getElementById('hud-alert');
        box.textContent = msg;
        box.hidden = !msg;
      };

      let pendingOptionId = saved.is_skipped ? null : saved.selected_option_id;

      root.querySelectorAll('.option-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          pendingOptionId = Number(btn.dataset.optId);
          root.querySelectorAll('.option-btn').forEach((b) => b.classList.remove('is-selected'));
          btn.classList.add('is-selected');
          showHudAlert('');
        });
      });

      root.querySelectorAll('.hud-dot').forEach((dot) => {
        dot.addEventListener('click', () => {
          currentIndex = Number(dot.dataset.idx);
          renderQuestion();
        });
      });

      document.getElementById('btn-prev')?.addEventListener('click', () => {
        if (currentIndex > 0) {
          currentIndex -= 1;
          renderQuestion();
        }
      });

      document.getElementById('btn-skip').addEventListener('click', async (e) => {
        const btn = e.currentTarget;
        btn.disabled = true;
        try {
          await saveQuizAnswer(attempt.attempt_id, {
            question_id: q.id,
            selected_option_id: null,
            is_skipped: true,
          }, auth.token);
          answers.set(q.id, { selected_option_id: null, is_skipped: true });
          if (currentIndex < questions.length - 1) {
            currentIndex += 1;
            renderQuestion();
          } else {
            await finalizeAttempt(attempt.attempt_id);
          }
        } catch (error) {
          showHudAlert(error.message);
          btn.disabled = false;
        }
      });

      document.getElementById('btn-lock-next').addEventListener('click', async (e) => {
        if (!pendingOptionId) {
          showHudAlert('Pilih salah satu opsi jawaban terlebih dahulu, atau klik "Lewati Soal".');
          return;
        }
        const btn = e.currentTarget;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
        try {
          await saveQuizAnswer(attempt.attempt_id, {
            question_id: q.id,
            selected_option_id: pendingOptionId,
            is_skipped: false,
          }, auth.token);
          answers.set(q.id, { selected_option_id: pendingOptionId, is_skipped: false });
          if (currentIndex < questions.length - 1) {
            currentIndex += 1;
            renderQuestion();
          } else {
            await finalizeAttempt(attempt.attempt_id);
          }
        } catch (error) {
          showHudAlert(error.message);
          btn.disabled = false;
          btn.textContent = currentIndex === questions.length - 1 ? 'Kunci Jawaban & Submit' : 'Kunci Jawaban & Lanjut →';
        }
      });

      document.getElementById('hud-submit-now').addEventListener('click', () => finalizeAttempt(attempt.attempt_id));
      updateTimerUi();
    };

    const expiresTs = attempt.expires_at ? new Date(attempt.expires_at.replace(' ', 'T') + '+07:00').getTime() : null;
    const updateTimerUi = () => {
      const el = document.getElementById('hud-timer');
      if (!el || !expiresTs) return;
      const diffSec = Math.max(0, Math.floor((expiresTs - Date.now()) / 1000));
      const mm = String(Math.floor(diffSec / 60)).padStart(2, '0');
      const ss = String(diffSec % 60).padStart(2, '0');
      el.textContent = `${mm}:${ss}`;
      el.classList.toggle('is-urgent', diffSec <= 60);
      if (diffSec === 0) {
        clearInterval(timerHandle);
        finalizeAttempt(attempt.attempt_id);
      }
    };

    renderQuestion();
    if (expiresTs) {
      timerHandle = setInterval(updateTimerUi, 1000);
    }
  } catch (error) {
    root.innerHTML = `
      <div class="container hud-shell">
        <div class="alert-banner">${escapeHtml(error.message || 'Gagal memulai quiz.')}</div>
        <a class="btn-secondary" href="quiz.html">Kembali ke Daftar Quiz</a>
      </div>
    `;
  }
}

async function finalizeAttempt(attemptId) {
  clearInterval(timerHandle);
  root.innerHTML = `<div class="container hud-shell"><p style="color:var(--text-muted);">Menghitung skor dan menyimpan XP...</p></div>`;
  try {
    const { data } = await submitQuizAttempt(attemptId, {}, auth.token);
    history.replaceState(null, '', `quiz.html?attemptId=${encodeURIComponent(attemptId)}`);
    paintResult(data);
  } catch (error) {
    root.innerHTML = `
      <div class="container hud-shell">
        <div class="alert-banner">${escapeHtml(error.message || 'Gagal menyubmit quiz.')}</div>
        <a class="btn-secondary" href="quiz.html">Kembali ke Daftar Quiz</a>
      </div>
    `;
  }
}

async function renderAttemptResult(attemptId) {
  clearInterval(timerHandle);
  root.innerHTML = `<div class="container hud-shell"><p style="color:var(--text-muted);">Memuat hasil quiz...</p></div>`;
  try {
    const { data } = await getQuizAttemptResult(attemptId, auth.token);
    paintResult(data);
  } catch (error) {
    root.innerHTML = `
      <div class="container hud-shell">
        <div class="alert-banner">${escapeHtml(error.message || 'Hasil quiz tidak ditemukan.')}</div>
        <a class="btn-secondary" href="quiz.html">Kembali ke Daftar Quiz</a>
      </div>
    `;
  }
}

function paintResult(data) {
  const { attempt, quiz, review = [] } = data;
  document.title = `Hasil ${quiz?.title || 'Quiz'} | Astronet`;

  root.innerHTML = `
    <section class="container hud-shell">
      <div class="result-summary-card">
        <span class="badge-chip ${attempt.passed ? 'is-done' : 'is-muted'}">
          ${attempt.passed ? 'MISI BERHASIL • LULUS' : 'MISI SELESAI • BELUM LULUS'}
        </span>
        <h1 style="margin:14px 0 4px;">${escapeHtml(quiz?.title || 'Hasil Quiz')}</h1>
        <div class="result-score" style="color:${attempt.passed ? '#4ade80' : '#fbbf24'};">
          ${escapeHtml(attempt.score_percentage)}%
        </div>
        <p style="margin:0;color:var(--text-muted);">
          Passing score: ${escapeHtml(quiz?.passing_score || 70)}% • XP diperoleh: <strong>+${escapeHtml(attempt.xp_earned)} XP</strong>
        </p>

        <div class="result-stats">
          <div class="result-stat-box"><strong>${escapeHtml(attempt.correct_count)}</strong><span>Benar</span></div>
          <div class="result-stat-box"><strong>${escapeHtml(attempt.wrong_count)}</strong><span>Salah</span></div>
          <div class="result-stat-box"><strong>${escapeHtml(attempt.skipped_count)}</strong><span>Dilewati</span></div>
          <div class="result-stat-box"><strong>${escapeHtml(attempt.max_streak)}</strong><span>Max Streak</span></div>
        </div>

        <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
          ${quiz?.slug ? `<a class="btn-primary" href="quiz.html?slug=${encodeURIComponent(quiz.slug)}">Kerjakan Ulang</a>` : ''}
          <a class="btn-secondary" href="quiz.html">Daftar Quiz</a>
          <a class="btn-secondary" href="profile.html">Lihat Score Akhir</a>
        </div>
      </div>

      <h2 style="margin:0 0 16px;">Pembahasan Soal</h2>
      <div class="review-list">
        ${review.map((item, idx) => {
          const cls = item.is_skipped ? 'is-skipped' : item.is_correct ? 'is-correct' : 'is-wrong';
          const statusText = item.is_skipped ? 'Dilewati' : item.is_correct ? `Benar (+${item.xp_awarded} XP)` : 'Salah';
          return `
            <article class="review-item ${cls}">
              <div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:8px;flex-wrap:wrap;">
                <strong>Soal ${idx + 1}</strong>
                <span class="badge-chip ${item.is_correct ? 'is-done' : 'is-muted'}">${escapeHtml(statusText)}</span>
              </div>
              <p style="margin:0 0 10px;">${escapeHtml(item.question_text)}</p>
              <p style="margin:0 0 6px;font-size:13px;color:#cbd5e1;">
                Jawaban Anda: <strong>${item.selected_option ? `${escapeHtml(item.selected_option.option_key)}. ${escapeHtml(item.selected_option.option_text)}` : 'Tidak dijawab'}</strong>
              </p>
              <p style="margin:0 0 10px;font-size:13px;color:#86efac;">
                Jawaban Benar: <strong>${item.correct_option ? `${escapeHtml(item.correct_option.option_key)}. ${escapeHtml(item.correct_option.option_text)}` : '-'}</strong>
              </p>
              ${item.explanation ? `<p style="margin:0;font-size:13px;color:var(--text-muted);">${escapeHtml(item.explanation)}</p>` : ''}
            </article>
          `;
        }).join('')}
      </div>
    </section>
  `;
}

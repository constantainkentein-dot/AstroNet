import { logout } from '../api/auth.js';
import { getProfile, updateProfile, changePassword } from '../api/profile.js';
import { requireAuth } from '../auth/guard.js';
import { clearSession } from '../auth/session.js';
import { initLayout, updateHeaderLinks } from '../ui/layout.js';
import { escapeHtml } from '../utils/planets.js';

const root = document.getElementById('profile-root');
const navLinks = [
  { key: 'home', label: 'Home', href: 'index.html' },
  { key: 'articles', label: 'Article', href: 'articles.html' },
  { key: 'planetarium', label: 'Planetarium', href: 'index.html#planetarium' },
  { key: 'quiz', label: 'Quiz', href: 'quiz.html' },
  { key: 'about', label: 'Tentang Kami', href: '#tentang-kami' },
];

const layoutPromise = initLayout({ activeKey: 'profile', navLinks });
const auth = await requireAuth();
await layoutPromise;

if (auth) {
  await loadProfile();
}

async function loadProfile() {
  try {
    const { data } = await getProfile(auth.token);
    renderProfile(data);
  } catch (error) {
    root.innerHTML = `
      <div class="profile-frame">
        <div class="alert-banner">${escapeHtml(error.message || 'Gagal memuat profil.')}</div>
      </div>
    `;
  }
}

function renderProfile(data) {
  const { user, score_akhir: score, learning_summary: summary, badges = [] } = data;
  const attempts = score?.recent_attempts || [];

  root.innerHTML = `
    <section class="profile-frame">
      <div id="profile-alert" class="alert-banner" hidden></div>
      <div class="profile-grid">
        <!-- Left Card: Avatar, Account Edit & Logout -->
        <aside class="profile-left-card">
          <div class="avatar-circle">
            <img src="assets/img/rocket.svg" alt="Avatar Astronet">
          </div>
          <form id="profile-edit-form" novalidate>
            <div class="underline-field">
              <label for="prof-username">Username</label>
              <input id="prof-username" name="username" type="text" value="${escapeHtml(user.username)}" maxlength="30" required>
            </div>
            <div class="underline-field">
              <label for="prof-fullname">Nama Lengkap</label>
              <input id="prof-fullname" name="full_name" type="text" value="${escapeHtml(user.full_name || '')}" maxlength="100">
            </div>
            <div class="underline-field">
              <label for="prof-email">Email</label>
              <input id="prof-email" type="email" value="${escapeHtml(user.email)}" disabled>
            </div>
            <button type="submit" class="card-btn-dark" id="save-profile-btn">Simpan Profil</button>
          </form>
          <button type="button" class="card-btn-logout" id="logout-btn">Logout</button>
        </aside>

        <!-- Right Column: 3 Badges, Change Password, Score Akhir -->
        <div class="profile-right-col">
          <div class="badges-row" aria-label="Badge pencapaian">
            ${badges.map((b) => `
              <div class="badge-item" title="${escapeHtml(b.description)}">
                <div class="badge-orb ${b.unlocked ? 'is-unlocked' : ''}">
                  <img src="assets/img/rocket.svg" alt="">
                </div>
                <strong>${escapeHtml(b.name)}</strong>
                <span>${b.unlocked ? 'Terbuka' : b.description}</span>
              </div>
            `).join('')}
          </div>

          <form id="change-password-form" class="pill-password-form" novalidate>
            <input class="pill-input" name="current_password" type="password" placeholder="Current Password" autocomplete="current-password">
            <div class="pill-input-row">
              <input class="pill-input" name="new_password" type="password" placeholder="New Password" autocomplete="new-password">
              <input class="pill-input" name="confirm_password" type="password" placeholder="Confirm New Password" autocomplete="new-password">
            </div>
            <div style="display:flex;justify-content:flex-end;">
              <button type="submit" class="btn-primary" id="change-pw-btn" style="border-radius:999px;">Ubah Password</button>
            </div>
          </form>

          <section class="score-akhir-card">
            <h2>Score Akhir</h2>
            <div class="score-metrics">
              <div class="score-metric">
                <strong>${escapeHtml(score?.total_xp ?? user.total_xp ?? 0)}</strong>
                <span>Total XP</span>
              </div>
              <div class="score-metric">
                <strong>${escapeHtml(score?.average_score_percentage ?? 0)}%</strong>
                <span>Rata-rata Skor</span>
              </div>
              <div class="score-metric">
                <strong>${escapeHtml(score?.quizzes_passed ?? 0)}/${escapeHtml(score?.total_quizzes ?? 8)}</strong>
                <span>Quiz Lulus</span>
              </div>
              <div class="score-metric">
                <strong>${escapeHtml(summary?.completed_materials ?? 0)}/${escapeHtml(summary?.total_materials ?? 11)}</strong>
                <span>Materi Selesai</span>
              </div>
            </div>

            ${attempts.length ? `
              <div class="recent-attempts-list">
                ${attempts.map((a) => `
                  <div class="recent-attempt-row">
                    <div>
                      <strong>${escapeHtml(a.quiz_title)}</strong>
                      <span style="color:#4b5563;margin-left:8px;">${escapeHtml(a.score_percentage)}% • ${escapeHtml(a.xp_earned)} XP</span>
                    </div>
                    <a href="quiz.html?attemptId=${encodeURIComponent(a.attempt_id)}">Lihat Hasil</a>
                  </div>
                `).join('')}
              </div>
            ` : `
              <p style="margin:0;text-align:center;font-size:13px;color:#4b5563;">
                Belum ada riwayat quiz. <a href="quiz.html" style="color:#4c1d95;font-weight:700;">Mulai Quiz Sekarang →</a>
              </p>
            `}
          </section>
        </div>
      </div>
    </section>
  `;

  const alertBox = document.getElementById('profile-alert');
  const showBanner = (msg, ok = false) => {
    alertBox.textContent = msg;
    alertBox.classList.toggle('is-success', ok);
    alertBox.hidden = !msg;
  };

  document.getElementById('profile-edit-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    showBanner('');
    const btn = document.getElementById('save-profile-btn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    try {
      const form = e.currentTarget;
      const { data: updated } = await updateProfile({
        username: form.username.value.trim(),
        full_name: form.full_name.value.trim(),
      }, auth.token);
      updateHeaderLinks(navLinks, 'profile', updated.user);
      showBanner('Profil berhasil diperbarui.', true);
    } catch (error) {
      const firstErr = Object.values(error.errors || {})[0]?.[0];
      showBanner(firstErr || error.message || 'Gagal memperbarui profil.');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Simpan Profil';
    }
  });

  document.getElementById('change-password-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    showBanner('');
    const form = e.currentTarget;
    const body = {
      current_password: form.current_password.value,
      new_password: form.new_password.value,
      confirm_password: form.confirm_password.value,
    };
    if (!body.current_password || !body.new_password || !body.confirm_password) {
      showBanner('Lengkapi semua field password.');
      return;
    }

    const btn = document.getElementById('change-pw-btn');
    btn.disabled = true;
    btn.textContent = 'Memproses...';
    try {
      const res = await changePassword(body, auth.token);
      clearSession();
      showBanner(res.message || 'Password diubah. Mengalihkan ke login...', true);
      setTimeout(() => location.replace('login.html'), 1200);
    } catch (error) {
      const firstErr = Object.values(error.errors || {})[0]?.[0];
      showBanner(firstErr || error.message || 'Gagal mengubah password.');
      btn.disabled = false;
      btn.textContent = 'Ubah Password';
    }
  });

  document.getElementById('logout-btn').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    btn.disabled = true;
    btn.textContent = 'Keluar...';
    try {
      await logout(auth.token);
    } catch (error) {
      if (error.status !== 401) {
        showBanner(`Logout gagal: ${error.message}`);
        btn.disabled = false;
        btn.textContent = 'Logout';
        return;
      }
    }
    clearSession();
    location.replace('login.html');
  });
}

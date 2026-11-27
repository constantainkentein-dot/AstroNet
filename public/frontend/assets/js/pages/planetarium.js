import { getMaterialDetail, updateMaterialProgress } from '../api/learning.js';
import { initLayout, updateHeaderLinks } from '../ui/layout.js';
import { buildLoginUrl } from '../auth/guard.js';
import {
  PLANET_META,
  PLANET_ORDER,
  getPlanetMeta,
  extractYoutubeId,
  escapeHtml,
} from '../utils/planets.js';

const params = new URLSearchParams(location.search);
const requestedSlug = params.get('slug') || 'bumi';
const slug = PLANET_META[requestedSlug] ? requestedSlug : 'bumi';
const meta = getPlanetMeta(slug);

const root = document.getElementById('planet-root');
document.documentElement.style.setProperty('--planet-accent', meta.accent);
document.documentElement.style.setProperty('--planet-glow', meta.glow);

const navLinks = [
  { key: 'home', label: 'Home', href: 'index.html' },
  { key: 'about-planet', label: `About ${meta.displayName}`, href: '#about-planet' },
  { key: 'explore-planet', label: `Exploring ${meta.displayName}`, href: '#explore-planet' },
  { key: 'quiz', label: 'Quiz', href: `quiz.html?slug=quiz-${slug}` },
  { key: 'about', label: 'Tentang Kami', href: '#tentang-kami' },
];

const auth = await initLayout({ activeKey: 'about-planet', navLinks });

try {
  const { data } = await getMaterialDetail(slug, auth?.token || null);
  const material = data.material;
  document.title = `${material.title} | Planetarium Astronet`;

  if (material.quiz?.slug) {
    navLinks[3].href = `quiz.html?slug=${encodeURIComponent(material.quiz.slug)}`;
    updateHeaderLinks(navLinks, 'about-planet', auth?.user || null);
  }

  renderPlanetPage(material);
} catch (error) {
  root.innerHTML = `
    <div class="container" style="padding:72px 0;">
      <div class="alert-banner">${escapeHtml(error.message || 'Gagal memuat modul planetarium.')}</div>
      <a class="btn-secondary" href="index.html#planetarium">Kembali ke Planetarium</a>
    </div>
  `;
}

function renderPlanetPage(material) {
  const cp = material.celestial_profile || {};
  const paragraphs = String(material.content || '')
    .split(/\n\s*\n/)
    .map((p) => p.trim())
    .filter(Boolean);
  const videoId = extractYoutubeId(material.video_url);
  const prog = material.user_progress;
  const isCompleted = prog?.status === 'completed';

  const switcherHtml = PLANET_ORDER.map((s) => {
    const m = PLANET_META[s];
    const cls = s === slug ? 'planet-switch-chip is-current' : 'planet-switch-chip';
    return `<a class="${cls}" href="planetarium.html?slug=${encodeURIComponent(s)}">${escapeHtml(m.titleName)}</a>`;
  }).join('');

  root.innerHTML = `
    <section class="planet-hero">
      <img class="planet-hero-backdrop" src="${escapeHtml(meta.globeImg)}" alt="" aria-hidden="true">
      <div class="planet-hero-inner">
        <h1 class="planet-hero-title">WELCOME TO ${escapeHtml(meta.displayName.toUpperCase())}</h1>
        <p class="planet-hero-summary">${escapeHtml(material.summary)}</p>
        <a class="explore-btn" href="#about-planet">Explore ${escapeHtml(meta.displayName)}</a>
      </div>
    </section>

    <section class="planet-about" id="about-planet">
      <div class="container">
        <h2 class="planet-section-title">ABOUT <span class="accent">${escapeHtml(meta.displayName)}</span></h2>
        <div class="planet-about-grid">
          <div class="planet-globe-wrap">
            <img src="${escapeHtml(meta.globeImg)}" alt="${escapeHtml(material.title)}">
          </div>
          <div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
              <h3 class="planet-subtitle" style="margin:0;">${escapeHtml(material.subtitle || material.title)}</h3>
              ${auth ? `<span id="progress-badge" class="badge-chip ${isCompleted ? 'is-done' : ''}">${isCompleted ? 'Materi Selesai' : 'Sedang Dipelajari'}</span>` : ''}
            </div>
            <div class="planet-body">
              ${paragraphs.map((p) => `<p>${escapeHtml(p)}</p>`).join('')}
            </div>
            <div class="orbit-stats">
              <div class="orbit-stat-card">
                <span class="orbit-stat-label">${escapeHtml(cp.distance_label || 'Distance from Sun')}</span>
                <span class="orbit-stat-value">${escapeHtml(cp.distance_value || '-')}</span>
              </div>
              <div class="orbit-stat-card">
                <span class="orbit-stat-label">Rotation time</span>
                <span class="orbit-stat-value">${escapeHtml(cp.rotation_time || '-')}</span>
              </div>
              <div class="orbit-stat-card">
                <span class="orbit-stat-label">Revolution time</span>
                <span class="orbit-stat-value">${escapeHtml(cp.revolution_time || '-')}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="telemetry-grid">
          <article class="telemetry-card">
            <div class="telemetry-head">
              <h3>Temperature</h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 14.76V3.5a2 2 0 0 0-4 0v11.26a4.5 4.5 0 1 0 4 0Z"/>
              </svg>
            </div>
            <p>${escapeHtml(cp.temperature_info || '-')}</p>
          </article>
          <article class="telemetry-card">
            <div class="telemetry-head">
              <h3>Atmosphere</h3>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="m12 4 9 15H3L12 4Z"/>
              </svg>
            </div>
            <p>${escapeHtml(cp.atmosphere_info || '-')}</p>
          </article>
          <article class="telemetry-card">
            <div class="telemetry-head">
              <h3>Geography</h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path d="M6.5 19a4.5 4.5 0 0 1-.42-8.98 6 6 0 0 1 11.73-1.45A4 4 0 1 1 18.5 19h-12Z"/>
              </svg>
            </div>
            <p>${escapeHtml(cp.geography_info || '-')}</p>
          </article>
          <article class="telemetry-card">
            <div class="telemetry-head">
              <h3>Water</h3>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.5C12 2.5 5 10.2 5 14.8a7 7 0 0 0 14 0C19 10.2 12 2.5 12 2.5Z"/>
              </svg>
            </div>
            <p>${escapeHtml(cp.water_info || '-')}</p>
          </article>
        </div>
      </div>
    </section>

    <section class="planet-explore" id="explore-planet">
      <div class="container">
        <h2 class="planet-section-title">exploring the <span class="accent">${escapeHtml(meta.displayName)}</span></h2>
        <p class="planet-explore-subtitle">Mengajak setiap orang untuk melampaui pengetahuan yang sudah dimiliki, menemukan hal baru, dan melihat dunia dari sudut pandang yang berbeda.</p>
        <div class="planet-map-frame">
          <img src="${escapeHtml(meta.mapImg)}" alt="Peta permukaan ${escapeHtml(material.title)}">
        </div>
      </div>
    </section>

    <section class="planet-video-section">
      <div class="container">
        <h2 class="video-heading">VIDEO PEMBELAJARAN:</h2>
        ${videoId ? `
          <div class="video-frame-wrap">
            <iframe
              src="https://www.youtube.com/embed/${encodeURIComponent(videoId)}?rel=0"
              title="Video Pembelajaran ${escapeHtml(material.title)}"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen
            ></iframe>
          </div>
        ` : ''}
        ${material.video_url ? `
          <a class="video-external-link" href="${escapeHtml(material.video_url)}" target="_blank" rel="noopener noreferrer">
            ${escapeHtml(material.video_url)}
          </a>
        ` : ''}
        <div id="planet-feedback" class="alert-banner is-success" hidden></div>
        <div class="planet-actions">
          <button type="button" class="btn-secondary" id="complete-btn">
            ${isCompleted ? '✓ Sudah Selesai Belajar' : 'Tandai Selesai Belajar & Menonton'}
          </button>
          ${material.quiz?.slug ? `
            <a class="btn-primary" href="quiz.html?slug=${encodeURIComponent(material.quiz.slug)}">
              Kerjakan ${escapeHtml(material.quiz.title)} →
            </a>
          ` : ''}
        </div>

        <nav class="planet-switcher" aria-label="Pilih objek Tata Surya lainnya">
          ${switcherHtml}
        </nav>
      </div>
    </section>
  `;

  const completeBtn = document.getElementById('complete-btn');
  const feedbackEl = document.getElementById('planet-feedback');
  const badgeEl = document.getElementById('progress-badge');

  completeBtn?.addEventListener('click', async () => {
    if (!auth) {
      location.href = buildLoginUrl();
      return;
    }
    completeBtn.disabled = true;
    completeBtn.textContent = 'Menyimpan progress...';
    feedbackEl.hidden = true;
    try {
      await updateMaterialProgress(
        slug,
        { status: 'completed', progress_percent: 100, video_watched: true },
        auth.token,
      );
      completeBtn.textContent = '✓ Sudah Selesai Belajar';
      if (badgeEl) {
        badgeEl.textContent = 'Materi Selesai';
        badgeEl.classList.add('is-done');
      }
      feedbackEl.classList.add('is-success');
      feedbackEl.textContent = `Progress belajar ${material.title} berhasil disimpan!`;
      feedbackEl.hidden = false;
    } catch (error) {
      feedbackEl.classList.remove('is-success');
      feedbackEl.textContent = error.message || 'Gagal menyimpan progress.';
      feedbackEl.hidden = false;
      completeBtn.textContent = 'Tandai Selesai Belajar & Menonton';
    } finally {
      completeBtn.disabled = false;
    }
  });
}

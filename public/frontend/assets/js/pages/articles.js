import { getMaterials, getMaterialDetail, updateMaterialProgress } from '../api/learning.js';
import { initLayout } from '../ui/layout.js';
import { buildLoginUrl } from '../auth/guard.js';
import { escapeHtml } from '../utils/planets.js';

const ARTICLE_COVERS = {
  'mengenal-struktur-tata-surya': 'assets/img/planets/saturnus-map.jpg',
  'fenomena-aurora-dan-badai-matahari': 'assets/img/planets/matahari-map.png',
  'eksplorasi-antariksa-voyager-hingga-jwst': 'assets/img/bg-space.jpg',
};

const root = document.getElementById('articles-root');
const params = new URLSearchParams(location.search);
const slug = params.get('slug');

const auth = await initLayout({ activeKey: 'articles' });

if (slug) {
  await loadReader(slug);
} else {
  await loadCatalog(params.get('q') || '');
}

async function loadCatalog(initialQuery) {
  root.innerHTML = `
    <section class="articles-hero">
      <div class="container">
        <h1 class="display-heading">SPACE ARTICLES</h1>
        <p>Kumpulan artikel ilmiah populer mengenai struktur Tata Surya, fenomena antariksa, dan teknologi eksplorasi ruang angkasa modern.</p>
        <form class="search-bar" id="article-search-form">
          <input type="search" id="search-input" placeholder="Cari topik artikel (contoh: aurora, tata surya, voyager)..." value="${escapeHtml(initialQuery)}">
          <button class="btn-primary" type="submit">Cari</button>
        </form>
      </div>
    </section>
    <section class="container">
      <div id="articles-list" class="articles-grid">
        <p style="color:var(--text-muted);">Memuat daftar artikel...</p>
      </div>
    </section>
  `;

  const listEl = document.getElementById('articles-list');
  const form = document.getElementById('article-search-form');
  const input = document.getElementById('search-input');

  const fetchAndRender = async (q) => {
    try {
      const { data } = await getMaterials({ type: 'article', q: q || undefined }, auth?.token || null);
      const items = data?.materials || [];
      if (!items.length) {
        listEl.innerHTML = `<p style="color:var(--text-muted);grid-column:1/-1;">Tidak ada artikel yang cocok dengan pencarian "${escapeHtml(q)}".</p>`;
        return;
      }
      listEl.innerHTML = items.map((item) => {
        const cover = ARTICLE_COVERS[item.slug] || 'assets/img/bg-space.jpg';
        const status = item.user_progress?.status;
        const badge = status === 'completed'
          ? '<span class="badge-chip is-done">Selesai</span>'
          : status === 'in_progress'
            ? '<span class="badge-chip">Dibaca</span>'
            : '';
        return `
          <a class="article-card" href="articles.html?slug=${encodeURIComponent(item.slug)}">
            <div class="article-cover">
              <img src="${escapeHtml(cover)}" alt="${escapeHtml(item.title)}" loading="lazy">
            </div>
            <div class="article-card-body">
              <div class="article-meta">
                <span>${escapeHtml(item.estimated_read_minutes)} menit baca</span>
                ${badge}
              </div>
              <h2>${escapeHtml(item.title)}</h2>
              <p>${escapeHtml(item.summary)}</p>
              <span class="article-read-cta">Baca Selengkapnya →</span>
            </div>
          </a>
        `;
      }).join('');
    } catch (error) {
      listEl.innerHTML = `<div class="alert-banner" style="grid-column:1/-1;">${escapeHtml(error.message)}</div>`;
    }
  };

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    fetchAndRender(input.value.trim());
  });

  await fetchAndRender(initialQuery);
}

async function loadReader(articleSlug) {
  try {
    const { data } = await getMaterialDetail(articleSlug, auth?.token || null);
    const article = data.material;
    document.title = `${article.title} | Astronet`;

    const cover = ARTICLE_COVERS[article.slug] || 'assets/img/bg-space.jpg';
    const isCompleted = article.user_progress?.status === 'completed';
    const paragraphs = String(article.content || '')
      .split(/\n\s*\n/)
      .map((p) => p.trim())
      .filter(Boolean);

    root.innerHTML = `
      <article class="container article-reader">
        <a class="reader-back" href="articles.html">← Kembali ke Daftar Artikel</a>
        <header class="reader-header">
          <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <span class="badge-chip">${escapeHtml(article.topic?.name || 'Artikel Astronomi')}</span>
            <span style="font-size:13px;color:var(--text-muted);">${escapeHtml(article.estimated_read_minutes)} menit baca</span>
            ${auth ? `<span id="article-status" class="badge-chip ${isCompleted ? 'is-done' : ''}">${isCompleted ? 'Selesai Dibaca' : 'Sedang Dibaca'}</span>` : ''}
          </div>
          <h1>${escapeHtml(article.title)}</h1>
          ${article.subtitle ? `<p class="reader-subtitle">${escapeHtml(article.subtitle)}</p>` : ''}
        </header>

        <div class="reader-banner">
          <img src="${escapeHtml(cover)}" alt="${escapeHtml(article.title)}">
        </div>

        <div class="reader-content">
          ${paragraphs.map((p) => `<p>${escapeHtml(p)}</p>`).join('')}
        </div>

        <div id="article-feedback" class="alert-banner is-success" hidden style="margin-top:24px;"></div>

        <div class="reader-actions">
          <button type="button" class="btn-primary" id="mark-read-btn">
            ${isCompleted ? '✓ Sudah Selesai Membaca' : 'Tandai Sudah Selesai Membaca'}
          </button>
          <a class="btn-secondary" href="index.html#planetarium">Jelajahi Planetarium</a>
        </div>
      </article>
    `;

    const markBtn = document.getElementById('mark-read-btn');
    const feedback = document.getElementById('article-feedback');
    const statusBadge = document.getElementById('article-status');

    markBtn.addEventListener('click', async () => {
      if (!auth) {
        location.href = buildLoginUrl();
        return;
      }
      markBtn.disabled = true;
      markBtn.textContent = 'Menyimpan...';
      feedback.hidden = true;
      try {
        await updateMaterialProgress(
          article.slug,
          { status: 'completed', progress_percent: 100 },
          auth.token,
        );
        markBtn.textContent = '✓ Sudah Selesai Membaca';
        if (statusBadge) {
          statusBadge.textContent = 'Selesai Dibaca';
          statusBadge.classList.add('is-done');
        }
        feedback.classList.add('is-success');
        feedback.textContent = 'Artikel ditandai selesai! Progress belajar Anda telah diperbarui.';
        feedback.hidden = false;
      } catch (error) {
        feedback.classList.remove('is-success');
        feedback.textContent = error.message || 'Gagal memperbarui progress.';
        feedback.hidden = false;
        markBtn.textContent = 'Tandai Sudah Selesai Membaca';
      } finally {
        markBtn.disabled = false;
      }
    });
  } catch (error) {
    root.innerHTML = `
      <div class="container" style="padding:72px 0;">
        <div class="alert-banner">${escapeHtml(error.message || 'Artikel tidak ditemukan.')}</div>
        <a class="btn-secondary" href="articles.html">Kembali ke Daftar Artikel</a>
      </div>
    `;
  }
}

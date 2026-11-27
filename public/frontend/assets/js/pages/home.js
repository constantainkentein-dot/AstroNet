import { getMaterials } from '../api/learning.js';
import { initLayout } from '../ui/layout.js';
import { PLANET_META, PLANET_ORDER, escapeHtml } from '../utils/planets.js';

const stage = document.getElementById('solar-stage');
const quickNav = document.getElementById('orbit-quick-nav');
const guestCta = document.getElementById('hero-guest-cta');
const toggleBtn = document.getElementById('orbit-toggle');
const speedButtons = Array.from(document.querySelectorAll('.orbit-speed-btn'));

const ORBIT_BODIES = [
  { slug: 'merkurius', rxRatio: 0.26, speed: 0.65, baseSize: 40, angle: 0.35 },
  { slug: 'venus',     rxRatio: 0.37, speed: 0.44, baseSize: 58, angle: 2.25 },
  { slug: 'bumi',      rxRatio: 0.49, speed: 0.31, baseSize: 80, angle: 4.55 },
  { slug: 'mars',      rxRatio: 0.61, speed: 0.22, baseSize: 54, angle: 5.65 },
  { slug: 'saturnus',  rxRatio: 0.75, speed: 0.145, baseSize: 112, angle: 1.15 },
  { slug: 'uranus',    rxRatio: 0.87, speed: 0.105, baseSize: 74, angle: 3.35 },
  { slug: 'neptunus',  rxRatio: 0.98, speed: 0.075, baseSize: 62, angle: 5.15 },
];

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const state = {
  isPlaying: !prefersReducedMotion,
  isHoverPaused: false,
  speedMultiplier: 1,
  lastTime: null,
  nodes: new Map(),
  rings: new Map(),
  sunEl: null,
};

initOrbitStage();
const auth = await initLayout({ activeKey: 'home' });
if (auth?.user && guestCta) {
  guestCta.hidden = true;
}

try {
  const { data } = await getMaterials({ type: 'planetarium' }, auth?.token || null);
  applyMaterialMetadata(data?.materials || []);
} catch {
  // Metadata lokal tetap aktif jika API belum terjangkau.
}

function initOrbitStage() {
  const sunMeta = PLANET_META.matahari;

  const ringsSvg = ORBIT_BODIES.map((body) => {
    const meta = PLANET_META[body.slug];
    return `<ellipse class="orbit-ring" data-ring-slug="${escapeHtml(body.slug)}" style="--ring-accent:${meta.accent};" cx="0" cy="0" rx="100" ry="42" />`;
  }).join('');

  const sunHtml = `
    <a
      class="planet-node planet-node--sun"
      data-slug="matahari"
      href="planetarium.html?slug=matahari"
      style="--node-accent:${sunMeta.accent};"
      aria-label="Jelajahi ${escapeHtml(sunMeta.titleName)}"
    >
      <img src="${escapeHtml(sunMeta.globeImg)}" alt="${escapeHtml(sunMeta.titleName)}">
      <span class="planet-label">${escapeHtml(sunMeta.titleName)}</span>
    </a>
  `;

  const planetsHtml = ORBIT_BODIES.map((body) => {
    const meta = PLANET_META[body.slug];
    return `
      <a
        class="planet-node planet-node--orbit"
        data-slug="${escapeHtml(body.slug)}"
        href="planetarium.html?slug=${encodeURIComponent(body.slug)}"
        style="--node-accent:${meta.accent};"
        aria-label="Jelajahi ${escapeHtml(meta.titleName)}"
      >
        <img src="${escapeHtml(meta.globeImg)}" alt="${escapeHtml(meta.titleName)}">
        <span class="planet-label">${escapeHtml(meta.titleName)}</span>
      </a>
    `;
  }).join('');

  stage.innerHTML = `
    <svg class="orbit-tracks" id="orbit-tracks" aria-hidden="true">${ringsSvg}</svg>
    ${sunHtml}
    ${planetsHtml}
  `;

  if (quickNav) {
    quickNav.innerHTML = PLANET_ORDER.map((slug) => {
      const meta = PLANET_META[slug];
      return `
        <a
          class="orbit-quick-chip"
          data-quick-slug="${escapeHtml(slug)}"
          href="planetarium.html?slug=${encodeURIComponent(slug)}"
          style="--chip-accent:${meta.accent};"
        >
          ${escapeHtml(meta.titleName)}
        </a>
      `;
    }).join('');
  }

  state.sunEl = stage.querySelector('.planet-node--sun');
  ORBIT_BODIES.forEach((body) => {
    state.nodes.set(body.slug, stage.querySelector(`.planet-node[data-slug="${body.slug}"]`));
    state.rings.set(body.slug, stage.querySelector(`.orbit-ring[data-ring-slug="${body.slug}"]`));
  });

  bindInteractions();
  layoutGeometry();
  renderOrbitFrame(0);

  if (typeof ResizeObserver === 'function') {
    new ResizeObserver(() => layoutGeometry()).observe(stage);
  } else {
    window.addEventListener('resize', layoutGeometry);
  }

  requestAnimationFrame(tick);
}

function bindInteractions() {
  const allNodes = stage.querySelectorAll('.planet-node');
  allNodes.forEach((node) => {
    const slug = node.dataset.slug;
    node.addEventListener('mouseenter', () => setHoverSlug(slug, true));
    node.addEventListener('mouseleave', () => setHoverSlug(slug, false));
    node.addEventListener('focus', () => setHoverSlug(slug, true));
    node.addEventListener('blur', () => setHoverSlug(slug, false));
  });

  quickNav?.querySelectorAll('.orbit-quick-chip').forEach((chip) => {
    const slug = chip.dataset.quickSlug;
    chip.addEventListener('mouseenter', () => setHoverSlug(slug, true));
    chip.addEventListener('mouseleave', () => setHoverSlug(slug, false));
  });

  updateToggleUi();
  toggleBtn?.addEventListener('click', () => {
    state.isPlaying = !state.isPlaying;
    state.lastTime = null;
    updateToggleUi();
  });

  speedButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      state.speedMultiplier = Number(btn.dataset.speed) || 1;
      speedButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
    });
  });
}

function setHoverSlug(slug, active) {
  state.isHoverPaused = active;
  if (!active) state.lastTime = null;
  state.rings.forEach((ring, key) => {
    ring?.classList.toggle('is-highlighted', active && key === slug);
  });
  const node = stage.querySelector(`.planet-node[data-slug="${slug}"]`);
  node?.classList.toggle('is-active', active);
}

function updateToggleUi() {
  if (!toggleBtn) return;
  toggleBtn.textContent = state.isPlaying ? '⏸ Jeda Orbit' : '▶ Putar Orbit';
  toggleBtn.setAttribute('aria-pressed', String(!state.isPlaying));
}

function getStageMetrics() {
  const width = stage.clientWidth || 1200;
  const height = stage.clientHeight || 620;
  const cx = width / 2;
  const cy = height / 2;
  const maxRx = Math.min(width * 0.45, 590);
  const tilt = Math.min(0.48, Math.max(0.36, (height * 0.42) / maxRx));
  const sizeScale = Math.max(0.46, Math.min(1, maxRx / 560));
  return { cx, cy, maxRx, tilt, sizeScale };
}

function layoutGeometry() {
  const { cx, cy, maxRx, tilt, sizeScale } = getStageMetrics();

  if (state.sunEl) {
    const sunSize = Math.round(108 * sizeScale);
    state.sunEl.style.width = `${sunSize}px`;
    state.sunEl.style.transform = `translate3d(${cx}px, ${cy}px, 0) translate(-50%, -50%)`;
  }

  ORBIT_BODIES.forEach((body) => {
    const rx = body.rxRatio * maxRx;
    const ry = rx * tilt;
    const ring = state.rings.get(body.slug);
    if (ring) {
      ring.setAttribute('cx', cx.toFixed(1));
      ring.setAttribute('cy', cy.toFixed(1));
      ring.setAttribute('rx', rx.toFixed(1));
      ring.setAttribute('ry', ry.toFixed(1));
    }
    const node = state.nodes.get(body.slug);
    if (node) {
      node.style.width = `${Math.round(body.baseSize * sizeScale)}px`;
    }
  });

  renderOrbitFrame(0);
}

function renderOrbitFrame(dtSeconds) {
  const { cx, cy, maxRx, tilt } = getStageMetrics();

  ORBIT_BODIES.forEach((body) => {
    if (dtSeconds > 0) {
      body.angle = (body.angle + body.speed * state.speedMultiplier * dtSeconds) % (Math.PI * 2);
    }

    const rx = body.rxRatio * maxRx;
    const ry = rx * tilt;
    const x = cx + rx * Math.cos(body.angle);
    const y = cy + ry * Math.sin(body.angle);

    // sin(angle) = -1 (belakang Matahari) -> +1 (depan Matahari)
    const depth = Math.sin(body.angle);
    const scale = 0.84 + (depth + 1) * 0.16;
    const zIndex = Math.round(50 + depth * 40);

    const node = state.nodes.get(body.slug);
    if (node) {
      node.style.zIndex = String(zIndex);
      node.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0) translate(-50%, -50%) scale(${scale.toFixed(3)})`;
    }
  });
}

function tick(now) {
  if (state.isPlaying && !state.isHoverPaused) {
    if (state.lastTime !== null) {
      const dt = Math.min(0.05, (now - state.lastTime) / 1000);
      renderOrbitFrame(dt);
    }
    state.lastTime = now;
  } else {
    state.lastTime = null;
  }
  requestAnimationFrame(tick);
}

function applyMaterialMetadata(materials) {
  materials.forEach((item) => {
    const node = stage.querySelector(`.planet-node[data-slug="${item.slug}"]`);
    if (!node) return;
    const label = node.querySelector('.planet-label');
    const isCompleted = item.user_progress?.status === 'completed' || item.user_progress?.quiz_passed;
    if (label) {
      label.innerHTML = `${isCompleted ? '<span class="planet-status-dot" title="Selesai"></span>' : ''}${escapeHtml(item.title || label.textContent)}`;
    }
  });
}

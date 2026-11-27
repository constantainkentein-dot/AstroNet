import { getOptionalAuth } from '../auth/guard.js';
import { escapeHtml } from '../utils/planets.js';

const DEFAULT_LINKS = [
  { key: 'home', label: 'Home', href: 'index.html' },
  { key: 'articles', label: 'Article', href: 'articles.html' },
  { key: 'planetarium', label: 'Planetarium', href: 'index.html#planetarium' },
  { key: 'quiz', label: 'Quiz', href: 'quiz.html' },
  { key: 'about', label: 'Tentang Kami', href: '#tentang-kami' },
];

export async function initLayout({
  activeKey = '',
  navLinks = DEFAULT_LINKS,
  authPromise = null,
} = {}) {
  const headerTarget = document.getElementById('site-header');
  const footerTarget = document.getElementById('site-footer');

  if (headerTarget) {
    renderHeader(headerTarget, navLinks, activeKey, null);
  }
  if (footerTarget) {
    renderFooter(footerTarget);
  }

  const auth = await (authPromise || getOptionalAuth());
  if (headerTarget) {
    renderHeader(headerTarget, navLinks, activeKey, auth?.user || null);
  }
  return auth;
}

export function updateHeaderLinks(navLinks, activeKey = '', user = null) {
  const headerTarget = document.getElementById('site-header');
  if (headerTarget) {
    renderHeader(headerTarget, navLinks, activeKey, user);
  }
}

function renderHeader(target, navLinks, activeKey, user) {
  const pillLabel = user ? (user.full_name || user.username) : 'Profile';
  const pillClass = activeKey === 'profile' ? 'profile-pill is-active' : 'profile-pill';
  const linksHtml = navLinks
    .map((item) => {
      const cls = item.key === activeKey ? 'is-active' : '';
      return `<li><a class="${cls}" href="${escapeHtml(item.href)}">${escapeHtml(item.label)}</a></li>`;
    })
    .join('');

  target.className = 'site-header';
  target.innerHTML = `
    <div class="container nav-inner">
      <a class="brand-link" href="index.html">
        <img src="assets/img/rocket.svg" alt="">
        <span>Astronet</span>
      </a>
      <ul class="nav-links" id="nav-links-menu">${linksHtml}</ul>
      <div class="nav-actions">
        <a class="${pillClass}" href="profile.html" title="${escapeHtml(pillLabel)}">${escapeHtml(pillLabel)}</a>
        <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </div>
  `;

  const toggle = target.querySelector('.nav-toggle');
  const menu = target.querySelector('#nav-links-menu');
  toggle?.addEventListener('click', () => {
    const open = menu.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  menu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      menu.classList.remove('is-open');
      toggle?.setAttribute('aria-expanded', 'false');
    });
  });
}

function renderFooter(target) {
  target.id = 'tentang-kami';
  target.className = 'site-footer';
  target.innerHTML = `
    <div class="container">
      <h2 class="footer-heading">Tentang Kami</h2>
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="brand-link" href="index.html">
            <img src="assets/img/rocket.svg" alt="">
            <span>Astronet</span>
          </a>
          <p>Platform edukasi astronomi interaktif untuk menjelajahi Tata Surya, artikel antariksa, dan evaluasi pemahaman sains luar angkasa.</p>
          <div class="footer-socials" aria-label="Media sosial Astronet">
            <a href="index.html#planetarium" aria-label="Instagram Astronet">IG</a>
            <a href="articles.html" aria-label="X Astronet">X</a>
            <a href="quiz.html" aria-label="Komunitas Astronet">f</a>
          </div>
        </div>
        <div class="footer-col">
          <h3>Experiences</h3>
          <ul>
            <li><a href="index.html">AstroNet</a></li>
            <li><a href="index.html#planetarium">Planetarium</a></li>
            <li><a href="planetarium.html?slug=bumi">Sektor Bumi</a></li>
            <li><a href="quiz.html">Quiz Antariksa</a></li>
            <li><a href="articles.html">Archive Space</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>Company</h3>
          <ul>
            <li><a href="index.html#about-astronet">About Us</a></li>
            <li><a href="articles.html">Space Journal</a></li>
            <li><a href="planetarium.html?slug=matahari">Solar Observatory</a></li>
            <li><a href="profile.html">Astronaut Profile</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>Account</h3>
          <ul>
            <li><a href="login.html">Login</a></li>
            <li><a href="register.html">Register</a></li>
            <li><a href="forgot-password.html">Reset Password</a></li>
            <li><a href="profile.html">Score Akhir</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© 2026 AstroNet. All rights reserved.</span>
        <span>E-Learning Astronomi Interaktif</span>
      </div>
    </div>
  `;
}

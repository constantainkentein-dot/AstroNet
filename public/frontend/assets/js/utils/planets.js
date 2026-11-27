export const PLANET_META = {
  matahari: {
    slug: 'matahari',
    displayName: 'Sun',
    titleName: 'Matahari',
    accent: '#ff6b00',
    glow: 'rgba(255, 107, 0, 0.34)',
    globeImg: 'assets/img/planets/matahari-globe.png',
    homeImg: 'assets/img/planets/matahari-home.png',
    mapImg: 'assets/img/planets/matahari-map.png',
  },
  merkurius: {
    slug: 'merkurius',
    displayName: 'Merkurius',
    titleName: 'Merkurius',
    accent: '#f59e0b',
    glow: 'rgba(245, 158, 11, 0.3)',
    globeImg: 'assets/img/planets/merkurius-globe.png',
    homeImg: 'assets/img/planets/merkurius-globe.png',
    mapImg: 'assets/img/planets/merkurius-map.jpg',
  },
  venus: {
    slug: 'venus',
    displayName: 'Venus',
    titleName: 'Venus',
    accent: '#9333ea',
    glow: 'rgba(147, 51, 234, 0.34)',
    globeImg: 'assets/img/planets/venus-globe.png',
    homeImg: 'assets/img/planets/venus-globe.png',
    mapImg: 'assets/img/planets/venus-map.jpg',
  },
  bumi: {
    slug: 'bumi',
    displayName: 'Earth',
    titleName: 'Bumi',
    accent: '#ff511a',
    glow: 'rgba(59, 130, 246, 0.34)',
    globeImg: 'assets/img/planets/bumi-globe.png',
    homeImg: 'assets/img/planets/bumi-globe.png',
    mapImg: 'assets/img/planets/bumi-map.jpg',
  },
  mars: {
    slug: 'mars',
    displayName: 'Mars',
    titleName: 'Mars',
    accent: '#d9f900',
    glow: 'rgba(234, 88, 12, 0.32)',
    globeImg: 'assets/img/planets/mars-globe.png',
    homeImg: 'assets/img/planets/mars-globe.png',
    mapImg: 'assets/img/planets/mars-map.jpg',
  },
  saturnus: {
    slug: 'saturnus',
    displayName: 'Saturnus',
    titleName: 'Saturnus',
    accent: '#7dd3fc',
    glow: 'rgba(125, 211, 252, 0.28)',
    globeImg: 'assets/img/planets/saturnus-globe.png',
    homeImg: 'assets/img/planets/saturnus-globe.png',
    mapImg: 'assets/img/planets/saturnus-map.jpg',
  },
  uranus: {
    slug: 'uranus',
    displayName: 'Uranus',
    titleName: 'Uranus',
    accent: '#2dd4bf',
    glow: 'rgba(45, 212, 191, 0.3)',
    globeImg: 'assets/img/planets/uranus-globe.png',
    homeImg: 'assets/img/planets/uranus-globe.png',
    mapImg: 'assets/img/planets/uranus-map.jpg',
  },
  neptunus: {
    slug: 'neptunus',
    displayName: 'Neptunus',
    titleName: 'Neptunus',
    accent: '#60a5fa',
    glow: 'rgba(96, 165, 250, 0.34)',
    globeImg: 'assets/img/planets/neptunus-globe.png',
    homeImg: 'assets/img/planets/neptunus-globe.png',
    mapImg: 'assets/img/planets/neptunus-map.jpg',
  },
};

export const PLANET_ORDER = [
  'matahari',
  'merkurius',
  'venus',
  'bumi',
  'mars',
  'saturnus',
  'uranus',
  'neptunus',
];

export function getPlanetMeta(slug) {
  return PLANET_META[slug] || PLANET_META.bumi;
}

export function extractYoutubeId(url) {
  if (!url) return null;
  try {
    const parsed = new URL(url);
    if (parsed.hostname.includes('youtu.be')) {
      return parsed.pathname.replace('/', '').trim() || null;
    }
    if (parsed.hostname.includes('youtube.com')) {
      if (parsed.pathname.startsWith('/embed/')) {
        return parsed.pathname.split('/embed/')[1]?.split('/')[0] || null;
      }
      return parsed.searchParams.get('v');
    }
  } catch {
    return null;
  }
  return null;
}

export function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  populateFeatures();
  populateAds();
  populateCTA();
  populateFooter();
  initNav();
  initHero();
  initGallery();
  initScrollObserver(); // must be last — observes elements created by populate functions
});

function populateAbout() {
  const quoteEl = document.querySelector('.about-quote');
  if (quoteEl) quoteEl.textContent = BELLA_CONFIG.about.pullQuote;

  const bodyEl = document.querySelector('.about-body');
  if (bodyEl) {
    bodyEl.innerHTML = BELLA_CONFIG.about.body
      .map(p => `<p>${p}</p>`)
      .join('');
  }
}

function populateCourses() {
  const grid = document.querySelector('.courses-grid');
  if (!grid) return;

  grid.innerHTML = BELLA_CONFIG.courses.map(course => `
    <article class="course-card fade-in" role="listitem">
      <figure>
        <img src="${course.image}" alt="${course.name} course at Bella Training Center" loading="lazy">
      </figure>
      <div class="card-base">
        <h3>${course.name}</h3>
        <span class="card-tagline">${course.tagline}</span>
      </div>
      <div class="card-overlay" aria-hidden="true">
        <h3>${course.name}</h3>
        <p>${course.description}</p>
        <span class="card-link">Learn More &#8594;</span>
      </div>
    </article>
  `).join('');
}

const SOCIAL_ICONS = {
  instagram: { label: 'Instagram', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>` },
  facebook:  { label: 'Facebook',  svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>` },
  youtube:   { label: 'YouTube',   svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 0 0-1.95 1.96A29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58A2.78 2.78 0 0 0 3.41 19.6C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.95-1.95A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>` },
  tiktok:    { label: 'TikTok',    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>` }
};

const FEATURE_ICONS = {
  camera: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>`,
  pen:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>`,
  users:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
  chart:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>`
};

function populateFeatures() {
  const grid = document.querySelector('.features-grid');
  if (!grid) return;

  grid.innerHTML = BELLA_CONFIG.features.map(f => `
    <div class="feature-item fade-in">
      <div class="feature-icon">${FEATURE_ICONS[f.icon] || FEATURE_ICONS.chart}</div>
      <div>
        <h3>${f.label}</h3>
        <p>${f.text}</p>
      </div>
    </div>
  `).join('');
}

function populateAds() {
  const banner = document.getElementById('ads-banner');
  if (!banner) return;

  if (!BELLA_CONFIG.ads.enabled) {
    banner.style.display = 'none';
    return;
  }

  banner.innerHTML = `
    <div class="container">
      <div class="ads-inner">
        <span class="ads-text">${BELLA_CONFIG.ads.text}</span>
        <a href="${BELLA_CONFIG.ads.link}" class="ads-btn">${BELLA_CONFIG.ads.label}</a>
      </div>
    </div>
  `;
}

function populateCTA() {
  const section = document.getElementById('enroll');
  if (!section) return;
  const c = BELLA_CONFIG.cta;
  const h2  = section.querySelector('h2');
  const p   = section.querySelector('p');
  const btn = section.querySelector('.enroll-btn');
  if (h2)  h2.textContent  = c.headline;
  if (p)   p.textContent   = c.subline;
  if (btn) { btn.textContent = c.buttonText; btn.href = c.buttonLink; }
}

function populateFooter() {
  const c = BELLA_CONFIG.contact;
  const s = BELLA_CONFIG.social;

  const phoneEl   = document.querySelector('[data-contact="phone"]');
  const emailEl   = document.querySelector('[data-contact="email"]');
  const addressEl = document.querySelector('[data-contact="address"]');

  if (phoneEl)   { phoneEl.href = `tel:${c.phone}`; phoneEl.textContent = c.phone; }
  if (emailEl)   { emailEl.href = `mailto:${c.email}`; emailEl.textContent = c.email; }
  if (addressEl) addressEl.textContent = c.address;

  const socialContainer = document.querySelector('.footer-social');
  if (socialContainer) {
    socialContainer.innerHTML = Object.entries(s)
      .filter(([, url]) => url)
      .map(([key, url]) => `
        <a href="${url}" target="_blank" rel="noopener noreferrer" aria-label="${SOCIAL_ICONS[key].label}">
          ${SOCIAL_ICONS[key].svg}
        </a>
      `).join('');
  }

  const yearEl = document.getElementById('footer-year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();
}

function initNav() {
  const nav       = document.getElementById('nav');
  const hamburger = document.querySelector('.nav-hamburger');
  const overlay   = document.querySelector('.nav-overlay');
  const closeBtn  = document.querySelector('.nav-overlay-close');

  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 80);
  }, { passive: true });

  function openMenu() {
    overlay.classList.add('open');
    hamburger.setAttribute('aria-expanded', 'true');
  }
  function closeMenu() {
    overlay.classList.remove('open');
    hamburger.setAttribute('aria-expanded', 'false');
  }

  hamburger?.addEventListener('click', openMenu);
  closeBtn?.addEventListener('click', closeMenu);
  overlay?.addEventListener('click', e => {
    if (e.target === overlay) closeMenu();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeMenu();
  });
  overlay?.querySelectorAll('a').forEach(a => a.addEventListener('click', closeMenu));
}

function initHero() {
  const heroBg = document.querySelector('.hero-bg');
  if (heroBg) {
    heroBg.style.backgroundImage = `url('${BELLA_CONFIG.hero.backgroundImage}')`;
  }

  const ctaEl = document.querySelector('.hero-cta');
  if (ctaEl) {
    ctaEl.textContent = BELLA_CONFIG.hero.ctaText;
    ctaEl.href = BELLA_CONFIG.hero.ctaLink;
  }

  const disciplineEl = document.querySelector('.hero-discipline');
  if (!disciplineEl) return;

  const disciplines = BELLA_CONFIG.hero.disciplines;
  let index = 0;
  disciplineEl.textContent = disciplines[0];

  setInterval(() => {
    disciplineEl.classList.add('fading');
    setTimeout(() => {
      index = (index + 1) % disciplines.length;
      disciplineEl.textContent = disciplines[index];
      disciplineEl.classList.remove('fading');
    }, 300);
  }, 2500);
}

function initGallery() {
  const strip = document.querySelector('.gallery-strip');
  if (!strip) return;

  let isDragging = false;
  let startX;
  let scrollLeft;

  strip.addEventListener('mousedown', e => {
    isDragging = true;
    startX = e.pageX - strip.offsetLeft;
    scrollLeft = strip.scrollLeft;
  });
  strip.addEventListener('mouseleave', () => { isDragging = false; });
  strip.addEventListener('mouseup',    () => { isDragging = false; });
  strip.addEventListener('mousemove',  e => {
    if (!isDragging) return;
    e.preventDefault();
    strip.scrollLeft = scrollLeft - (e.pageX - strip.offsetLeft - startX);
  });
}

function initScrollObserver() {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15 });

  document.querySelectorAll('.fade-in').forEach(el => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  populateFeatures();
  initNav();
  initHero();
  initGallery();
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

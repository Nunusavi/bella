document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  initNav();
  initHero();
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

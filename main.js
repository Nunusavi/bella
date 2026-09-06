document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  populateGallery();
  populateFeatures();
  populateAds();
  populateCTA();
  populateFooter();
  initNav();
  initHero();
  initImageLoading();
  initEnrollForm();
  initAdRequestForm();
  initGallery();
  initScrollObserver(); // must be last  observes elements created by populate functions
});

// Serves the original image path directly.
// (Previously routed through img.php for resize/WebP conversion  removed
// because its EXIF-orientation handling was rotating/flipping images incorrectly.)
function imgUrl(src) {
  return src || '';
}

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
      <figure class="img-wrap img-loading">
        <img src="${imgUrl(course.image)}" alt="${course.name} course at Bella Training Center" loading="lazy" decoding="async">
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

function populateGallery() {
  const gallery = BELLA_CONFIG.gallery;
  const strip = document.querySelector('.gallery-strip');
  if (!gallery || !strip) return;

  const labelEl = document.querySelector('#gallery .section-label');
  const titleEl = document.querySelector('#gallery .section-title');

  if (labelEl) labelEl.textContent = gallery.label || 'Student Work';
  if (titleEl) titleEl.innerHTML = gallery.title || 'The work speaks<br>for itself.';

  strip.innerHTML = (gallery.items || []).map(item => `
    <figure role="listitem" class="img-wrap img-loading">
      <img src="${imgUrl(item.src)}" alt="${item.alt || 'Bella Training Center student work'}" loading="lazy" decoding="async">
    </figure>
  `).join('');

  initImageLoading();
}

const SOCIAL_ICONS = {
  instagram: { label: 'Instagram', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>` },
  facebook: { label: 'Facebook', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>` },
  youtube: { label: 'YouTube', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 0 0-1.95 1.96A29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58A2.78 2.78 0 0 0 3.41 19.6C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.95-1.95A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>` },
  tiktok: { label: 'TikTok', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>` }
};

const FEATURE_ICONS = {
  camera: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>`,
  pen: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>`,
  users: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
  chart: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>`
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
  // Scoped to #enroll  the enroll-headline/enroll-subline classes are also
  // reused (for styling only) by the ad-request form's static intro copy on
  // social-media-ad.html, which must not be overwritten with homepage config text.
  const c = BELLA_CONFIG.cta;
  const h2 = document.querySelector('#enroll .enroll-headline');
  const p = document.querySelector('#enroll .enroll-subline');
  if (h2) h2.textContent = c.headline;
  if (p) p.textContent = c.subline;
}

function populateFooter() {
  const c = BELLA_CONFIG.contact;
  const s = BELLA_CONFIG.social;

  const phoneEl = document.querySelector('[data-contact="phone"]');
  const emailEl = document.querySelector('[data-contact="email"]');
  const addressEl = document.querySelector('[data-contact="address"]');

  if (phoneEl) { phoneEl.href = `tel:${c.phone}`; phoneEl.textContent = c.phone; }
  if (emailEl) { emailEl.href = `mailto:${c.email}`; emailEl.textContent = c.email; }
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
  const nav = document.getElementById('nav');
  const hamburger = document.querySelector('.nav-hamburger');
  const overlay = document.querySelector('.nav-overlay');
  const closeBtn = document.querySelector('.nav-overlay-close');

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
  const cfg = BELLA_CONFIG.hero;
  const panels = cfg.panels || [];

  // Preload first slide image early (LCP candidate)
  const firstImgSrc = panels.find(p => p.image)?.image;
  if (firstImgSrc) {
    const preload = document.createElement('link');
    preload.rel = 'preload';
    preload.as = 'image';
    preload.href = imgUrl(firstImgSrc);
    document.head.appendChild(preload);
  }

  // Build crossfading background slides, one per panel image
  const slidesEl = document.querySelector('.hero-bg-slides');
  if (slidesEl && panels.length) {
    slidesEl.innerHTML = panels
      .filter(p => p.image)
      .map(p => `<div class="hero-bg-slide" data-src="${imgUrl(p.image)}" role="img" aria-label="${p.alt || ''}"></div>`)
      .join('');

    const ensureActiveSlide = () => {
      if (slidesEl.querySelector('.hero-bg-slide.active')) return;
      const firstLoaded = slidesEl.querySelector('.hero-bg-slide:not([data-src])');
      if (firstLoaded) firstLoaded.classList.add('active');
    };

    // Load each slide: first immediately, rest staggered to avoid bandwidth spike
    slidesEl.querySelectorAll('.hero-bg-slide[data-src]').forEach((el, i) => {
      const src = el.dataset.src;

      const doLoad = () => {
        const tempImg = new Image();
        tempImg.onload = () => {
          el.style.backgroundImage = `url('${src}')`;
          el.removeAttribute('data-src');
          ensureActiveSlide();
        };
        tempImg.onerror = () => {
          // Drop this slide from rotation entirely
          el.remove();
          ensureActiveSlide();
        };
        tempImg.src = src;
      };

      i === 0 ? doLoad() : setTimeout(doLoad, i * 250);
    });

    // Auto-advance crossfade; skipped for users who prefer reduced motion
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReducedMotion) {
      let current = 0;
      setInterval(() => {
        const loaded = Array.from(slidesEl.querySelectorAll('.hero-bg-slide:not([data-src])'));
        if (loaded.length < 2) return;
        current = current % loaded.length;
        loaded[current].classList.remove('active');
        current = (current + 1) % loaded.length;
        loaded[current].classList.add('active');
      }, 6000);
    }
  }

  // Tagline (slogan) and CTA
  const taglineEl = document.querySelector('.hero-tagline');
  if (taglineEl) taglineEl.textContent = cfg.slogan || cfg.headline;

  const ctaEl = document.querySelector('.hero-cta');
  if (ctaEl) { ctaEl.textContent = cfg.ctaText; ctaEl.href = cfg.ctaLink; }

  // Cycling discipline text
  const disciplineEl = document.querySelector('.hero-discipline');
  if (!disciplineEl) return;

  const disciplines = cfg.disciplines;
  let index = 0;

  const word = document.createElement('span');
  word.className = 'hero-discipline-word';
  word.textContent = disciplines[0];
  disciplineEl.appendChild(word);

  setInterval(() => {
    word.classList.add('fading');
    setTimeout(() => {
      index = (index + 1) % disciplines.length;
      word.textContent = disciplines[index];
      word.classList.remove('fading');
    }, 300);
  }, 2500);
}

// Ad package options mirror the pricing table in social-media-ad.html  keep in sync if prices change.
const AD_PACKAGES = [
  'G1 — 5 Days (2,700 Birr)',
  'G2 — 7 Days (3,800 Birr)',
  'G3 — 10 Days (6,500 Birr)',
  'G4 — 15 Days (12,500 Birr)',
  'P1 — 15 Days (18,700 Birr)',
  'P2 — 20 Days (25,000 Birr)',
  'P3 — 30 Days (37,000 Birr)',
  'P4 — 50 Days (65,000 Birr)',
  'General Inquiry',
];

function initEnrollForm() {
  setupInquiryForm({
    formId: 'enroll-form',
    endpoint: 'save.php',
    courseOptions: BELLA_CONFIG.courses.map(c => c.name),
    courseErrorMsg: 'Please select a program.',
    defaultSuccessMessage: 'Registration received! We will be in touch soon.',
  });
}

function initAdRequestForm() {
  setupInquiryForm({
    formId: 'ad-request-form',
    endpoint: 'save_ad_request.php',
    courseOptions: AD_PACKAGES,
    courseErrorMsg: 'Please select a package.',
    defaultSuccessMessage: 'Your request has been received! We will be in touch soon.',
  });
}

function setupInquiryForm({ formId, endpoint, courseOptions, courseErrorMsg, defaultSuccessMessage }) {
  const form = document.getElementById(formId);
  if (!form) return;

  // Populate course/package select
  const courseSelect = form.querySelector('#f-course');
  if (courseSelect) {
    courseOptions.forEach(name => {
      const opt = document.createElement('option');
      opt.value = name;
      opt.textContent = name;
      courseSelect.appendChild(opt);
    });
  }

  // ---- Captcha ----
  const canvas = form.querySelector('#captcha-canvas');
  const refreshBtn = form.querySelector('#captcha-refresh');

  function loadCaptcha() {
    fetch('captcha.php?action=new')
      .then(r => r.json())
      .then(d => {
        if (canvas) renderCaptcha(canvas, d.a, d.b);
      })
      .catch(() => { if (canvas) renderCaptchaFallback(canvas); });
  }

  if (canvas) loadCaptcha();

  refreshBtn?.addEventListener('click', () => {
    const captchaInput = form.querySelector('#f-captcha');
    if (captchaInput) captchaInput.value = '';
    loadCaptcha();
  });

  // ---- Form submission ----
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validateInquiryForm(form, courseErrorMsg)) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('.form-feedback');

    submitBtn.disabled = true;
    submitBtn.classList.add('loading');
    feedback.className = 'form-feedback';
    feedback.textContent = '';

    try {
      const res = await fetch(endpoint, { method: 'POST', body: new FormData(form) });
      const data = await res.json();

      if (data.success) {
        feedback.className = 'form-feedback success';
        feedback.textContent = data.message || defaultSuccessMessage;
        form.reset();
        loadCaptcha();
      } else {
        feedback.className = 'form-feedback error';
        feedback.textContent = data.error || 'Something went wrong. Please try again.';
        if ((data.error || '').toLowerCase().includes('captcha')) {
          loadCaptcha();
          const ci = form.querySelector('#f-captcha');
          if (ci) ci.value = '';
        }
      }
    } catch {
      feedback.className = 'form-feedback error';
      feedback.textContent = 'Network error. Please check your connection and try again.';
    } finally {
      submitBtn.disabled = false;
      submitBtn.classList.remove('loading');
      feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  });
}

function renderCaptcha(cvs, a, b) {
  const ctx = cvs.getContext('2d');
  const W = cvs.width;
  const H = cvs.height;

  ctx.clearRect(0, 0, W, H);

  // Background
  ctx.fillStyle = '#0D0D0D';
  ctx.fillRect(0, 0, W, H);

  // Noise dots
  for (let i = 0; i < 55; i++) {
    ctx.fillStyle = `rgba(212,135,58,${Math.random() * 0.12})`;
    ctx.beginPath();
    ctx.arc(Math.random() * W, Math.random() * H, Math.random() * 1.8 + 0.3, 0, Math.PI * 2);
    ctx.fill();
  }

  // Curved interference lines
  for (let i = 0; i < 3; i++) {
    const y0 = 10 + Math.random() * (H - 20);
    ctx.strokeStyle = `rgba(212,135,58,${0.06 + Math.random() * 0.07})`;
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(0, y0);
    ctx.bezierCurveTo(
      W * 0.3, y0 + (Math.random() - 0.5) * 22,
      W * 0.7, y0 + (Math.random() - 0.5) * 22,
      W, 10 + Math.random() * (H - 20)
    );
    ctx.stroke();
  }

  // Characters with per-char wave + slight rotation
  const chars = `${a}  +  ${b}  =  ?`.split('');
  const totalW = chars.length * 13;
  let x = (W - totalW) / 2 + 6;

  ctx.textBaseline = 'middle';

  chars.forEach((char, i) => {
    const y = H / 2 + Math.sin(i * 1.05 + 0.4) * 5;
    const angle = (Math.random() - 0.5) * 0.22;
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate(angle);
    ctx.font = `600 19px "DM Mono", monospace`;
    ctx.fillStyle = 'rgba(0,0,0,0.4)';
    ctx.fillText(char, 1, 1);
    ctx.fillStyle = i % 3 === 0 ? '#D4873A' : i % 3 === 1 ? '#C8A96E' : '#E09848';
    ctx.fillText(char, 0, 0);
    ctx.restore();
    x += 13;
  });

  // Border
  ctx.strokeStyle = 'rgba(212,135,58,0.14)';
  ctx.lineWidth = 1;
  ctx.strokeRect(0.5, 0.5, W - 1, H - 1);
}

function renderCaptchaFallback(cvs) {
  const ctx = cvs.getContext('2d');
  ctx.fillStyle = '#161616';
  ctx.fillRect(0, 0, cvs.width, cvs.height);
  ctx.font = '11px "DM Mono", monospace';
  ctx.fillStyle = '#8A8580';
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillText('Click ↻ to load challenge', cvs.width / 2, cvs.height / 2);
}

function validateInquiryForm(form, courseErrorMsg = 'Please select a program.') {
  let valid = true;

  form.querySelectorAll('.form-error').forEach(el => { el.textContent = ''; });
  form.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));

  function err(id, msg) {
    const input = form.querySelector(`#${id}`);
    const errEl = input?.nextElementSibling;
    input?.classList.add('has-error');
    if (errEl?.classList.contains('form-error')) errEl.textContent = msg;
    if (valid) input?.focus();
    valid = false;
  }

  const name = form.querySelector('#f-name');
  const email = form.querySelector('#f-email');
  const phone = form.querySelector('#f-phone');
  const course = form.querySelector('#f-course');
  const captcha = form.querySelector('#f-captcha');

  if (!name?.value.trim()) err('f-name', 'Please enter your full name.');
  if (!phone?.value.trim()) err('f-phone', 'Please enter your phone number.');
  if (!course?.value) err('f-course', courseErrorMsg);
  if (!email?.value.trim()) err('f-email', 'Please enter your email address.');
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()))
    err('f-email', 'Please enter a valid email address.');
  if (!captcha?.value.trim()) err('f-captcha', 'Please solve the captcha challenge.');
  else if (!/^\d+$/.test(captcha.value.trim()))
    err('f-captcha', 'The answer must be a number.');

  return valid;
}

function initImageLoading() {
  document.querySelectorAll('.img-wrap img').forEach(img => {
    const wrap = img.closest('.img-wrap');
    if (!wrap) return;

    // Image already settled (cached or instant load)
    if (img.complete) {
      if (img.naturalWidth === 0) {
        setImgError(wrap);
      } else {
        wrap.classList.remove('img-loading');
        wrap.classList.add('img-loaded');
      }
      return;
    }

    img.addEventListener('load', () => {
      wrap.classList.remove('img-loading');
      wrap.classList.add('img-loaded');
    }, { once: true });

    img.addEventListener('error', () => setImgError(wrap), { once: true });
  });
}

function setImgError(wrap) {
  if (!wrap) return;
  wrap.classList.remove('img-loading');
  wrap.classList.add('img-error');
}

function initGallery() {
  const strip = document.querySelector('.gallery-strip');
  if (!strip) return;

  const prevBtn = document.querySelector('.gallery-prev');
  const nextBtn = document.querySelector('.gallery-next');
  const items = Array.from(strip.children);
  if (!items.length) return;

  let currentIndex = 0;
  let autoplayId = null;
  let dragStartX = 0;
  let dragStartIndex = 0;
  let isDragging = false;

  const getStep = () => {
    const firstItem = items[0];
    if (!firstItem) return 0;
    const gap = parseFloat(getComputedStyle(strip).gap || '0');
    return firstItem.getBoundingClientRect().width + gap;
  };

  const getMaxOffset = () => {
    const shell = strip.parentElement;
    if (!shell) return 0;
    const extraPadding = 24;
    return Math.max(0, strip.scrollWidth - shell.clientWidth + extraPadding);
  };

  const applyTransform = (offset) => {
    strip.style.transition = 'transform 700ms cubic-bezier(0.22, 1, 0.36, 1)';
    strip.style.transform = `translate3d(${-Math.min(offset, getMaxOffset())}px, 0, 0)`;
  };

  const render = () => {
    const step = getStep();
    applyTransform(currentIndex * step + 12);
  };

  const goTo = (nextIndex) => {
    const maxIndex = items.length - 1;
    currentIndex = Math.max(0, Math.min(nextIndex, maxIndex));
    render();
  };

  const stopAutoplay = () => {
    if (autoplayId) {
      clearInterval(autoplayId);
      autoplayId = null;
    }
  };

  const startAutoplay = () => {
    stopAutoplay();
    autoplayId = setInterval(() => {
      const maxIndex = items.length - 1;
      currentIndex = currentIndex >= maxIndex ? 0 : currentIndex + 1;
      render();
    }, 3200);
  };

  prevBtn?.addEventListener('click', () => {
    stopAutoplay();
    goTo(currentIndex - 1);
    startAutoplay();
  });

  nextBtn?.addEventListener('click', () => {
    stopAutoplay();
    goTo(currentIndex + 1);
    startAutoplay();
  });

  strip.addEventListener('pointerdown', e => {
    isDragging = true;
    stopAutoplay();
    dragStartX = e.clientX;
    dragStartIndex = currentIndex;
    strip.style.transition = 'none';
  });

  strip.addEventListener('pointermove', e => {
    if (!isDragging) return;
    const delta = e.clientX - dragStartX;
    const step = getStep();
    strip.style.transform = `translate3d(${-(dragStartIndex * step) + delta}px, 0, 0)`;
  });

  strip.addEventListener('pointerup', e => {
    if (!isDragging) return;
    isDragging = false;

    const delta = e.clientX - dragStartX;
    const threshold = getStep() * 0.18;

    if (delta < -threshold) {
      goTo(currentIndex + 1);
    } else if (delta > threshold) {
      goTo(currentIndex - 1);
    } else {
      render();
    }

    startAutoplay();
  });

  strip.addEventListener('pointerleave', () => {
    if (!isDragging) return;
    isDragging = false;
    render();
    startAutoplay();
  });

  strip.addEventListener('pointercancel', () => {
    isDragging = false;
    render();
    startAutoplay();
  });

  render();
  startAutoplay();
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

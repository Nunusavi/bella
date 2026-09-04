# Bella Training Center  Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a single-page marketing and enrollment website for Bella Training Center using pure HTML, CSS, and vanilla JavaScript  no frameworks, no jQuery.

**Architecture:** Four files (`index.html`, `style.css`, `main.js`, `config.js`) in the project root alongside an `images/` folder. All editable content (text, contact info, courses, ads) lives in `config.js` as a plain JS object; `main.js` reads it on `DOMContentLoaded` and populates the DOM. Styling uses CSS custom properties exclusively  no hardcoded color or font values outside `:root`.

**Tech Stack:** HTML5, CSS3 (custom properties, grid, flexbox, IntersectionObserver), Vanilla JS ES6+, Google Fonts (Cormorant Garamond, Inter, DM Mono)

---

## Task 1: Scaffold Project Files

**Files:**
- Create: `index.html`
- Create: `style.css`
- Create: `main.js`
- Create: `config.js`

- [ ] **Step 1: Create `config.js` with empty export**

```js
const BELLA_CONFIG = {};
```

- [ ] **Step 2: Create `style.css` with a single rule to confirm link**

```css
body { background: #0D0D0D; }
```

- [ ] **Step 3: Create `main.js` with a confirm log**

```js
document.addEventListener('DOMContentLoaded', () => {
  console.log('Bella TC loaded');
});
```

- [ ] **Step 4: Create `index.html` linking all three files**

```html
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bella Training Center</title>
  <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Inter:wght@300;400;500&family=DM+Mono:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <p style="color:#F0EDE6; padding:40px; font-family:sans-serif;">Scaffold OK</p>
  <script src="config.js"></script>
  <script src="main.js"></script>
</body>
</html>
```

- [ ] **Step 5: Verify scaffold**

Open `index.html` in a browser (double-click the file).
Expected: dark background, white "Scaffold OK" text, no console errors.

- [ ] **Step 6: Commit**

```bash
git init
git add index.html style.css main.js config.js
git commit -m "chore: scaffold project files"
```

---

## Task 2: Write `config.js`  Complete Content

**Files:**
- Modify: `config.js`

- [ ] **Step 1: Replace `config.js` with full content object**

```js
const BELLA_CONFIG = {
  hero: {
    headline: "We train",
    disciplines: [
      "Cinematographers.",
      "Directors.",
      "Storytellers.",
      "Designers.",
      "Editors."
    ],
    backgroundImage: "images/204A9452 (2).JPG",
    ctaText: "Explore Our Programs",
    ctaLink: "#courses"
  },
  about: {
    pullQuote: "Craft is the foundation. Vision is the goal.",
    body: [
      "Bella Training Center was founded on a single belief: that creative skill, when taught with intention, changes lives. We offer intensive, hands-on training across the full spectrum of visual arts and media production.",
      "Our programs are built for students who are serious about their craft  whether you're picking up a camera for the first time or refining a body of work already in progress."
    ]
  },
  courses: [
    {
      name: "Cinematography",
      tagline: "Frame the world with intention.",
      description: "Master lighting, composition, and camera movement to tell stories that move audiences.",
      image: "images/204A9452 (2).JPG"
    },
    {
      name: "Directing",
      tagline: "Lead the vision, guide the story.",
      description: "Develop your directorial voice  from script breakdown to managing cast and crew on set.",
      image: "images/204A9510 (2).JPG"
    },
    {
      name: "Scriptwriting",
      tagline: "Every great film begins with a page.",
      description: "Learn dramatic structure, dialogue, and the craft of writing screenplays that get made.",
      image: "images/204A9527 (2).JPG"
    },
    {
      name: "Creative Writing",
      tagline: "Words that outlast their moment.",
      description: "Develop your literary voice through short fiction, essays, and long-form narrative projects.",
      image: "images/204A9536 (2).JPG"
    },
    {
      name: "Video Editing",
      tagline: "The edit is where the story lives.",
      description: "Cut, pace, and shape raw footage into films that hold attention and carry emotion.",
      image: "images/204A9452 (2).JPG"
    },
    {
      name: "Photo Editing",
      tagline: "Post-production is part of the art.",
      description: "Master colour grading, retouching, and compositing techniques used in professional photo work.",
      image: "images/204A9510 (2).JPG"
    },
    {
      name: "Graphic Design",
      tagline: "Design with purpose and precision.",
      description: "Build a versatile design practice across branding, layout, typography, and visual identity.",
      image: "images/204A9527 (2).JPG"
    },
    {
      name: "Digital Marketing",
      tagline: "Make your work reach the right people.",
      description: "Learn strategy, content creation, analytics, and campaign management for the digital landscape.",
      image: "images/204A9536 (2).JPG"
    },
    {
      name: "Computer Skills",
      tagline: "The tools behind every creative field.",
      description: "Build the technical foundation that powers modern creative work  from file management to software fluency.",
      image: "images/204A9452 (2).JPG"
    }
  ],
  features: [
    {
      icon: "camera",
      label: "Industry Mentors",
      text: "Learn from working professionals in film, design, and media production."
    },
    {
      icon: "pen",
      label: "Hands-On Projects",
      text: "Every course is built around real work, not lectures and theory alone."
    },
    {
      icon: "users",
      label: "Small Class Sizes",
      text: "Focused attention and meaningful feedback in every session."
    },
    {
      icon: "chart",
      label: "Career Support",
      text: "Portfolio reviews, job preparation, and industry connections included."
    }
  ],
  ads: {
    enabled: false,
    text: "Now enrolling  September 2026 cohort.",
    label: "Reserve Your Spot",
    link: "#contact"
  },
  cta: {
    headline: "Your story starts here.",
    subline: "Join the next generation of creative professionals at Bella Training Center.",
    buttonText: "Enroll Now",
    buttonLink: "#contact"
  },
  contact: {
    phone: "+1 (000) 000-0000",
    email: "info@bellatrainingcenter.com",
    address: "123 Creative Avenue, Addis Ababa"
  },
  social: {
    instagram: "",
    facebook: "",
    youtube: "",
    tiktok: ""
  }
};
```

- [ ] **Step 2: Verify config loads**

Open `index.html` in browser, open DevTools console, type `BELLA_CONFIG.courses.length`.
Expected: `9`

- [ ] **Step 3: Commit**

```bash
git add config.js
git commit -m "feat: add full site content config"
```

---

## Task 3: CSS Foundation  Custom Properties, Reset, Typography, Utilities

**Files:**
- Modify: `style.css`

- [ ] **Step 1: Replace `style.css` with foundation styles**

```css
/* ===========================
   Custom Properties
   =========================== */
:root {
  --color-bg:        #0D0D0D;
  --color-surface:   #161616;
  --color-surface-2: #1A1A1A;
  --color-text:      #F0EDE6;
  --color-text-muted:#8A8580;
  --color-accent:    #D4873A;
  --color-accent-dim:#C8A96E;

  --font-display: 'Cormorant Garamond', Georgia, serif;
  --font-body:    'Inter', system-ui, sans-serif;
  --font-mono:    'DM Mono', monospace;

  --nav-height:        64px;
  --section-padding:   clamp(64px, 10vw, 120px);
  --container-max:     1200px;
  --container-padding: clamp(20px, 5vw, 60px);
}

/* ===========================
   Reset
   =========================== */
*, *::before, *::after {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}
html { scroll-behavior: smooth; }
body {
  background: var(--color-bg);
  color: var(--color-text);
  font-family: var(--font-body);
  font-size: 17px;
  line-height: 1.7;
  -webkit-font-smoothing: antialiased;
}
img { display: block; max-width: 100%; }
a { color: inherit; text-decoration: none; }
ul { list-style: none; }
button { cursor: pointer; }

/* ===========================
   Typography
   =========================== */
h1, h2, h3 {
  font-family: var(--font-display);
  font-weight: 600;
  line-height: 1.1;
}
h1 { font-size: clamp(52px, 8vw, 96px); letter-spacing: -0.02em; }
h2 { font-size: clamp(32px, 5vw, 52px); }
h3 { font-size: clamp(20px, 2.5vw, 26px); }

/* ===========================
   Layout Utilities
   =========================== */
.container {
  max-width: var(--container-max);
  margin-inline: auto;
  padding-inline: var(--container-padding);
}

.section-label {
  display: block;
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--color-accent);
  margin-bottom: 16px;
}

.section-title {
  margin-bottom: 56px;
}

/* ===========================
   Scroll Fade-In
   =========================== */
.fade-in {
  opacity: 0;
  transform: translateY(24px);
  transition: opacity 0.6s ease, transform 0.6s ease;
}
.fade-in.visible {
  opacity: 1;
  transform: translateY(0);
}
```

- [ ] **Step 2: Verify typography renders**

Replace `index.html` body content with:
```html
<div class="container" style="padding-top:80px">
  <h1>Bella Training Center</h1>
  <h2>Our Programs</h2>
  <h3>Cinematography</h3>
  <p>Body text in Inter at 17px.</p>
  <span class="section-label">Label Text</span>
</div>
```

Open in browser.
Expected: Cormorant Garamond serif for headings, Inter for body, amber `section-label`, dark background, warm off-white text. If fonts appear as fallback serifs/sans, the Google Fonts link isn't loading  check internet connection.

- [ ] **Step 3: Commit**

```bash
git add style.css
git commit -m "feat: add CSS foundation, custom properties, typography"
```

---

## Task 4: Full HTML Structure

**Files:**
- Modify: `index.html`

- [ ] **Step 1: Replace `index.html` body with complete page structure**

```html
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bella Training Center</title>
  <link rel="icon" type="image/png" href="images/Artboard 7@4x.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Inter:wght@300;400;500&family=DM+Mono:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- Navigation -->
  <nav id="nav" role="navigation" aria-label="Main navigation">
    <a href="#" class="nav-logo">
      <img src="images/Artboard 4@4x.png" alt="Bella Training Center">
    </a>
    <ul class="nav-links">
      <li><a href="#courses">Programs</a></li>
      <li><a href="#about">About</a></li>
      <li><a href="#gallery">Gallery</a></li>
      <li><a href="#enroll">Enroll</a></li>
      <li><a href="#contact">Contact</a></li>
    </ul>
    <button class="nav-hamburger" aria-label="Open navigation menu" aria-expanded="false">
      <span></span>
      <span></span>
      <span></span>
    </button>
  </nav>

  <!-- Mobile Overlay Menu -->
  <div class="nav-overlay" role="dialog" aria-modal="true" aria-label="Navigation menu">
    <button class="nav-overlay-close" aria-label="Close navigation menu">✕</button>
    <a href="#courses">Programs</a>
    <a href="#about">About</a>
    <a href="#gallery">Gallery</a>
    <a href="#enroll">Enroll</a>
    <a href="#contact">Contact</a>
  </div>

  <main>

    <!-- Hero -->
    <section id="hero" aria-label="Hero">
      <div class="hero-bg" role="img" aria-label="Bella Training Center visual arts students"></div>
      <div class="container hero-content">
        <h1>
          <span class="hero-headline">We train</span>
          <span class="hero-discipline" aria-live="polite"></span>
        </h1>
        <a href="#courses" class="hero-cta"></a>
      </div>
      <div class="hero-scroll" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
          <path d="M12 5v14M5 12l7 7 7-7"/>
        </svg>
        Scroll
      </div>
    </section>

    <!-- About -->
    <section id="about" aria-label="About Bella Training Center">
      <div class="container">
        <div class="about-grid fade-in">
          <blockquote class="about-quote"></blockquote>
          <div class="about-body"></div>
        </div>
      </div>
    </section>

    <!-- Courses -->
    <section id="courses" aria-label="Our programs">
      <div class="container">
        <span class="section-label">Our Programs</span>
        <h2 class="section-title fade-in">Built for makers.<br>Taught by professionals.</h2>
        <div class="courses-grid" role="list"></div>
      </div>
    </section>

    <!-- Features -->
    <section id="features" aria-label="Why choose Bella">
      <div class="container">
        <span class="section-label">Why Bella</span>
        <h2 class="section-title fade-in">More than a course.<br>A complete creative education.</h2>
        <div class="features-grid"></div>
      </div>
    </section>

    <!-- Gallery -->
    <section id="gallery" aria-label="Student work gallery">
      <div class="container fade-in">
        <span class="section-label">Student Work</span>
        <h2 class="section-title">The work speaks<br>for itself.</h2>
      </div>
      <div class="gallery-strip" role="list" aria-label="Student work photos">
        <figure role="listitem">
          <img src="images/204A9452 (2).JPG" alt="Bella Training Center student work  cinematography" loading="lazy">
        </figure>
        <figure role="listitem">
          <img src="images/204A9510 (2).JPG" alt="Bella Training Center student work  directing" loading="lazy">
        </figure>
        <figure role="listitem">
          <img src="images/204A9527 (2).JPG" alt="Bella Training Center student work  design" loading="lazy">
        </figure>
        <figure role="listitem">
          <img src="images/204A9536 (2).JPG" alt="Bella Training Center student work  photography" loading="lazy">
        </figure>
      </div>
    </section>

    <!-- Ads Banner  populated by JS if config.ads.enabled is true -->
    <div id="ads-banner"></div>

    <!-- CTA / Enroll -->
    <section id="enroll" aria-label="Enrollment" class="fade-in">
      <div class="container">
        <h2></h2>
        <p></p>
        <a href="#" class="enroll-btn"></a>
      </div>
    </section>

  </main>

  <!-- Footer -->
  <footer id="contact" aria-label="Footer">
    <div class="container">
      <div class="footer-grid">

        <div class="footer-brand">
          <a href="#" class="footer-logo">
            <img src="images/Artboard 4@4x.png" alt="Bella Training Center">
          </a>
          <p class="footer-tagline">Visual Arts Training Center</p>
        </div>

        <nav class="footer-nav" aria-label="Footer navigation">
          <h4>Navigation</h4>
          <ul>
            <li><a href="#courses">Programs</a></li>
            <li><a href="#about">About</a></li>
            <li><a href="#gallery">Gallery</a></li>
            <li><a href="#enroll">Enroll</a></li>
            <li><a href="#contact">Contact</a></li>
          </ul>
        </nav>

        <div class="footer-contact">
          <h4>Contact</h4>
          <address>
            <a href="#" data-contact="phone"></a>
            <a href="#" data-contact="email"></a>
            <span data-contact="address"></span>
          </address>
          <div class="footer-social" aria-label="Social media links"></div>
        </div>

      </div>
      <p class="footer-bottom">
        © <span id="footer-year"></span> Bella Training Center. All rights reserved.
      </p>
    </div>
  </footer>

  <script src="config.js"></script>
  <script src="main.js"></script>
</body>
</html>
```

- [ ] **Step 2: Verify HTML structure loads**

Open `index.html` in browser.
Expected: dark page, no console errors, page sections exist in the DOM (verify in DevTools Elements panel that `#hero`, `#about`, `#courses`, `#gallery`, `#enroll`, `#contact` all exist).

- [ ] **Step 3: Commit**

```bash
git add index.html
git commit -m "feat: add full HTML page structure"
```

---

## Task 5: Navigation CSS + JS

**Files:**
- Modify: `style.css` (append navigation styles)
- Modify: `main.js` (add `initNav`)

- [ ] **Step 1: Append navigation CSS to `style.css`**

```css
/* ===========================
   Navigation
   =========================== */
#nav {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: var(--nav-height);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-inline: var(--container-padding);
  z-index: 100;
  transition: background 0.4s ease;
}
#nav.scrolled {
  background: var(--color-bg);
  border-bottom: 1px solid var(--color-surface-2);
}

.nav-logo img {
  height: 36px;
  mix-blend-mode: screen;
}

.nav-links {
  display: flex;
  gap: 36px;
  align-items: center;
}
.nav-links a {
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--color-text-muted);
  transition: color 0.2s;
}
.nav-links a:hover { color: var(--color-accent); }

/* Hamburger button */
.nav-hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  background: none;
  border: none;
  padding: 6px;
}
.nav-hamburger span {
  display: block;
  width: 24px;
  height: 1.5px;
  background: var(--color-text);
  transition: transform 0.3s, opacity 0.3s;
}

/* Mobile overlay */
.nav-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: var(--color-bg);
  z-index: 99;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 32px;
}
.nav-overlay.open { display: flex; }
.nav-overlay a {
  font-family: var(--font-display);
  font-size: clamp(28px, 5vw, 40px);
  color: var(--color-text);
  transition: color 0.2s;
}
.nav-overlay a:hover { color: var(--color-accent); }

.nav-overlay-close {
  position: absolute;
  top: 20px;
  right: var(--container-padding);
  background: none;
  border: none;
  color: var(--color-text-muted);
  font-size: 24px;
  font-family: var(--font-mono);
  transition: color 0.2s;
}
.nav-overlay-close:hover { color: var(--color-text); }

@media (max-width: 767px) {
  .nav-links { display: none; }
  .nav-hamburger { display: flex; }
}
```

- [ ] **Step 2: Replace `main.js` with nav init**

```js
document.addEventListener('DOMContentLoaded', () => {
  initNav();
});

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
  overlay?.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', closeMenu);
  });
}
```

- [ ] **Step 3: Verify nav behavior**

Open `index.html` in browser.
Expected:
- Logo visible top-left (amber/white via `mix-blend-mode: screen`), nav links top-right
- Scroll down 100px → nav background fills to `#0D0D0D` with subtle bottom border
- At mobile width (< 768px, use DevTools resize): hamburger appears, desktop links hide
- Click hamburger → full-screen overlay opens with large serif links
- Press Escape or click outside → overlay closes

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: navigation with scroll fill and mobile overlay"
```

---

## Task 6: Hero Section CSS + JS

**Files:**
- Modify: `style.css` (append hero styles)
- Modify: `main.js` (add `initHero`, call it in DOMContentLoaded)

- [ ] **Step 1: Append hero CSS to `style.css`**

```css
/* ===========================
   Hero
   =========================== */
#hero {
  position: relative;
  height: 100vh;
  height: 100svh;
  display: flex;
  align-items: center;
  overflow: hidden;
}

.hero-bg {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
}
.hero-bg::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(
    to bottom,
    rgba(13, 13, 13, 0.55) 0%,
    rgba(13, 13, 13, 0.92) 100%
  );
}

.hero-content {
  position: relative;
  z-index: 1;
  padding-top: var(--nav-height);
}

.hero-headline {
  display: block;
  color: var(--color-text);
}

.hero-discipline {
  display: block;
  color: var(--color-accent);
  font-style: italic;
  transition: opacity 0.3s ease;
}
.hero-discipline.fading { opacity: 0; }

.hero-cta {
  display: inline-block;
  margin-top: 48px;
  padding: 14px 36px;
  border: 1px solid var(--color-accent);
  color: var(--color-text);
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  transition: background 0.3s ease, color 0.3s ease;
}
.hero-cta:hover {
  background: var(--color-accent);
  color: var(--color-bg);
}

.hero-scroll {
  position: absolute;
  bottom: 32px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  color: var(--color-text-muted);
  font-family: var(--font-mono);
  font-size: 10px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  animation: heroScrollBounce 2.2s ease-in-out infinite;
}
@keyframes heroScrollBounce {
  0%, 100% { transform: translateX(-50%) translateY(0); }
  50%       { transform: translateX(-50%) translateY(7px); }
}
```

- [ ] **Step 2: Update `main.js` to add `initHero` and call it**

```js
document.addEventListener('DOMContentLoaded', () => {
  initNav();
  initHero();
});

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
  overlay?.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', closeMenu);
  });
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
```

- [ ] **Step 3: Verify hero section**

Open `index.html` in browser.
Expected:
- Full-viewport dark hero with the photo as background (darkened by gradient overlay)
- Large serif headline: "We train" on line 1, animated discipline word in amber italic below it
- Discipline word cycles every 2.5 seconds with a fade transition
- Amber outlined CTA button below  fills amber on hover
- Bouncing scroll arrow at the bottom center

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: hero section with animated discipline cycling"
```

---

## Task 7: About Section CSS + JS Population

**Files:**
- Modify: `style.css` (append about styles)
- Modify: `main.js` (add `populateAbout`, call in DOMContentLoaded)

- [ ] **Step 1: Append about CSS to `style.css`**

```css
/* ===========================
   About
   =========================== */
#about {
  padding-block: var(--section-padding);
}

.about-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 80px;
  align-items: start;
}

.about-quote {
  font-family: var(--font-display);
  font-style: italic;
  font-size: clamp(22px, 3vw, 34px);
  line-height: 1.35;
  color: var(--color-text);
  border-left: 2px solid var(--color-accent);
  padding-left: 28px;
}

.about-body p {
  color: var(--color-text-muted);
  margin-bottom: 16px;
}
.about-body p:last-child { margin-bottom: 0; }

@media (max-width: 767px) {
  .about-grid {
    grid-template-columns: 1fr;
    gap: 40px;
  }
}
```

- [ ] **Step 2: Add `populateAbout` to `main.js` and call it**

```js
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
  overlay?.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', closeMenu);
  });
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
```

- [ ] **Step 3: Verify about section**

Scroll down past the hero in the browser.
Expected:
- Two-column layout: pull-quote left with amber left border, body paragraphs right
- Pull-quote in Cormorant Garamond italic
- Body text in Inter, muted colour
- On mobile width: stacks into single column

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: about section with pull-quote layout"
```

---

## Task 8: Courses Grid CSS + JS Population

**Files:**
- Modify: `style.css` (append courses styles)
- Modify: `main.js` (add `populateCourses`, call in DOMContentLoaded)

- [ ] **Step 1: Append courses CSS to `style.css`**

```css
/* ===========================
   Courses
   =========================== */
#courses {
  padding-block: var(--section-padding);
}

.courses-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 2px;
}

.course-card {
  position: relative;
  overflow: hidden;
  aspect-ratio: 4 / 3;
  background: var(--color-surface);
  border: 1px solid transparent;
  transition: border-color 0.3s ease;
}
.course-card:hover { border-color: var(--color-accent); }

.course-card figure {
  position: absolute;
  inset: 0;
  margin: 0;
}
.course-card figure img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: brightness(0.4);
  transition: transform 0.6s ease, filter 0.4s ease;
}
.course-card:hover figure img {
  transform: scale(1.05);
  filter: brightness(0.25);
}

.card-base {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 24px;
  z-index: 1;
  background: linear-gradient(transparent, rgba(13, 13, 13, 0.8));
}
.card-base h3 {
  font-size: 18px;
  margin-bottom: 4px;
}
.card-base .card-tagline {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-muted);
  letter-spacing: 0.05em;
}

.card-overlay {
  position: absolute;
  inset: 0;
  padding: 28px;
  z-index: 2;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  opacity: 0;
  transition: opacity 0.35s ease;
  background: linear-gradient(transparent 15%, rgba(13, 13, 13, 0.96) 60%);
}
.course-card:hover .card-overlay { opacity: 1; }

.card-overlay h3 {
  font-size: 18px;
  margin-bottom: 8px;
}
.card-overlay p {
  font-size: 13px;
  color: var(--color-text-muted);
  margin-bottom: 16px;
  line-height: 1.6;
}
.card-link {
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-accent);
}

@media (max-width: 1023px) {
  .courses-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 767px) {
  .courses-grid { grid-template-columns: 1fr; }
}
```

- [ ] **Step 2: Add `populateCourses` to `main.js`**

Add this function and call it in `DOMContentLoaded`:

```js
function populateCourses() {
  const grid = document.querySelector('.courses-grid');
  if (!grid) return;

  grid.innerHTML = BELLA_CONFIG.courses.map(course => `
    <article class="course-card fade-in" role="listitem">
      <figure>
        <img
          src="${course.image}"
          alt="${course.name} course at Bella Training Center"
          loading="lazy"
        >
      </figure>
      <div class="card-base">
        <h3>${course.name}</h3>
        <span class="card-tagline">${course.tagline}</span>
      </div>
      <div class="card-overlay" aria-hidden="true">
        <h3>${course.name}</h3>
        <p>${course.description}</p>
        <span class="card-link">Learn More →</span>
      </div>
    </article>
  `).join('');
}
```

Update `DOMContentLoaded` to include it:
```js
document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  initNav();
  initHero();
});
```

- [ ] **Step 3: Verify courses grid**

Open in browser and scroll to the courses section.
Expected:
- 3-column grid of 9 cards (3 rows × 3 columns)
- Each card has a darkened photo background with course name and tagline at the bottom
- Hover over any card: image darkens further, overlay fades in showing description and amber "Learn More →" text, amber border glows around the card
- On tablet (768–1023px): 2-column grid
- On mobile (< 768px): single column

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: courses grid with hover overlay, populated from config"
```

---

## Task 9: Features Section CSS + JS Population

**Files:**
- Modify: `style.css` (append features styles)
- Modify: `main.js` (add `populateFeatures`, call in DOMContentLoaded)

- [ ] **Step 1: Append features CSS to `style.css`**

```css
/* ===========================
   Features
   =========================== */
#features {
  padding-block: var(--section-padding);
  background: var(--color-surface);
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 48px 80px;
}

.feature-item {
  display: flex;
  gap: 20px;
  align-items: flex-start;
}

.feature-icon {
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  color: var(--color-accent);
  margin-top: 4px;
}
.feature-icon svg {
  width: 100%;
  height: 100%;
}

.feature-item h3 {
  font-size: 18px;
  margin-bottom: 6px;
}
.feature-item p {
  font-size: 15px;
  color: var(--color-text-muted);
  line-height: 1.65;
}

@media (max-width: 767px) {
  .features-grid {
    grid-template-columns: 1fr;
    gap: 36px;
  }
}
```

- [ ] **Step 2: Add `populateFeatures` to `main.js`**

Add the SVG icons object and function, and include the call in `DOMContentLoaded`:

```js
const FEATURE_ICONS = {
  camera: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
    <circle cx="12" cy="13" r="4"/>
  </svg>`,
  pen: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
    <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
  </svg>`,
  users: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="9" cy="7" r="4"/>
    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
  </svg>`,
  chart: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
    <line x1="18" y1="20" x2="18" y2="10"/>
    <line x1="12" y1="20" x2="12" y2="4"/>
    <line x1="6" y1="20" x2="6" y2="14"/>
  </svg>`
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
```

Update `DOMContentLoaded`:
```js
document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  populateFeatures();
  initNav();
  initHero();
});
```

- [ ] **Step 3: Verify features section**

Scroll to features section in browser.
Expected:
- Dark surface background distinguishes section from courses
- 2×2 grid of 4 feature items: amber SVG icon left, label + description right
- On mobile: stacks to 1 column

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: features section with SVG icons, populated from config"
```

---

## Task 10: Gallery Strip CSS + JS Drag Scroll

**Files:**
- Modify: `style.css` (append gallery styles)
- Modify: `main.js` (add `initGallery`, call in DOMContentLoaded)

- [ ] **Step 1: Append gallery CSS to `style.css`**

```css
/* ===========================
   Gallery
   =========================== */
#gallery {
  padding-block: var(--section-padding);
}

#gallery .container {
  margin-bottom: 40px;
}

.gallery-strip {
  display: flex;
  gap: 12px;
  overflow-x: auto;
  scroll-snap-type: x mandatory;
  -webkit-overflow-scrolling: touch;
  cursor: grab;
  padding-inline: var(--container-padding);
  padding-bottom: 12px;
}
.gallery-strip:active { cursor: grabbing; }

.gallery-strip::-webkit-scrollbar { height: 2px; }
.gallery-strip::-webkit-scrollbar-track { background: var(--color-surface); }
.gallery-strip::-webkit-scrollbar-thumb { background: var(--color-accent); }

.gallery-strip figure {
  flex-shrink: 0;
  scroll-snap-align: start;
  width: 400px;
  height: 280px;
  margin: 0;
  overflow: hidden;
  border-radius: 2px;
}
.gallery-strip figure img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  pointer-events: none;
  transition: transform 0.4s ease;
}
.gallery-strip figure:hover img { transform: scale(1.03); }

@media (max-width: 767px) {
  .gallery-strip figure {
    width: 280px;
    height: 200px;
  }
}
```

- [ ] **Step 2: Add `initGallery` to `main.js`**

Add the function and call it in `DOMContentLoaded`:

```js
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
  strip.addEventListener('mouseup', () => { isDragging = false; });
  strip.addEventListener('mousemove', e => {
    if (!isDragging) return;
    e.preventDefault();
    const x = e.pageX - strip.offsetLeft;
    strip.scrollLeft = scrollLeft - (x - startX);
  });
}
```

Update `DOMContentLoaded`:
```js
document.addEventListener('DOMContentLoaded', () => {
  populateAbout();
  populateCourses();
  populateFeatures();
  initNav();
  initHero();
  initGallery();
});
```

- [ ] **Step 3: Verify gallery strip**

Scroll to gallery section in browser.
Expected:
- Horizontal strip of 4 photos at consistent 400×280px
- Strip is scrollable horizontally; scroll bar appears as a thin amber line
- Click and drag left/right to scroll  cursor changes to `grab`/`grabbing`
- Hover over image: subtle scale zoom

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: gallery horizontal scroll strip with drag support"
```

---

## Task 11: Ads Banner, CTA Section, Footer  CSS + JS

**Files:**
- Modify: `style.css` (append remaining section styles)
- Modify: `main.js` (add `populateAds`, `populateCTA`, `populateFooter`, call all in DOMContentLoaded)

- [ ] **Step 1: Append ads, CTA, and footer CSS to `style.css`**

```css
/* ===========================
   Ads Banner
   =========================== */
#ads-banner {
  border-top: 1px solid var(--color-accent);
  border-bottom: 1px solid var(--color-accent);
}
.ads-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  padding-block: 32px;
}
.ads-text {
  font-family: var(--font-display);
  font-size: clamp(18px, 2.5vw, 26px);
  color: var(--color-text);
}
.ads-btn {
  flex-shrink: 0;
  display: inline-block;
  padding: 12px 28px;
  border: 1px solid var(--color-accent);
  color: var(--color-text);
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  white-space: nowrap;
  transition: background 0.3s ease, color 0.3s ease;
}
.ads-btn:hover {
  background: var(--color-accent);
  color: var(--color-bg);
}
@media (max-width: 767px) {
  .ads-inner { flex-direction: column; align-items: flex-start; }
}

/* ===========================
   CTA / Enroll
   =========================== */
#enroll {
  padding-block: var(--section-padding);
  text-align: center;
  background: var(--color-surface);
}
#enroll h2 { margin-bottom: 16px; }
#enroll > .container > p {
  color: var(--color-text-muted);
  max-width: 480px;
  margin-inline: auto;
  margin-bottom: 40px;
}
.enroll-btn {
  display: inline-block;
  padding: 16px 52px;
  background: var(--color-accent);
  color: var(--color-bg);
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  transition: opacity 0.3s ease;
}
.enroll-btn:hover { opacity: 0.82; }

/* ===========================
   Footer
   =========================== */
footer {
  padding-block: 64px 40px;
  border-top: 1px solid var(--color-surface-2);
}

.footer-grid {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1fr;
  gap: 60px;
  margin-bottom: 48px;
}

.footer-logo img {
  height: 32px;
  mix-blend-mode: screen;
  margin-bottom: 12px;
}
.footer-tagline {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-muted);
  letter-spacing: 0.06em;
}

.footer-nav h4,
.footer-contact h4 {
  font-family: var(--font-mono);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-accent);
  margin-bottom: 20px;
}

.footer-nav ul { display: flex; flex-direction: column; gap: 12px; }
.footer-nav a {
  font-size: 14px;
  color: var(--color-text-muted);
  transition: color 0.2s;
}
.footer-nav a:hover { color: var(--color-text); }

.footer-contact address {
  font-style: normal;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.footer-contact address a,
.footer-contact address span {
  font-size: 14px;
  color: var(--color-text-muted);
  transition: color 0.2s;
}
.footer-contact address a:hover { color: var(--color-text); }

.footer-social {
  display: flex;
  gap: 16px;
  margin-top: 20px;
}
.footer-social a {
  color: var(--color-text-muted);
  transition: color 0.2s;
  line-height: 0;
}
.footer-social a:hover { color: var(--color-accent); }
.footer-social svg { width: 18px; height: 18px; }

.footer-bottom {
  padding-top: 24px;
  border-top: 1px solid var(--color-surface-2);
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-muted);
}

@media (max-width: 767px) {
  .footer-grid { grid-template-columns: 1fr; gap: 40px; }
}
@media (min-width: 768px) and (max-width: 1023px) {
  .footer-grid { grid-template-columns: 1fr 1fr; }
  .footer-brand { grid-column: 1 / -1; }
}
```

- [ ] **Step 2: Add `populateAds`, `populateCTA`, `populateFooter` to `main.js`**

Add these three functions:

```js
const SOCIAL_ICONS = {
  instagram: {
    label: 'Instagram',
    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
      <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
      <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
      <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
    </svg>`
  },
  facebook: {
    label: 'Facebook',
    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
      <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
    </svg>`
  },
  youtube: {
    label: 'YouTube',
    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
      <path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 0 0-1.95 1.96A29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58A2.78 2.78 0 0 0 3.41 19.6C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.95-1.95A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/>
      <polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/>
    </svg>`
  },
  tiktok: {
    label: 'TikTok',
    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
      <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>
    </svg>`
  }
};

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

  const h2 = section.querySelector('h2');
  const p = section.querySelector('p');
  const btn = section.querySelector('.enroll-btn');

  if (h2) h2.textContent = c.headline;
  if (p) p.textContent = c.subline;
  if (btn) { btn.textContent = c.buttonText; btn.href = c.buttonLink; }
}

function populateFooter() {
  const c = BELLA_CONFIG.contact;
  const s = BELLA_CONFIG.social;

  const phoneEl  = document.querySelector('[data-contact="phone"]');
  const emailEl  = document.querySelector('[data-contact="email"]');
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
```

Update `DOMContentLoaded`:
```js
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
});
```

- [ ] **Step 3: Verify ads, CTA, and footer**

Open in browser and scroll to the bottom.
Expected:
- Ads banner: not visible (because `config.ads.enabled` is `false`)
- CTA section: dark surface, centered "Your story starts here." headline, sub-line, amber-filled "Enroll Now" button
- Footer: 3 columns  logo+tagline | nav links | contact info
- Contact info shows placeholder phone, email, address from config
- Social icons column is empty (all social URLs are empty strings in config  no icons render, no empty links)
- Footer copyright shows current year
- On mobile: footer stacks to single column

To test the ads banner: temporarily set `BELLA_CONFIG.ads.enabled = true` in config.js, refresh.
Expected: amber-bordered banner appears between gallery and CTA with text and button.
Set back to `false` when done.

- [ ] **Step 4: Commit**

```bash
git add style.css main.js
git commit -m "feat: ads banner, CTA, and footer with config-driven population"
```

---

## Task 12: IntersectionObserver Scroll Animations

**Files:**
- Modify: `main.js` (add `initScrollObserver`, call in DOMContentLoaded)

- [ ] **Step 1: Add `initScrollObserver` to `main.js`**

Add this function:

```js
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
```

Update `DOMContentLoaded`  `initScrollObserver` must run AFTER all populate functions so it finds the dynamically-created `.fade-in` elements inside the courses and features grids:

```js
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
  initScrollObserver(); // must be last  observes elements created by populate functions
});
```

- [ ] **Step 2: Verify scroll animations**

Open `index.html` in browser. Scroll down slowly through each section.
Expected:
- About section fades in and slides up when it enters the viewport
- Courses section title fades in, then each course card fades in individually as you scroll
- Features section title and each feature item fade in
- Gallery heading fades in
- CTA section fades in
- No element is invisible while in the viewport before scrolling  only elements below the fold start hidden

- [ ] **Step 3: Commit**

```bash
git add main.js
git commit -m "feat: IntersectionObserver scroll fade-in animations"
```

---

## Task 13: Responsive Polish + Final Verification

**Files:**
- Modify: `style.css` (final responsive adjustments)

- [ ] **Step 1: Add responsive padding and spacing overrides**

Append to `style.css`:

```css
/* ===========================
   Responsive Adjustments
   =========================== */

/* Reduce section padding on mobile */
@media (max-width: 767px) {
  .section-title {
    margin-bottom: 36px;
  }
  .hero-content h1 {
    font-size: clamp(40px, 11vw, 64px);
  }
  .hero-cta {
    margin-top: 32px;
  }
  #features {
    padding-block: 64px;
  }
  .footer-grid {
    gap: 32px;
  }
}

/* Prevent horizontal overflow */
body { overflow-x: hidden; }

/* Ensure gallery strip doesn't create page-level horizontal scroll */
#gallery { overflow: hidden; }
.gallery-strip { width: 100%; }
```

- [ ] **Step 2: Full cross-section verification checklist**

Open `index.html` in a browser. Verify each item:

**Desktop (> 1024px):**
- [ ] Nav: logo left, 5 links right, transparent over hero, fills on scroll
- [ ] Hero: full-viewport, photo background with dark overlay, large serif headline, cycling amber discipline text, amber CTA button, bouncing scroll arrow
- [ ] About: 2-column pull-quote + body
- [ ] Courses: 3-column grid, 9 cards, hover overlays work
- [ ] Features: 2×2 grid with amber icons
- [ ] Gallery: horizontal scroll strip, drag works
- [ ] Ads: hidden (config.ads.enabled = false)
- [ ] CTA: centered headline + amber filled button
- [ ] Footer: 3-column with contact placeholders, year auto-updates

**Tablet (768–1023px, use DevTools device toolbar):**
- [ ] Nav: still shows desktop links
- [ ] Courses: 2-column grid
- [ ] Footer: 2-column

**Mobile (< 768px):**
- [ ] Nav: hamburger visible, desktop links hidden
- [ ] Hamburger click: overlay opens, links large and centered
- [ ] Escape key: overlay closes
- [ ] About: single column
- [ ] Courses: single column
- [ ] Features: single column
- [ ] Gallery: narrower images, still scrollable and draggable
- [ ] Footer: single column

- [ ] **Step 3: Test config editability**

In `config.js`, change `cta.headline` to `"The future is creative."`, save, refresh.
Expected: CTA section headline updates immediately  no other files needed to change.

Change `ads.enabled` to `true`, save, refresh.
Expected: Ads banner appears between gallery and CTA with the configured text.

Change it back to `false` and restore the original headline.

- [ ] **Step 4: Final commit**

```bash
git add style.css
git commit -m "feat: responsive polish and final adjustments"
```

---

## Complete `main.js` Reference

For reference, here is the complete final `main.js` with all functions in their final form:

```js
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
  initScrollObserver();
});

// ─── Icons ───────────────────────────────────────────────────────────────────

const FEATURE_ICONS = {
  camera: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>`,
  pen:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>`,
  users:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
  chart:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>`
};

const SOCIAL_ICONS = {
  instagram: { label: 'Instagram', svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>` },
  facebook:  { label: 'Facebook',  svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>` },
  youtube:   { label: 'YouTube',   svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 0 0-1.95 1.96A29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58A2.78 2.78 0 0 0 3.41 19.6C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.95-1.95A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>` },
  tiktok:    { label: 'TikTok',    svg: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>` }
};

// ─── Config Population ────────────────────────────────────────────────────────

function populateAbout() {
  const quoteEl = document.querySelector('.about-quote');
  if (quoteEl) quoteEl.textContent = BELLA_CONFIG.about.pullQuote;

  const bodyEl = document.querySelector('.about-body');
  if (bodyEl) bodyEl.innerHTML = BELLA_CONFIG.about.body.map(p => `<p>${p}</p>`).join('');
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
        <span class="card-link">Learn More →</span>
      </div>
    </article>
  `).join('');
}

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
  if (h2)  h2.textContent = c.headline;
  if (p)   p.textContent  = c.subline;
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

// ─── Navigation ───────────────────────────────────────────────────────────────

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
  overlay?.addEventListener('click', e => { if (e.target === overlay) closeMenu(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });
  overlay?.querySelectorAll('a').forEach(a => a.addEventListener('click', closeMenu));
}

// ─── Hero ─────────────────────────────────────────────────────────────────────

function initHero() {
  const heroBg = document.querySelector('.hero-bg');
  if (heroBg) heroBg.style.backgroundImage = `url('${BELLA_CONFIG.hero.backgroundImage}')`;

  const ctaEl = document.querySelector('.hero-cta');
  if (ctaEl) { ctaEl.textContent = BELLA_CONFIG.hero.ctaText; ctaEl.href = BELLA_CONFIG.hero.ctaLink; }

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

// ─── Gallery ─────────────────────────────────────────────────────────────────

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

// ─── Scroll Observer ─────────────────────────────────────────────────────────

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
```

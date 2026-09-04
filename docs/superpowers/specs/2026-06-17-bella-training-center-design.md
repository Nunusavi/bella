# Bella Training Center  Website Design Spec
**Date:** 2026-06-17  
**Type:** Marketing + Enrollment Website  
**Stack:** Pure HTML / CSS / JavaScript  no frameworks, no jQuery

---

## 1. Project Overview

A flagship single-page marketing and enrollment website for **Bella Training Center**, a visual arts training center offering courses across 9 disciplines:

> Cinematography · Directing · Scriptwriting · Creative Writing · Video Editing · Photo Editing · Graphic Design · Digital Marketing · Computer Skills

The site must feel editorial and cinematic  designed by artists, for artists. Not generic, not corporate.

---

## 2. File Structure

```
bella/
├── index.html
├── style.css
├── main.js
├── config.js           ← single source of truth for all editable content
└── images/
    ├── Artboard 4@4x.png   ← primary logo (nav + footer)
    ├── Artboard 5@4x.png   ← reserved variant
    ├── Artboard 6@4x.png   ← wordmark variant
    ├── Artboard 7@4x.png   ← icon mark (favicon)
    ├── 204A9452 (2).JPG    ← photo pool (cycled across course cards + hero)
    ├── 204A9510 (2).JPG
    ├── 204A9527 (2).JPG
    └── 204A9536 (2).JPG
```

---

## 3. Color System

All colors defined as CSS custom properties on `:root`:

| Token | Value | Usage |
|-------|-------|-------|
| `--color-bg` | `#0D0D0D` | Page background |
| `--color-surface` | `#161616` | Card and section surfaces |
| `--color-surface-2` | `#1A1A1A` | Subtle depth layer |
| `--color-text` | `#F0EDE6` | Primary text (warm off-white) |
| `--color-text-muted` | `#8A8580` | Secondary / supporting text |
| `--color-accent` | `#D4873A` | Deep amber  hover, borders, active states |
| `--color-accent-dim` | `#C8A96E` | Muted gold  decorative only |

The amber accent matches the Bella logo's existing palette  logo feels native to the site.

---

## 4. Typography

Loaded via Google Fonts. No system fonts.

| Font | Role |
|------|------|
| Cormorant Garamond | H1, H2 display headlines  editorial, serif |
| Inter | Body copy, paragraphs, card descriptions |
| DM Mono | Nav labels, tags, footer copyright, captions |

**Type Scale:**

| Level | Size | Notes |
|-------|------|-------|
| H1 | 72–96px | Loose letter-spacing, hero use only |
| H2 | 40–52px | Section titles |
| H3 | 22–28px | Card names, sub-headings |
| Body | 16–18px | 1.7 line-height |
| Label | 11–13px | 0.12em tracking, DM Mono |

---

## 5. Page Sections

### 5.1 Navigation
- Fixed, `height: 64px`, transparent over hero
- Fills to `--color-bg` on scroll past 80px (JS adds `.scrolled` class to `<nav>`)
- Left: `Artboard 4@4x.png` logo, `height: 36px`, `mix-blend-mode: screen`  makes the brown background transparent on dark site, keeps amber + white portions visible
- Right: 5 links  `Programs · About · Gallery · Enroll · Contact`  DM Mono, uppercase, 12px
- Mobile (< 768px): hamburger → full-screen overlay, links stagger in, Escape or outside-click closes

### 5.2 Hero Section
- Full viewport (`height: 100vh` fallback + `height: 100svh` for mobile browser chrome)
- Background: image from `config.js` (`hero.backgroundImage`) + `linear-gradient(rgba(13,13,13,0.75), rgba(13,13,13,0.92))` overlay
- H1: `"We train"` (static) + animated discipline word below
- Cycling text: JS `setInterval` 2500ms, opacity fade 0→1 (0.3s), cycles through config array
- CTA: `"Explore Our Programs"`  amber border, transparent fill, fills amber on hover
- Scroll indicator arrow at bottom center

### 5.3 About / Mission Strip
- 2-column: pull-quote left (Cormorant Garamond italic, amber left-border accent) + body paragraphs right
- No image  typographic section only
- Content editable via `config.js`

### 5.4 Courses Grid
- CSS Grid: 3 cols (desktop) → 2 cols (tablet) → 1 col (mobile)
- 9 cards, one per discipline
- Each card: photo (`object-fit: cover`, consistent aspect ratio), H3 course name, tagline
- Hover state: amber border glow + overlay fades in (description + `"Learn More →"` link)
- 4 available photos cycled across 9 cards (`index % 4`)
- All course data from `config.js`

### 5.5 Why Bella / Features
- 4 differentiators in 2×2 grid (desktop) / stacked (mobile)
- Each: amber SVG icon + bold label + one sentence
- Suggested entries: Industry Mentors · Hands-On Projects · Small Class Sizes · Career Support
- All editable in `config.js`

### 5.6 Gallery Strip
- Horizontal scroll strip, all 4 photos
- `overflow-x: auto`, `scroll-snap-type: x mandatory`
- JS drag-to-scroll (mousedown/mousemove/mouseup, ~20 lines)
- Images: `400×280px`, `object-fit: cover`, `border-radius: 2px`

### 5.7 Advertisement Banner (config-driven)
- Optional full-width strip between Gallery and CTA
- Controlled by `BELLA_CONFIG.ads.enabled`  if `false`, nothing renders (zero DOM impact)
- When enabled: dark amber-tinted band, bold text + CTA button
- Text, label, and link all set in `config.js`

### 5.8 Enrollment CTA Banner
- Full-width, `--color-surface` background
- Big H2 headline + sub-line + amber `"Enroll Now"` button
- Button link configurable in `config.js`

### 5.9 Footer
- 3-column: logo + tagline | nav links | contact info + social icons
- Social icons: SVG inline (Instagram, Facebook, YouTube, TikTok)  only renders icons where URL is non-empty in config
- Copyright line in DM Mono, 12px
- All contact and social data from `config.js`

---

## 6. config.js Structure

```js
const BELLA_CONFIG = {
  hero: {
    headline: "We train",
    disciplines: ["Cinematographers.", "Directors.", "Storytellers.", "Designers.", "Editors."],
    backgroundImage: "images/204A9452 (2).JPG",
    ctaText: "Explore Our Programs",
    ctaLink: "#courses"
  },
  about: {
    pullQuote: "Craft is the foundation. Vision is the goal.",
    body: ["Paragraph one...", "Paragraph two..."]
  },
  courses: [
    { name: "Cinematography", tagline: "...", description: "...", image: "images/204A9452 (2).JPG" },
    { name: "Directing", tagline: "...", description: "...", image: "images/204A9510 (2).JPG" },
    { name: "Scriptwriting", tagline: "...", description: "...", image: "images/204A9527 (2).JPG" },
    { name: "Creative Writing", tagline: "...", description: "...", image: "images/204A9536 (2).JPG" },
    { name: "Video Editing", tagline: "...", description: "...", image: "images/204A9452 (2).JPG" },
    { name: "Photo Editing", tagline: "...", description: "...", image: "images/204A9510 (2).JPG" },
    { name: "Graphic Design", tagline: "...", description: "...", image: "images/204A9527 (2).JPG" },
    { name: "Digital Marketing", tagline: "...", description: "...", image: "images/204A9536 (2).JPG" },
    { name: "Computer Skills", tagline: "...", description: "...", image: "images/204A9452 (2).JPG" }
  ],
  features: [
    { icon: "camera", label: "Industry Mentors", text: "Learn from working professionals in film, design, and media." },
    { icon: "pen", label: "Hands-On Projects", text: "Every course is built around real work, not just theory." },
    { icon: "users", label: "Small Class Sizes", text: "Focused attention and meaningful feedback every session." },
    { icon: "chart", label: "Career Support", text: "Portfolio reviews, job prep, and industry connections." }
  ],
  ads: {
    enabled: false,
    text: "Now enrolling  September 2026 cohort.",
    label: "Reserve Your Spot",
    link: "#contact"
  },
  cta: {
    headline: "Your story starts here.",
    subline: "Join the next generation of creative professionals.",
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

---

## 7. JavaScript Behavior

| Behavior | Mechanism |
|----------|-----------|
| Nav fill on scroll | `scroll` listener → `.scrolled` class on `<nav>` → CSS transition |
| Section fade-in | `IntersectionObserver` (threshold 0.2) → `.visible` class → CSS `opacity` + `translateY` |
| Hero text cycling | `setInterval` 2500ms, opacity fade swap |
| Mobile menu | `.menu-open` toggle on `<body>`, Escape key + outside-click close |
| Gallery drag-scroll | `mousedown/mousemove/mouseup` on strip element |
| Config population | `DOMContentLoaded` → read `BELLA_CONFIG` → `textContent`/`setAttribute` per element |
| Ads rendering | Check `BELLA_CONFIG.ads.enabled` → create + insert element or skip |

---

## 8. Responsive Breakpoints

| Breakpoint | Layout changes |
|------------|---------------|
| < 768px | Mobile nav overlay, single-column grid, stacked about section |
| 768px–1024px | 2-column course grid, 2-column features |
| > 1024px | 3-column course grid, 2×2 features, full nav |

---

## 9. Image Handling

- All images wrapped in `<figure>` tags where semantic
- `loading="lazy"` on all non-hero images
- `alt` text placeholders included for all images
- Hero image: full-bleed background via CSS `background-image` with gradient overlay
- Course cards: `<img>` inside card, `object-fit: cover`, fixed aspect ratio via `aspect-ratio: 16/10`

---

## 10. What to Avoid

- No Bootstrap or framework defaults
- No drop shadows on cards (use border + glow instead)
- No competing accent colors
- No system fonts
- No auto-playing media
- No jQuery or external JS libraries

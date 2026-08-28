# Bella Blog CMS — Design Spec
**Date:** 2026-08-28
**Type:** Laravel CMS + Public Blog + Admin Panel
**Stack:** Laravel 11, Filament 3, Blade, MySQL, TipTap rich text

---

## 1. Project Overview

A Laravel application at `blog.bellatrainingcenter.com` that serves three purposes:

1. **Public blog** — editorial content published by the Bella admin, styled to match the existing static site
2. **CMS admin panel** — replaces the existing `admin.php`, manages blog posts, categories, tags, inquiries, and registrations
3. **Enrollment API** — receives form submissions from the existing static site (`bellatrainingcenter.com`), replacing `save.php` and `captcha.php`

The existing static site at `bellatrainingcenter.com` remains unchanged except for two small additions: a "Blog" nav link and updated form submission targets.

---

## 2. Architecture

### Directory layout

```
/bella/          ← existing static site (minor changes only)
/bella-blog/     ← new Laravel 11 project
```

### URL map

| Surface | URL |
|---|---|
| Main static site | `bellatrainingcenter.com` |
| Public blog index | `blog.bellatrainingcenter.com` |
| Single post | `blog.bellatrainingcenter.com/{slug}` |
| Category archive | `blog.bellatrainingcenter.com/category/{slug}` |
| Tag archive | `blog.bellatrainingcenter.com/tag/{slug}` |
| Admin panel | `blog.bellatrainingcenter.com/admin` |
| Captcha API | `GET blog.bellatrainingcenter.com/api/captcha/new` |
| Homepage inquiry API | `POST blog.bellatrainingcenter.com/api/enroll` |
| Full registration API | `POST blog.bellatrainingcenter.com/api/register` |

### Changes to the existing static site (`/bella/`)

1. Add a "Blog" link to the `<nav>` and mobile overlay in `index.html` pointing to `https://blog.bellatrainingcenter.com`
2. Change the form `fetch` target in `main.js` from `save.php` to `https://blog.bellatrainingcenter.com/api/enroll`
3. Change the captcha `fetch` in `main.js` from `captcha.php?action=new` to `https://blog.bellatrainingcenter.com/api/captcha/new`
4. Update `register.php` form action to post to `https://blog.bellatrainingcenter.com/api/register`

After migration is confirmed working, `save.php`, `captcha.php`, `admin.php`, and `register.php` can be removed.

---

## 3. Database Schema

### `posts`

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| title | string(500) | |
| slug | string unique | auto-generated from title, editable |
| excerpt | text | shown on index cards and meta description |
| body | longtext | trusted HTML from TipTap editor |
| cover_image | string nullable | path in `storage/app/public/covers/` |
| author_name | string | defaults to "Bella Training Center" |
| status | enum(`draft`,`published`) | default `draft` |
| published_at | timestamp nullable | set on first publish |
| created_at, updated_at | timestamps | |

### `categories`

| Column | Type |
|---|---|
| id | bigint PK |
| name | string unique |
| slug | string unique |
| created_at, updated_at | timestamps |

### `tags`

| Column | Type |
|---|---|
| id | bigint PK |
| name | string unique |
| slug | string unique |
| created_at, updated_at | timestamps |

### `category_post` (pivot)

`category_id` → `categories.id`, `post_id` → `posts.id`

### `post_tag` (pivot)

`post_id` → `posts.id`, `tag_id` → `tags.id`

### `inquiries` (from homepage quick form)

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string | |
| phone | string | |
| course | string | |
| message | text nullable | |
| ip | string | |
| submitted_at | timestamp | |
| created_at, updated_at | timestamps | |

### `registrations` (from register.php full form)

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string | |
| phone | string | |
| course | string | |
| message | text nullable | |
| photo_path | string nullable | `storage/app/private/registrations/{id}/photo.*` |
| id_document_path | string nullable | `storage/app/private/registrations/{id}/id.*` |
| ip | string | |
| submitted_at | timestamp | |
| created_at, updated_at | timestamps | |

### `users` (built-in Laravel table)

Single admin user seeded via `DatabaseSeeder`. No registration UI. Password reset via `php artisan tinker`.

---

## 4. Laravel Project Structure

```
bella-blog/
├── app/
│   ├── Filament/
│   │   └── Resources/
│   │       ├── PostResource.php
│   │       ├── CategoryResource.php
│   │       ├── TagResource.php
│   │       ├── InquiryResource.php
│   │       └── RegistrationResource.php
│   ├── Http/
│   │   └── Controllers/
│   │       ├── BlogController.php        # public blog pages
│   │       ├── EnrollmentController.php  # POST /api/enroll
│   │       ├── RegistrationController.php # POST /api/register
│   │       └── CaptchaController.php     # GET /api/captcha/new
│   └── Models/
│       ├── Post.php
│       ├── Category.php
│       ├── Tag.php
│       ├── Inquiry.php
│       └── Registration.php
├── database/
│   ├── migrations/
│   └── seeders/
│       └── DatabaseSeeder.php            # seeds admin user
├── resources/
│   └── views/
│       ├── layouts/
│       │   └── blog.blade.php            # shared layout (nav + footer)
│       └── blog/
│           ├── index.blade.php           # post grid + featured post
│           ├── show.blade.php            # single post
│           ├── category.blade.php        # category archive
│           └── tag.blade.php             # tag archive
└── routes/
    ├── web.php                           # public blog routes
    └── api.php                           # enrollment + captcha endpoints
```

---

## 5. Filament Admin Resources

### PostResource

- **Table columns:** title, categories (badges), status (colored badge), published_at, created_at — sortable, searchable by title
- **Form fields:**
  - Title (auto-generates slug on input, slug is editable)
  - Excerpt (textarea)
  - Body (TipTap rich text editor with image upload support)
  - Cover image (file upload → `storage/app/public/covers/`)
  - Author name (text, default "Bella Training Center")
  - Categories (multi-select, creatable inline)
  - Tags (multi-select, creatable inline)
  - Status (toggle: Draft / Published) — sets `published_at` to `now()` on first publish
- **Filters:** status, category

### CategoryResource

Simple name + slug table with create/edit/delete. Slug auto-generated from name.

### TagResource

Simple name + slug table with create/edit/delete. Slug auto-generated from name.

### InquiryResource (read-only)

- **Table columns:** name, email, phone, course, submitted_at
- **Row click:** modal showing full details including message
- **Filters:** course (select from known course list)
- **Header action:** Export to CSV
- No create, edit, or delete actions

### RegistrationResource (read-only)

- **Table columns:** name, email, phone, course, has_photo (boolean badge), has_id (boolean badge), submitted_at
- **Row click:** modal showing full details + download links for photo and ID document (served via signed temporary URLs — files are in private storage, not publicly accessible)
- **Filters:** course
- **Header action:** Export to CSV
- No create, edit, or delete actions

---

## 6. Public Blog

### Shared layout (`layouts/blog.blade.php`)

Matches the existing static site design exactly:
- `--color-bg: #0D0D0D`, `--color-accent: #D4873A`, `--color-text: #F0EDE6`
- Fonts: Cormorant Garamond (headings), Inter (body), DM Mono (accents) — loaded via Google Fonts
- Sticky nav: Bella logo (links to `bellatrainingcenter.com`), "Programs", "About", "Gallery", "Enroll" (links back to main site), "Blog" (current)
- Footer: contact info and social links hardcoded to match `BELLA_CONFIG.contact` and `BELLA_CONFIG.social`

### Blog index (`/`)

- Featured post: full-width card with cover image, category badge, title, excerpt, published date, "Read More" link
- Post grid: 3-column responsive grid of cards (cover image, category, title, excerpt, date)
- Category filter tabs: "All" + one tab per category — clicking filters the grid (full page navigation, not JS filtering)
- Pagination: 9 posts per page

### Single post (`/{slug}`)

- Full-width cover image with title overlaid (cinematic hero matching the main site's hero style)
- Below hero: author name, published date, reading time estimate (words ÷ 200), category badges, tag pills
- Body: rendered as raw HTML (admin-trusted input)
- Bottom: "Back to Blog" link + "Related Posts" section (up to 3 posts sharing a category)
- SEO: `<title>` = post title + " | Bella Training Center", `<meta name="description">` = excerpt, Open Graph tags (title, description, cover image)

### Category archive (`/category/{slug}`)

Identical card grid layout to index, filtered by category. Category name shown as page heading.

### Tag archive (`/tag/{slug}`)

Identical card grid layout, filtered by tag. Tag name shown as page heading.

---

## 7. API Endpoints

### `GET /api/captcha/new`

Replaces `captcha.php`. Generates two random integers, stores sum via `session()->put('captcha_answer', ...)` and timestamp via `session()->put('captcha_time', ...)`, returns `{"a": n, "b": n}`. Response is JSON. Uses Laravel's session driver.

### `POST /api/enroll`

Replaces `save.php`. CORS allowed for `https://bellatrainingcenter.com` only.

**Validation:**
- name: required, max 200
- email: required, valid email, max 200
- phone: required, max 50
- course: required, max 100
- message: optional, max 2000
- captcha_answer: required, numeric, must match session value (one-time use)
- website (honeypot): must be empty — silent success if filled

**Rate limiting:** Laravel throttle middleware — 3 requests per 10 minutes per IP.

**On success:** saves to `inquiries` table, returns `{"success": true, "message": "..."}`.

### `POST /api/register`

Replaces `register.php`. Same CORS and rate-limiting rules.

**Validation:**
- name, email, phone, course: required
- message: optional
- photo: optional, image file, max 5MB, mime: jpeg/png/gif
- id_document: optional, image file, max 5MB, mime: jpeg/png/gif
- captcha_answer: required, numeric, session-validated
- website (honeypot): must be empty

**File storage:** uploaded files stored in `storage/app/private/registrations/{registration_id}/` — not publicly accessible. Admin accesses via signed temporary URLs generated by Filament.

**On success:** saves to `registrations` table, returns `{"success": true, "message": "..."}`.

---

## 8. Security

- Admin auth: Laravel session auth via Filament's built-in guard. Single seeded user. No registration route exposed.
- CSRF: Laravel's CSRF middleware active on all web routes. API routes use stateless token-less validation (captcha + honeypot serve as CSRF equivalent for public form endpoints).
- File uploads: stored outside `public/` (private storage). Only served via temporary signed URLs from the admin panel. Upload directory has no PHP execution.
- CORS: `bellatrainingcenter.com` explicitly whitelisted on API routes only. Admin routes have no CORS headers.
- Brute force: Filament's admin login rate-limiting enabled (built-in). API endpoints throttled via Laravel middleware.
- Private registration files: served only to authenticated admin via `Storage::temporaryUrl()`.

---

## 9. Migration Path

1. Deploy Laravel app to `blog.bellatrainingcenter.com`
2. Run migrations and seed admin user
3. Test API endpoints from the static site
4. Update static site (`index.html` nav link, `main.js` fetch targets, `register.php` form action)
5. Verify enrollment submissions appear in Filament admin
6. Remove old PHP files: `save.php`, `captcha.php`, `admin.php`, `register.php`
7. Archive `data/registrations.json` (keep for records, remove from web root)

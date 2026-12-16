# Aviadrones & Energy: corporate website

The multilingual corporate website and content admin for **Aviadrones and Energy Ltd**. Business facts come from the official company profile (`docs/Aviadrones Company Profile 1.pdf`).

- **Public site:** five languages (English, Spanish, German, French, Portuguese) at `/en`, `/es`, `/de`, `/fr` and `/pt`. Pages: Home, About, Services (one page per service), Industries, Technology & Systems (including procurement), Operations (operational model and field capability), Regulatory & Compliance, Operational Experience, Contact and Privacy.
- **Admin** (`/admin`): manages inquiries, page text, services, industries, technology, experience, feature lists, offices and contact details, media, SEO, site settings and users, all in every language.

## Contents

1. [Stack](#stack)
2. [Local installation](#local-installation)
3. [Environment variables](#environment-variables)
4. [Database and seeding](#database-and-seeding)
5. [Admin and roles](#admin-and-roles)
6. [Languages](#languages)
7. [Media: hero video and images](#media-hero-video-and-images)
8. [SEO, analytics and Search Console](#seo-analytics-and-search-console)
9. [Contact form and email](#contact-form-and-email)
10. [Security](#security)
11. [Testing](#testing)
12. [Production deployment](#production-deployment)
13. [Before going live](#before-going-live)
14. [Project layout](#project-layout)

## Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4.1+ (developed on PHP 8.5) |
| Interactivity | Livewire 4 with Alpine.js (bundled with Livewire) |
| Styling | Tailwind CSS 4 |
| Scripts | TypeScript, built with Vite 8 |
| Database | PostgreSQL (tests use in-memory SQLite) |
| Icons | Lucide, via `mallardduck/blade-lucide-icons` |
| Map | Leaflet with OpenStreetMap tiles (automatic fallback to OpenStreetMap France), loaded only on the Contact page |
| Fonts | DM Sans, self-hosted by the Vite fonts plugin |

The only extra runtime PHP package is the icon set. The front end has no runtime npm dependencies apart from Leaflet.

**PHP extensions:** `pdo_pgsql`, `intl` (country names and sorting), `gd` with **WebP and AVIF** support (image uploads), `mbstring`, `openssl`, `fileinfo`, `exif` (recommended: corrects the rotation of phone photos).

## Local installation

```bash
git clone <repository> aviadrones && cd aviadrones
composer install
npm install
cp .env.example .env
php artisan key:generate
```

1. Create a PostgreSQL database (for example `aviadrones`) and set the `DB_*` values in `.env`.
2. Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` for the first administrator.
3. Then run:

```bash
php artisan migrate --seed      # tables, all content in 5 languages, first admin
php artisan storage:link        # public/storage → storage/app/public (uploaded images)
npm run build                   # or `npm run dev` while working on CSS/TypeScript
php artisan serve               # http://127.0.0.1:8000 → redirects to /en
```

Laragon and Herd serve the `public/` folder directly, so `php artisan serve` is not needed with them. Mailpit (or any SMTP catcher) on port 1025 receives the contact form emails locally.

## Environment variables

These come on top of the standard Laravel variables. `.env.example` contains every key.

| Variable | Purpose |
|---|---|
| `APP_URL` | Canonical base URL. Used for canonical tags, hreflang, the sitemap and emails. In production it **must** be the final `https://` domain with no trailing slash. |
| `DB_CONNECTION=pgsql`, `DB_*` | PostgreSQL connection. |
| `MAIL_*` | SMTP settings for inquiry notifications and visitor confirmations. `MAIL_FROM_ADDRESS` should be a mailbox on the company domain (for example `info@aviadrones.com`) with SPF and DKIM set up. |
| `SITE_INQUIRY_EMAIL` | Recipient(s) of new-inquiry notifications, separated by commas. Copied into **Admin › Site settings** when the database is first seeded; change it there afterwards. |
| `GOOGLE_ANALYTICS_ID` | GA4 measurement ID (`G-…`). Copied into **Admin › Site settings** when the database is first seeded; change it there afterwards. |
| `GOOGLE_SITE_VERIFICATION` | Search Console HTML-tag token. Copied into **Admin › Site settings** when the database is first seeded; change it there afterwards. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | First administrator, created by `db:seed`. If no password is set, a random one is generated and printed once. |
| `SITE_SHOW_REVIEW_FLAGS` | `true` shows "proposed / needs confirmation" badges to every visitor (useful on a staging site for client review). Default `false`: only signed-in users see them. |
| `SITE_TITLE_SUFFIX` | Text appended to page titles ("Page title \| Aviadrones"). |
| `MAP_TILE_URL`, `MAP_TILE_ATTRIBUTION` | Optional. Primary map tile layer for the Contact page. Default: OpenStreetMap. |
| `MAP_TILE_FALLBACK_URL`, `MAP_TILE_FALLBACK_ATTRIBUTION` | Optional. Layer used when the primary delivers no tiles within 5 seconds. Default: OpenStreetMap France. |
| `SEED_OVERWRITE_CONTENT` | `true` makes `db:seed` reset all website content to the seed files and **overwrite admin edits**. Leave it `false`. |
| `CACHE_STORE` | `file`, `database` or `redis`. The page content cache works with any store. |

## Database and seeding

```bash
php artisan migrate --seed
```

- `DatabaseSeeder` creates the first administrator and calls `ContentSeeder`.
- `ContentSeeder` loads the text for every language from `database/seeders/content/{locale}.php`. The structure (slugs, icons, images, order) is defined in the seeder itself.
- **Re-running it is safe on a live site.** It adds missing page-text keys, SEO pages and settings, and seeds the other content types only while their tables are empty. Admin edits are never overwritten unless `SEED_OVERWRITE_CONTENT=true`.
- Public content is cached forever and the cache is invalidated automatically whenever an admin saves anything (`App\Support\ContentCache`). After a manual database change, run `php artisan cache:clear`.

## Admin and roles

Sign in at **`/admin/login`**. Admin pages send `noindex` and are excluded in `robots.txt`.

| Role | Can do |
|---|---|
| **Administrator** | Everything: users and roles, site settings, deleting inquiries, content and media. |
| **Content editor** | Inquiries (view, status, notes, CSV export), page text, services, industries, technology, experience, feature lists, offices, media uploads and SEO. Editors cannot delete records, users or settings. |

What the admin manages:

- **Dashboard:** inquiry statistics, recent inquiries, a go-live checklist, and every item still flagged **"needs confirmation"**.
- **Inquiries:** search, status filter (new, in progress, replied, archived, spam), detail view, internal notes, reply by email, CSV export.
- **Page content:** every heading and paragraph of the site, grouped by section, with a tab per language.
- **Services, Industries, Technology, Experience, Feature lists, Offices:** create, edit, reorder, show/hide; deleting is for administrators only. Translatable fields have a tab per language, and an empty translation falls back to English.
- **Media library:** uploads are converted to AVIF and WebP at several widths plus a JPEG fallback. Alt text and captions are translatable.
- **SEO:** title, description, social image and noindex for each page, with character counters and a search-result preview. Each service has its own SEO fields.
- **Site settings** (admins only): company name, public emails, inquiry recipients, WhatsApp number, social profile URLs, GA4 ID and Search Console token.
- **Users & roles** (admins only): the system always keeps at least one active administrator, and admins cannot demote or deactivate themselves.

Sign-in is rate-limited (5 attempts per 15 minutes per email and IP). Deactivated users are signed out on their next request.

## Languages

- Every public URL starts with a language code. `/` redirects (302) to the visitor's language, chosen from their saved choice, then the browser's `Accept-Language` header, then English.
- The choice is remembered in the `site_locale` cookie. Old unprefixed URLs (`/about`, `/services/...`) redirect permanently (301) to `/en/...`.
- Each page outputs `hreflang` alternates for all five languages plus `x-default`. The sitemap lists every alternate.

**Where translations live**

- `lang/{locale}/site.php`: interface text (navigation, buttons, form labels, emails, error pages, privacy notice).
- `lang/{locale}/validation.php`: form validation messages.
- `database/seeders/content/{locale}.php`: initial website content. After the first seed this content is edited in the admin.

**Adding a language** (for example Arabic, `ar`):

1. Add it to `locales` in `config/site.php`, which also updates the route constraint.
2. Copy `lang/en` to `lang/ar` and translate it.
3. Copy `database/seeders/content/en.php` to `ar.php` and translate it, then run `SEED_OVERWRITE_CONTENT=true php artisan db:seed --class=ContentSeeder`. Do this **only before launch**, because it overwrites admin edits. On a live site, enter the translations in the admin instead: the new language tab appears automatically.
4. Run `php artisan route:clear` (or `route:cache` in production).

Right-to-left scripts would also need `dir="rtl"` in the layouts.

## Media: hero video and images

**Hero video:** three clips in `public/videos/hero-{1,2,3}-{720,360}.mp4`. The 720p files go to wide screens, the 360p files to phones, and the clips crossfade in sequence.

- The video loads only after the page has finished loading.
- It is skipped for visitors with *reduced motion* or *data saver* enabled and on 2G connections, and it pauses when scrolled out of view.
- The poster images (`public/images/site/hero-poster-{768,1920}.{webp,jpg}`) are the LCP image and are preloaded.
- Current clips and licence: `docs/MEDIA-CREDITS.md`.

To replace a clip, keep it short (8–15 s), silent and H.264. Aim for 1280×720 at about 1.5 Mbps and 640×360 at about 500 kbps, and overwrite the files with the same names. Recommended ffmpeg commands:

```bash
ffmpeg -i source.mp4 -an -vf "scale=1280:-2" -c:v libx264 -preset slow -crf 26 -movflags +faststart -t 12 hero-1-720.mp4
ffmpeg -i source.mp4 -an -vf "scale=640:-2"  -c:v libx264 -preset slow -crf 28 -movflags +faststart -t 12 hero-1-360.mp4
ffmpeg -ss 2 -i hero-1-720.mp4 -frames:v 1 -vf "scale=1920:-2" hero-poster-1920.jpg   # then convert to WebP
```

The paths are listed at the top of `resources/views/components/sections/hero.blade.php`.

**Images**

- Shipped images live in `public/images/site/` and are listed in `public/images/site/manifest.json`.
- Uploads live in `storage/app/public/media/`, listed in that folder's own `manifest.json`, so they survive redeploys as long as `storage/` is persistent.
- `<x-img name="…">` renders a responsive `<picture>` with AVIF and WebP sources, explicit dimensions and lazy loading.

**Logo:** `public/images/brand/` holds raster versions extracted from the company profile. Replace them with the official vector or high-resolution logo when it is available (see [Before going live](#before-going-live)), keeping the same file names and aspect ratios.

## SEO, analytics and Search Console

Generated automatically for every page:

- `<title>`, meta description, canonical URL and robots meta.
- `hreflang` alternates plus `x-default`.
- Open Graph and Twitter Card tags (the default share image is `public/images/og-default.jpg`).
- JSON-LD: `Organization` with both offices and their phone numbers, `WebSite`, `BreadcrumbList`, a `ProfessionalService` (LocalBusiness) per office on the Home and Contact pages, and `Service` on each service page.
- `/sitemap.xml` covers every page and service in every language with `xhtml:link` alternates. Pages marked noindex are left out.
- `/robots.txt` allows crawling only when `APP_ENV=production`. Staging sites are blocked automatically.

**Google Analytics 4:** enter the measurement ID in **Admin › Site settings**. The tag is output only in production, and only when the ID is valid.

**Google Search Console:**

1. Add the domain property.
2. Choose *HTML tag* verification and paste the token into **Admin › Site settings**.
3. Verify, then submit `https://<domain>/sitemap.xml`.

If your jurisdiction requires consent before analytics cookies are set (for example for EU visitors), add a consent banner before enabling GA4.

## Contact form and email

- **Fields:** name, organization, email, phone, country, service of interest, subject and message. Validation runs on the server with messages in the visitor's language.
- Each inquiry is **stored first**. The site then emails the team, in English, at the recipients set in *Site settings*, with the visitor as reply-to, and sends the visitor a confirmation in their language.
- A mail failure is logged and does not lose the inquiry.
- **Spam protection:** a hidden honeypot field, a minimum time to fill in the form, per-IP rate limiting (5 submissions per 10 minutes, see `config/site.php`), HTML stripping, and CSRF protection through Livewire.
- Emails are sent synchronously. On very slow SMTP providers you can switch to queued mail and run `php artisan queue:work`.

## Security

- CSRF protection on every form and Livewire request.
- Rate limits on sign-in and the contact form.
- Locked (tamper-proof) Livewire properties where it matters.
- Role checks on every admin action, not just on page access.
- Security headers on every response: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and HSTS over HTTPS.
- Upload checks: images only, at most 12 MB, size limits enforced, re-encoded server-side (so the original file is never served).
- CSV export is protected against spreadsheet formula injection.

## Testing

```bash
php artisan test
```

The feature tests (`tests/Feature`) cover:

- every page in every language, and the hreflang and canonical tags;
- language redirects and the remembered language;
- the sitemap and robots.txt;
- contact details published exactly as supplied;
- the contact form: storage, both emails, validation, honeypot, timing, rate limit and HTML stripping;
- admin sign-in and its rate limit, roles and permissions, and inquiry management;
- content, SEO, offices, settings and users editing;
- media uploads with generated variants;
- re-seeding without losing admin edits.

## Production deployment

**Automatic deployment (recommended):** GitHub Actions tests every push and deploys `main` to the VPS over SSH, with release folders, instant switch-over, a health check and automatic rollback. The one-time server setup, including how to run it next to another project on the same VPS, is described step by step in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md). The workflow is `.github/workflows/deploy.yml`.

The manual steps below are for servers deployed by hand.

**Server:** PHP 8.4.1+ (the locked Symfony 8 packages require it) with the extensions listed above, PostgreSQL 14+, Nginx or Apache, Node 20+ (build step only), HTTPS.

**First deployment**

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env    # then set APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, DB_*, MAIL_*, ADMIN_*
php artisan key:generate
php artisan migrate --force --seed
php artisan storage:link
php artisan optimize    # caches config, routes, views and events
```

**Each later deployment**

```bash
php artisan down --retry=30
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan up
```

Keep `storage/` (uploads, logs, cache, sessions) and `.env` outside the release folder, or on persistent storage, if you deploy by replacing folders.

**Permissions:** the web server user must be able to write to `storage/` and `bootstrap/cache/`.

**Nginx** (document root is `public/`; this canonicalises to HTTPS and the non-www host with 301 redirects):

```nginx
server {
    listen 80;
    server_name aviadrones.com www.aviadrones.com;
    return 301 https://aviadrones.com$request_uri;
}

server {
    listen 443 ssl http2;
    server_name www.aviadrones.com;
    # ssl_certificate …; ssl_certificate_key …;
    return 301 https://aviadrones.com$request_uri;
}

server {
    listen 443 ssl http2;
    server_name aviadrones.com;
    root /var/www/aviadrones/current/public;
    index index.php;
    # ssl_certificate …; ssl_certificate_key …;

    client_max_body_size 16m;
    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml application/xml text/plain;

    location ~* ^/(build|fonts|images|videos|storage)/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

`/images/` and `/videos/` are served with long cache lifetimes. If you replace a file there without renaming it, either rename it or shorten the cache rule. Built assets in `/build/` are fingerprinted and safe to cache.

**Apache:** point the document root at `public/`. The included `public/.htaccess` handles routing. Add the HTTPS and www → non-www redirects in the virtual host.

**Map tiles:** the Contact page map loads OpenStreetMap's public tiles, which suit low-traffic sites under their [tile usage policy](https://operations.osmfoundation.org/policies/tiles/). Some networks block `tile.openstreetmap.org`. If no tile arrives within 5 seconds, or three tiles fail, the map switches to OpenStreetMap France's community server, which needs no API key. To use a commercial provider (MapTiler, Stadia, Esri and others; most need an API key), set `MAP_TILE_URL` and `MAP_TILE_ATTRIBUTION` in `.env` and run `php artisan config:cache`. Don't use CARTO basemaps without a key: they now return "API key required" tiles. Both layers are configured in `config/site.php` under `map`.

There is no scheduler or queue worker to run.

## Before going live

Items flagged during the build. Each one also appears on the admin **Dashboard** until it is cleared.

1. **Cameroon phone number:** supplied as **+257650135245** and published exactly as supplied. `+257` is Burundi's country code; Cameroon numbers start with `+237`. Confirm the correct number in **Admin › Offices**.
2. **Cameroon office email:** none was supplied. Add one in **Admin › Offices** if there is one.
3. **WhatsApp:** the first Nigeria number (+234-706-339-6378) is currently used for WhatsApp. Confirm which number(s) are on WhatsApp.
4. **Map pins:** the coordinates are approximate (Stadium Road, Rumuomasi, Port Harcourt; New-Deïdo, Douala). Adjust the latitude and longitude in **Admin › Offices**.
5. **Mission, vision and values** are proposed wording, not from the company profile. Approve or rewrite them in **Admin › Page content › About page** and **Feature lists › Core values**, then clear the review flags.
6. **Logo:** replace the raster files in `public/images/brand/` with the official vector (SVG) or high-resolution logo.
7. **Photos:** the photos extracted from the company profile are low resolution. Replace them with original high-resolution photos through the media library or `public/images/site/`.
8. **Hero video:** the clips are stock footage (see `docs/MEDIA-CREDITS.md`). Consider re-encoding them (commands above) or using the company's own footage.
9. **Production settings:** `APP_ENV=production`, `APP_DEBUG=false`, an `https://` `APP_URL`, working SMTP, the GA4 ID and the Search Console token. The Dashboard checklist shows what is still missing.
10. Change the seeded administrator password after the first sign-in, and create named accounts for each editor.

## Project layout

```
app/
  Enums/                Role, InquiryStatus
  Http/Controllers/     Public pages, services, sitemap/robots, locale redirects
  Http/Middleware/      SetLocale, SecurityHeaders, EnsureUserIsActive
  Livewire/ContactForm  Public inquiry form
  Livewire/Admin/       Admin screens; Resources/ResourceManager is the shared CRUD base
  Mail/                 Inquiry notification and confirmation
  Models/               Content models (translatable JSON columns via HasTranslations)
  Services/             Seo (meta, hreflang, JSON-LD), InquiryService
  Support/              Content (cached content access), ContentCache, Images, ImageProcessor, Countries
  helpers.php           content(), cms(), setting(), lroute(), switch_locale_url()…
config/site.php         Languages, company facts, inquiry limits, flags
database/seeders/       ContentSeeder + content/{locale}.php
lang/{locale}/          Interface translations
resources/views/        Pages, components (sections, layouts), Livewire views, emails, errors
resources/ts/           Alpine components: header, hero video, HUD, process flow, office map
resources/css/          app.css (site theme), admin.css
tests/Feature/          Public site, contact form, admin
```

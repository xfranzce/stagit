# CLAUDE.md: Stagit

Copy of **stagit.ie** (Irish stag-party organiser: packages that bundle accommodation + activities in Ireland, the UK and Europe) built on the Go Scottish Tours platform: same admin, dashboard and enquiry system, new brand, design and content. Server-rendered Laravel 12 (PHP 8.2+; developed on XAMPP PHP 8.5), Blade, Tailwind v4 (Vite), Alpine.js, MySQL (SQLite only in tests). Custom admin at `/admin`.
**Update this file whenever you change anything it describes.**

## Run it (XAMPP)
`composer setup` then `php artisan serve` (see README / docs/reference/LOCAL_XAMPP.md). Assets: `npm run build` (or `npm run dev`). Tests: `php artisan test`. MySQL must be running; DB `stagit`, user root, no password. Content: `php artisan migrate:fresh --seed` (admin, pages, quiz only) then `php artisan source:import` (see below; the first run downloads ~1,500 photos and takes a long time).

## What maps to what (stagit.ie -> platform)
Stagit sells stag-party **packages** per **location**, grouped Ireland / UK / World Wide. The platform's tour objects are reused (admin labels renamed):
| stagit.ie | Platform | Admin label |
|---|---|---|
| Top 5 Ireland / UK / World Wide location indexes | Tour types `ireland`, `uk`, `world-wide` (`/tours/{slug}`) | Regions |
| each location page (`/articles/stag-party-galway/`) | Destination (`/destinations/{slug}`), listing its packages | Locations |
| package cards on a location page | Package (`packages.pricing` = price boxes, `best_seller`, `activity_url`) | Packages |
| activity detail pages (paintballing, karting ...) | Travel style (`/travel-styles/{slug}`), packages linked many-to-many | Activities |
| About, How to book, Why book with us, Terms, Privacy ... | Pages, template `content` (`/{slug}`) | Pages |
| blog + guide posts | Posts (`/blogs/{slug}`) | Blog posts |
Old stagit.ie URLs 301 to the new ones through `database/seeders/data/redirects.json` (written by `source:import --only=sources`, served by `App\Support\Redirects` from the route fallback and `PageController::show`). `docs/reference/CONTENT_SOURCES.md` lists every source URL used.

## Folder map
- `app/Console/Commands/SourceImport.php` (`php artisan source:import [--only=taxonomy,packages,activities,pages,posts,testimonials,links,sources] [--refresh] [--no-images] [--limit=N]`): scrapes stagit.ie (HTML cached in `storage/app/source-cache/html`, photos in `.../img`, URL map in `urlmap.json`), downloads photos once into the media library (WebP; `media.original_name` = source URL) and creates the rows above. Idempotent; `--refresh` overwrites. `Html::clean()` sanitises all copied rich text.
- `app/Console/Commands/SourceAudit.php` (`php artisan source:audit [--only=home,pages,packages,coverage] [--path=/source/path/]`): compares EVERY copied page with stagit.ie (share of the source's 4-word sequences found on our page, photo counts, title, meta description), every package card (all price boxes, tick-list lines, photo) and the source sitemaps (copied / skipped / not copied). Writes `docs/reference/AUDIT_REPORT.md`; a partial `--only` run overwrites it, so finish with a full run. Dead photo URLs on stagit.ie itself are listed in `storage/app/source-cache/broken-images.json` and not counted as missing.
- `app/Http/Controllers/*` public pages; `Admin/*` admin screens (`routes/admin.php`, guard `admin`, model `AdminUser`)
- `app/Services/EnquiryService.php` ONE place that validates + saves every enquiry; `RecaptchaService`, `ImageService` (WebP q85, widths 480-3840px)
- `app/Services/Ghl/*` GoHighLevel: `GhlFields` (field names), `GhlClient`, `GhlPayloadBuilder` (tour type = region of the package, the page `/tours/{slug}`, or the quiz destination), `GhlSync`; jobs in `app/Jobs`; commands `ghl:setup`, `ghl:test`
- `app/Services/SheetsService.php` + `app/Jobs/SyncEnquiryToSheet.php`: every enquiry is appended to a Google Sheet via a pasted Apps Script web app (Admin > Google Sheets)
- **Admin dashboard** (`Admin\DashboardController`, Administrators only): 7/30/90 days, "Needs your attention", KPI cards, per-day chart, pipeline, top sources/campaigns/forms/packages, recent enquiries, Site health. Every number comes from the enquiries table.
- Admin roles: `admin_users.role` (admin|editor); editors only reach `AdminUser::EDITOR_AREAS` (packages, posts, pages, media, tour-types, destinations, travel-styles) via `EnsureAdminRole`. New admin routes are admin-only unless added to that list.
- **Admin sign-in security** (`app/Services/Security/*`, tests `AdminSecurityTest`): TOTP two-factor, passkeys, per-IP lock-out (`login_lockouts`), `php artisan admin:unlock`, `admin:reset-security <email>`. Lock-out relies on `$request->ip()` (trusted proxies: see config).
- **Header & Footer code** (`CodeSnippet`, `App\Support\Snippets`), **History** (`ActivityLog`, trait `LogsActivity` on every admin-managed model; add it to new ones), **Maintenance mode** (`MaintenanceMode` middleware; admin/editors can preview).
- `app/Http/Middleware/CaptureTracking.php` first/last-touch cookies `stg_ft` / `stg_lt`; `SecurityHeaders.php`
- `app/Support/Seo.php` page SEO + JSON-LD; `Html.php` rich-text sanitiser; `Countries.php` dial codes + E.164 (default country Ireland)
- `app/Models/Setting.php` key/value site settings (defaults in `config/stagit.php`), shared to all views as `$site`
- `resources/css/app.css` ALL design tokens (`@theme`) and the stagit component classes (`.stg-*`); `resources/js/app.js` Alpine: modal store, `enquiryForm`, `heroQuiz`, lazy reCAPTCHA; `admin.js` Trix + repeater
- `resources/views/components/stg-package.blade.php` the stagit package card (purple price boxes, photo, teal name bar, tick list, yellow ENQUIRE NOW, teal ACTIVITY INFO; `compact` = home version); `hero-survey` (the quiz card), `partials/gst/survey-hero` (hero used on EVERY public page), `partials/gst/sidebar` (xhilarate box, In The Press, Testimonials, Why Choose Us), `layouts/inner` (hero + 8/4 columns), `partials/stg-tiles` (photo tile + blue label)
- Static design assets copied from stagit.ie: `public/images/stagit/*` (logo, banner photos, partners strip, icons)

## Design (copied from stagit.ie's theme stylesheet)
Open Sans (self-hosted variable font), navy `#1b2a3d` header/footer bar, sky blue `#20a2ee` (links, tags, borders), link blue `#25bdee`, deep blue `#0880c5`, yellow `#ffd203` buttons (navy text, square corners, teal `#38c8be` on hover), teal `#38c8be` package name bar, purple `#513b63` / `#3b294a` price boxes, orange `#f7941d` frame round the quiz card. Body 14px, letter-spacing, line-height 2 (`.stg-copy`); headings uppercase with wide tracking. Tokens live only in `app.css`.
Home page order: hero (photo + dark text box + quiz card) -> "Epic Stag Party Celebration" text + What Customers Say box -> "We have been featured in" blue band -> destinations -> counter band (18,900) -> "everything you need" -> 3 featured packages -> ideas -> hotel partners strip -> latest posts. Text is copied from stagit.ie; hero text, destination title/intro and ideas title are editable in Admin > Pages > Home.

## Business rules that are NOT obvious from the code
1. **Every enquiry form** posts to `POST /enquiry` (`EnquiryController` -> `EnquiryService`): hero quiz (`<x-hero-survey>`, on every page), modal (Enquire now / Get instant quote / Get free quote buttons), package pages, contact. One Blade component `<x-enquiry-form>`. Never create a second submission path.
2. **Consent text is fixed** in `config/stagit.php` (`consent_text`), checkbox required and unticked, enforced in browser AND server. `{company}` = legal company name. Do not reword without legal sign-off; bump `terms_version` if Terms/Privacy/consent change.
3. **Evidence is stored per enquiry**: consent flag, exact text, terms version, timestamp, IP, user agent, page URL.
4. **reCAPTCHA v2** verified server-side, fails closed; local `.env` uses Google test keys; real keys in Admin > reCAPTCHA.
5. Honeypot `contact_url`; rate limit 3/min and 10/hour per IP.
6. **Tracking**: UTMs/gclid/gbraid/wbraid/referrer/landing page in encrypted cookies (30 days), saved as JSON on the enquiry and sent to GHL as First/Last fields.
7. **GHL is OFF** without token + location ID (Admin > GoHighLevel). GHL/email/Sheet failures never block an enquiry. Field names live only in `GhlFields`.
8. GTM ID in Site settings; events `enquiry_submitted` and `enquiry_thank_you` (attach the Google Ads conversion to the latter).
9. Quiz steps/options are database-driven (Admin > Hero quiz). The step `key` names the answer everywhere (`Quiz: <Key>` in GHL); never change keys of live steps. Stagit quiz: group_size, nights, accommodation, activity_type, destination.
10. **Never invent business facts.** Placeholders are `[CONFIRM: ...]` and listed in `docs/reference/CONTENT_TO_CONFIRM.md`. Copied stagit.ie text, prices and reviews are the source's (the owner told us to copy them): keep them in step with the live site.
11. Phone numbers are stored E.164; the country picked next to the phone is saved as `enquiries.country_code`; declare a validation rule for every field a controller reads (`$request->validated()` only).
12. Rich text goes through `Html::clean()` on save; output is `{!! !!}` only for that sanitised content (images only from `/storage/`).

## Deploying (live + GitHub): do this after EVERY change
Live: https://fit-palegoldenrod-jay-75.hostingersite.com . GitHub: https://github.com/xfranzce/stagit (`main`). The owner wants every update to reach both, so **after any change run `bash scripts/deploy.sh "message"`** (builds, commits, pushes to GitHub, pulls on the server, migrates, caches, restarts PHP, checks 200). It logs in with the SSH key `~/.ssh/hostinger_ed25519`; server details are in the git-ignored `.deploy.env`; the database password is only in the server's `.env`. Never write a password into the repo. Code deploys do not change the live database: after changing content locally run `bash scripts/push-data.sh --yes` (replaces the live DB with the local one and uploads new photos; live admin edits are lost). Details and server notes (PHP 8.4 handler, sync queue, shared account with other sites): docs/reference/DEPLOYMENT.md.

## Conventions
- Public views: Blade, server-rendered, one `<h1>` per page (the hero text is a `<div>`; the page H1 is under it, as on stagit.ie), SEO through `Seo::make()`, images through `<x-picture>`.
- Write files UTF-8 **without BOM**. No Blade directives inside component-tag attributes. Keep JS small; no SPA.
- Mobile menu is the Alpine accordion in `partials/header.blade.php`; header order: Home, Packages (Top 5 Ireland / World Wide / UK drop-down), About Us, Directory, Login & Pay (my-stagit.ie), Contact Us, Enquire now.
- The landing-page system (`pages.template = landing`, typed sections in `resources/views/landing/sections`) is a platform feature kept for the admin; stagit.ie itself uses plain content pages.

## Gotchas
- `Setting` values are cached (`settings.all`) and memoised per process: tests call `Setting::flush()`. Tests build a small catalogue with `Tests\Support\SampleCatalog::seed()` (via `TestCase::seedContent()`).
- `php artisan migrate:fresh --seed` does not delete files in `storage/app/public/media`; clear it by hand when re-importing.
- `public/robots.txt` must not exist (robots is a route).
- PHP 8.5 needs `\Pdo\Mysql::ATTR_SSL_CA` (patched in `config/database.php`).
- stagit.ie's `Directory` menu (30 location directory pages) and `Login & Pay` / booking form live on my-stagit.ie or are not copied yet: see CONTENT_TO_CONFIRM.md.
- The old Scottish seed photos in `database/seed-images/` are unused (`ImageSeeder::ALT` is empty); delete them by hand.

- **Unlisted redesign `/home-new`** (`HomeNewController`, `home-new.blade.php`; noindex, Disallow in robots, not in menus/sitemap): a modern layout of the home page (hero + quiz card, stats, photo destination cards, how it works, best-seller cards, why Stagit, reviews, news, CTA) using the same facts and data. The hero and the six destination cards use high-resolution Wikimedia Commons photos (stagit.ie's own are only ~350px wide and its larger originals are 404): list + credits in `database/seeders/data/home-new-images.php`, downloaded by `php artisan images:home-new` (idempotent; run it on the server after deploying; stems `home-new-<key>`), credited on `/photo-credits`. `php artisan source:upgrade-images` looks for larger stagit.ie originals (found none). The exact stagit.ie copy stays on `/`; to adopt the redesign, point `HomeController` at `home-new`.

# Content to confirm

Everything copied from stagit.ie is the source site's own text, prices, photos and reviews, copied on the owner's instruction (2026-12-22). Items below still need a decision, a key or a real value. Placeholders in the site are written `[CONFIRM: ...]`, `SAMPLE` or `PLACEHOLDER`.

## Business details (Admin > Site settings)
| Item | Now | Where it shows |
|---|---|---|
| Legal company name | "Stagit" (default). stagit.ie shows Company No. 471827, VAT IE9832472m: confirm the registered name | Consent text, footer, legal pages |
| Phone, email, address, hours | From stagit.ie: 044 936 2222 (+353449362222), Bookings@stagit.ie, Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW, Mon-Fri 9:00am-5:30pm. The live site also said inbound calls were down and asked for email: confirm what to show | footer, contact page, CTA |
| Notification emails | empty (no staff email is sent until set) | enquiry emails |
| Google rating badge | OFF. Only turn on with the real rating | hero |
| Google Tag Manager ID, Google Ads conversion | empty: new container for this domain | all pages |
| reCAPTCHA keys | Google test keys: create real keys for the new domain (Admin > reCAPTCHA) | all forms |
| GoHighLevel token + location ID | empty (integration off): its own location | Admin > GoHighLevel |
| Google Sheet + Apps Script token | not connected: its own sheet | Admin > Google Sheets |
| Domain, hosting, git remote | not set (`.deploy.env`, `APP_URL`) | canonical, sitemap, deploy |
| Logo / favicon | the stagit.ie logo (`public/images/stagit/logo-min.png`) and favicon were copied | header, footer, tab |

## Content copied that needs the owner's eye
- **Rights**: the owner asked for a full copy. Confirm the photos (some show people, hens, adult entertainment) and the text may be reused on this domain, and keep the sister sites (henit.ie, stagit.uk) in mind for duplicate-content SEO.
- **Prices** (price boxes, "from" prices) and inclusions are the live site's; they change often. Refresh with `php artisan source:import --only=packages --refresh` or edit in Admin > Packages.
- **Reviews**: the testimonials and the three short quotes on the home page are stagit.ie's. The "3 of 103" counter is the source's figure.
- **Claims** copied from the source (16 years of experience, launched 2008 / "since 2009" on the About page, 10,000 customers, 18,900 people a year, average group saves 17 euro): these figures disagree in places on the source itself; confirm which is right.
- **Terms and Privacy** are the source's text: legal review for this company; then bump the terms version in Site settings (the consent wording is the platform's fixed text and also needs sign-off).
- **Awards / press** ("We Win Awards", News Talk, The Irish Sun): the source showed both logos; the Irish Sun logo image no longer loads on the source and was not copied.
- **Hotel partners** strip (Radisson Blu, Jurys Inn, Maldron) is one image from the source: confirm the partnerships.

## Not copied (decision needed)
- **Directory** (30 `location/*-directory` pages with local pubs, hotels and restaurants): the menu item links to `/directories`; the directory pages themselves are not imported.
- **my-stagit.ie** (Login & Pay, booking form): separate system, linked from the menu as on the source.
- **Skipped pages**: test pages, `onlinebooking/<surname>` customer records, thank-you / unsubscribe / confirm utility pages, duplicated hen-party filler posts, "stripper" and "lap dancing" entertainment posts were reviewed as candidates: tell me if any should be added.
- **Header notices** on the source (payment system and phone outage banners) were not copied.
- **Hen parties** (henit.ie) and the **UK site** (stagit.uk) are separate sites.

## Technical
- Old Scottish seed photos remain in `database/seed-images/` (unused, ~100 MB): delete the folder contents by hand.
- `README.md` and `docs/reference/*` still describe the platform in general terms; CLAUDE.md is the source of truth.

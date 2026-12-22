# Stagit

Copy of stagit.ie (Irish stag-party organiser) on the Go Scottish Tours platform: Laravel 12, Blade, Tailwind v4, Alpine.js, MySQL. Read `CLAUDE.md` first.

```
composer setup                      # install, .env, key, migrate + seed (admin from ADMIN_SEED_EMAIL / ADMIN_SEED_PASSWORD in .env)
php artisan source:import           # copy the content from stagit.ie (long: downloads the photos)
php artisan serve                   # http://localhost:8000, admin at /admin
php artisan test
```

Docs: `docs/reference/` (local XAMPP setup, deployment, admin guide, content sources, things to confirm).

# Arkan Academy — lolo-recr

Laravel ATS + LMS (recruitment pipeline + courses academy). Arabic-first, bilingual (ar + en).
GitHub: `ahmadhassan989/lolo-recr` (branch `main`, push over HTTPS only).
Live: `https://phpstack-1688726-6786148.cloudwaysapps.com` (Cloudways, SSH alias `cloudways-aqarismart-current`).

## Local env (Windows / Laragon)

```bash
export PATH="/c/laragon/bin/php/php-8.4.16-nts-Win32-vs17-x64:$PATH"
php artisan test          # PHPUnit/Pest suite (121 tests)
vendor/bin/pint           # code style
npm run build             # vite → public/build
```

## Deploy — ALWAYS via ./deploy.sh

```bash
./deploy.sh
```

- Rebuilds Vite assets (`public/build` is gitignored — never deployed via git).
- Ships `git diff` since last deploy (`.deploy-ref` marker) + `public/build` as a tar.
- Extracts in `applications/kpwjbszqqx/public_html`, runs `view/config/route/cache:clear`.
- **Rule**: any blade change adding NEW Tailwind classes requires the build — deploy.sh does it; never scp views manually.
- After deploy: `php artisan migrate --force` on prod only when migrations are added; `php artisan db:seed --class=DemoDataSeeder --force` to reseed demo data.

## Key conventions

- **Bilingual content**: `*_ar` (required) + `*_en` (optional) columns on jobs/projects/courses/lessons/sessions/cohorts/quizzes/questions. Display via `->loc('title')` (HasLocalizedFields trait). Jobs table is `tbljobs`.
- **Translations**: `lang/ar|en/careers.php` (public), `admin.php` (admin), `ar.json` (nav/global), `ar/validation.php` (Arabic attribute names).
- **Enums in views**: `\App\Support\EnumLabel::of($value)` — never `ucfirst()` raw DB values.
- **Dates in views**: `->translatedFormat()` — never `->format()` (Arabic month names).
- Admin theme tokens: `ark-navy`, `ark-ink` (Tailwind). Public pages use `public/css/careers.css` (not Tailwind).

## Demo logins (prod + local seed)

`hr@lolo.test`, `student@lolo.test`, `super_admin@lolo.test` — all `password`.

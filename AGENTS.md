# AMH — Agent instructions

Two-package repo (no workspace tooling): `backend/` (Laravel 12 API) + `front/` (Vue 3 + Quasar SPA; npm package name is still `vue-login`). No CI (`.github/` absent) and no lint/typecheck scripts in either package — automated verification is tests only.

## Commands

### Backend (`backend/`)
```bash
composer run-script dev          # serve + queue:listen + pail (logs) + vite — 4 concurrent processes
composer run-script octane       # php artisan octane:start
composer run-script octane:rr    # Octane with RoadRunner (rr.exe; default, no pcntl on Windows)
php artisan serve:lan            # dev server on 0.0.0.0 (custom command)
php artisan test                 # PHPUnit (tests/Unit, tests/Feature)
php artisan test --filter=Name   # single test (or: php artisan test tests/Feature/FooTest.php)
php artisan migrate
php artisan db:seed
php artisan optimize:clear       # when config/routes feel stale
```

### Scripts (separate CMD windows)
```bash
backend/scripts/start-server.bat    # php artisan serve:lan
backend/scripts/start-workers.bat   # queue + scheduler + logs
```

### Frontend (`front/`)
```bash
npm run dev                        # Vite :5173 (strictPort, host:true for LAN)
npx vitest run                     # tests — there is NO `npm test` script
npm run build                      # prebuild regenerates Android network config from VITE_API_URL
npm run tauri
npm run release -- 1.0.17 "notes"  # full release (prompts interactively if args omitted)
npm run cap:copy / npm run cap:sync
```

## Testing quirks
- Backend: `phpunit.xml` does **not** force sqlite `:memory:` (those env lines are commented out) — a test using the default connection hits your real `.env` DB. Existing Feature tests avoid this by defining their own `:memory:` connection in `setUp()`; follow that pattern.
- Frontend: vitest + jsdom (`front/vitest.config.mjs`), files run serially. One spec: `front/tests/demande-historique.spec.mjs` with fixture `front/tests/fixtures/payload_171.json`; API and vue-router are stubbed with `vi.mock`.

## Architecture
- **API-only backend** — all real routes in `backend/routes/api.php`; `web.php` only serves the welcome view.
- Auth: Laravel Sanctum (Bearer), with session idle timeout (30 min, `SESSION_IDLE_TIMEOUT_MINUTES`). Main route group middleware chain: `auth:sanctum, active.user, session.fresh, system.guard, super.scope, signature.scope, presence, token.activity`.
- PDF reports: `DemandeController` uses dompdf; routes follow `GET /demandes/{demande}/{document}` plus a `/pdf` variant (plaquettes use `/html` instead).
- Queue: database driver by default; queue listener runs inside `composer run-script dev`.
- Frontend: API calls happen in Pinia store actions via `front/src/api/http.js` (auto-attaches Bearer from localStorage, Quasar LoadingBar, hard redirect to `/connexion` on 401). Pages in `front/src/pages/`, router guard in `front/src/router/index.js`.
- Runtime file assets (photos, signatures, centre-assets) live in `backend/storage/app/public/`, served through the `backend/public/storage` junction → `/storage/...` URLs.
- Backup/junk artifacts, not app code: `backend/copier/`, `backend/*.zip`, root `amh_controle_v2*.sql` dumps. Ignore them.
- Config files worth reading: `backend/config/` (cors, session, octane, reports, document_sequences), `front/vite.config.js` (Tauri env prefix, manual chunks, LAN host).

## Key files

| Purpose | Path |
|---------|------|
| API routes | `backend/routes/api.php` |
| Auth controller | `backend/app/Http/Controllers/Api/AuthController.php` |
| Demandes controller (PDF, workflow) | `backend/app/Http/Controllers/Api/DemandeController.php` |
| Document photos controller | `backend/app/Http/Controllers/Api/PhotoDocumentController.php` |
| Models (38 total) | `backend/app/Models/` |
| Seeders | `backend/database/seeders/DatabaseSeeder.php` |
| HTTP client | `front/src/api/http.js` |
| Router + guards | `front/src/router/index.js` |
| Pinia stores | `front/src/stores/` |
| Pages | `front/src/pages/` |
| Wizard (new demande) | `front/src/components/demande/DemandeWizard.vue` |
| Wizard schemas (Yup) | `front/src/schemas/demandeWizardSchemas.js` |
| Corrections dialog | `front/src/components/demande/DemandeCorrectionsDialog.vue` |

## Verified business logic (DO NOT modify without explicit request)

`docs/AMH_LOGIC_REFERENCE.md` — documents verified behavior for:
- Rapport verification payload (L/W/K constants, kilométrage vehicle block)
- Photo documents storage (client-scoped, max 2 per type)
- Wizard nouvelle demande (carte grise/carnet upload after transactional creation)
- Corrections dialog (carnet not linked to installation flag)
- Seed accounts: `installateur1@amh.ma`, `verificateur1@amh.ma`, `rtc1@amh.ma` / all password `password`

## Environment
- Copy `backend/.env.example` → `backend/.env`, `front/.env.example` → `front/.env`.
- DB default: SQLite. Swap to MySQL by commenting out `DB_CONNECTION=sqlite` and setting MySQL vars.
- `VITE_API_URL` must point to the Laravel `/api` base URL (e.g. `http://192.168.1.10:8000/api` for LAN); it also determines the Android cleartext host regenerated on `postinstall`/`prebuild` by `front/scripts/generate-network-config.js`.
- Extra frontend origins for session/CORS: `FRONTEND_URL` / `FRONTEND_URLS` env (see `backend/config/cors.php`).

## Constraints
- Do NOT refactor or "clean up" code outside the explicit scope of the request — see `docs/AMH_LOGIC_REFERENCE.md` rule #1. If your change touches a documented zone, update that file in the same delivery.
- No frontend tests exist beyond the one vitest spec; do not add test infrastructure unless asked.
- Backend tests are few but growing (command tests in `tests/Feature/`); keep them isolated with their own in-memory DB.

## Release (Tauri + APK auto-updater)

- One command: `cd front && npm run release -- <version> "<notes>"` — `front/scripts/build-all.js`, documented step-by-step in `RELEASE.md`. It bumps `front/package.json`, `front/src-tauri/tauri.conf.json`, and `android/app/build.gradle`, then builds Vite + Tauri NSIS installer + Capacitor APK, signs, and writes `front/src-tauri/latest.json`.
- Artifacts + `latest.json` are pushed to the sibling clone `D:\P_Projet\amh-controle-releases` (path hard-coded in build-all.js; if absent, the script prints manual publish instructions).
- App updater endpoint (source of truth: `tauri.conf.json` → `plugins.updater.endpoints`): `https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/latest.json`.
- Signing: private key `front/src-tauri/updater.key` (gitignored) with password `amh-updater-key`; public key `updater.key.pub` committed; capability `front/src-tauri/capabilities/updater.json`.
- Do NOT use `front/scripts/generate-update-json.js` — it emits outdated URLs (old `amh-project` GitHub Releases, empty signature). `build-all.js` is the source of truth.
- After the script: commit the version-bump changes and tag `vX.Y.Z` on this repo per `RELEASE.md`.

# AMH — Agent instructions

Two-package monorepo: `backend/` (Laravel 12 API) + `vue-login/` (Vue 3 + Quasar SPA).

## Commands

### Backend (`backend/`)
```bash
composer run-script dev          # dev server + queue + scheduler + logs + vite (5 concurrent processes)
composer run-script octane       # php artisan octane:start
composer run-script octane:rr    # Octane with RoadRunner (default server)
php artisan serve:lan            # dev server on 0.0.0.0 (custom command)
php artisan test                 # PHPUnit (tests/Unit, tests/Feature)

### Scripts (CMD windows séparés)
```bash
backend/scripts/start-server.bat    # lance php artisan serve:lan
backend/scripts/start-workers.bat   # lance queue + scheduler + logs (concurrently)
```
php artisan migrate
php artisan db:seed
php artisan optimize:clear       # clear all caches
```

### Frontend (`vue-login/`)
```bash
npm run dev                      # Vite dev server on :5173 (host: true)
npm run build
npm run preview
npm run tauri                    # Tauri CLI
npm run cap:copy                 # build + npx cap copy
npm run cap:sync                 # build + npx cap sync
```

## Architecture

### Backend
- **API-only** — all real routes in `routes/api.php`. `web.php` only serves welcome view.
- Auth: Laravel Sanctum (SPA / Bearer), with session idle timeout (default 30 min, `SESSION_IDLE_TIMEOUT_MINUTES`).
- Middleware chain on most routes: `auth:sanctum`, `active.user`, `session.fresh`, `system.guard`, `super.scope`, `signature.scope`.
- PDF reports: `DemandeController` uses dompdf, routes follow pattern `GET /demandes/{id}/{document-name}[/pdf]`.
- Queue: database driver default. Queue listener runs as part of `composer dev`.
- Config files in `config/` are worth reading (cors, session, octane, reports, document_sequences).

### Frontend
- Vue 3 + Quasar 2, Pinia stores, Vue Router 5, VeeValidate + Yup forms.
- Axios instance in `src/api/http.js` — auto-attaches Bearer token from `localStorage`, shows Quasar LoadingBar, redirects to `/connexion` on 401.
- Stores in `src/stores/`, API calls happen in store actions.
- `VITE_API_URL` env var must point to Laravel `/api` base URL (default: `http://127.0.0.1:8000/api`).
- `scripts/generate-network-config.js` runs on `postinstall` and `prebuild` (generates network config for the app).
- Vite config includes Tauri env prefix (`TAURI_`), manual chunk splitting, and `host: true` for LAN access.

### Cross-package
- Backend CORS (`config/cors.php`) allows localhost, 127.0.0.1, Tauri origins, LAN (192.168.x, 10.x, 172.16–31.x), and optionally `FRONTEND_URLS` env.
- Session-based auth requires CORS with credentials — both `FRONTEND_URL` and `FRONTEND_URLS` env vars are for extra origins.
- On Windows: Octane uses RoadRunner (binary `rr`), no `pcntl` extension. `scripts/patch-octane-posix-signals.php` runs post-autoload-dump.

## Key files and their locations

| Purpose | Path |
|---------|------|
| API routes | `backend/routes/api.php` |
| Auth controller | `backend/app/Http/Controllers/Api/AuthController.php` |
| Demandes controller (PDF, workflow) | `backend/app/Http/Controllers/Api/DemandeController.php` |
| Document photos controller | `backend/app/Http/Controllers/Api/PhotoDocumentController.php` |
| Models (38 total) | `backend/app/Models/` |
| Seeders | `backend/database/seeders/DatabaseSeeder.php` |
| HTTP client | `vue-login/src/api/http.js` |
| Router + guards | `vue-login/src/router/index.js` |
| Pinia stores | `vue-login/src/stores/` |
| Pages | `vue-login/src/pages/` |
| Wizard (new demande) | `vue-login/src/components/demande/DemandeWizard.vue` |
| Wizard schemas (Yup) | `vue-login/src/schemas/demandeWizardSchemas.js` |
| Corrections dialog | `vue-login/src/components/demande/DemandeCorrectionsDialog.vue` |

## Verified business logic (DO NOT modify without explicit request)

`docs/AMH_LOGIC_REFERENCE.md` — documents verified behavior for:
- Rapport verification payload (L/W/K constants, kilométrage vehicle block)
- Photo documents storage (client-scoped, max 2 per type)
- Wizard nouvelle demande (carte grise/carnet upload after transactional creation)
- Corrections dialog (carnet not linked to installation flag)
- Seed accounts: `installateur1@amh.ma`, `verificateur1@amh.ma`, `rtc1@amh.ma` / all password `password`

## Testing
```bash
# Backend (from backend/)
php artisan test                 # runs tests/Unit + tests/Feature
# Frontend — no test runner configured (no vitest/jest in dependencies)
```

## Environment
- Copy `backend/.env.example` → `backend/.env`, `vue-login/.env.example` → `vue-login/.env`.
- DB default: SQLite. Swap to MySQL by commenting out `DB_CONNECTION=sqlite` and setting MySQL vars.
- Frontend needs `VITE_API_URL` matching the Laravel server address (e.g. `http://192.168.1.10:8000/api` for LAN).
- `public/` at root contains shared static assets (`photos/`, `signatures/`).

## Constraints
- Do NOT refactor or "clean up" code outside the explicit scope of the request — see `docs/AMH_LOGIC_REFERENCE.md` rule #1.
- No frontend tests exist; do not add them unless asked.
- Backend tests are minimal (only ExampleTest exists by default).

## Tauri auto-updater (GitHub Releases)

### How it works
- App checks `https://github.com/elhaddadtech/amh-project/releases/latest/download/latest.json`
- If version differs, proposes download & install (passive mode, no UAC prompt on Windows)

### Release workflow
```bash
# 1. Bump version in front/package.json and front/src-tauri/tauri.conf.json
# 2. Build the Tauri app
cd front
npm run tauri build

# 3. Generate the update JSON (edit latest.json to add the .zip signature)
node scripts/generate-update-json.js "Release notes here"

# 4. The .zip is at:
#    front/src-tauri/target/release/bundle/nsis/AMH-Controle_{version}_x64-setup.nsis.zip
# 5. Upload to a new GitHub Release:
#    - Tag: v{version}
#    - Attach: the .zip installer
#    - Upload: front/src-tauri/latest.json

# 6. Sign the update (get signature from build output or compute manually)
```

### Signing keys
- **Public**: `front/src-tauri/updater.key.pub` (committed)
- **Private**: `front/src-tauri/updater.key` (gitignored, keep secret)
- Password: `amh-updater-key`
- For CI build, set env: `TAURI_SIGNING_PRIVATE_KEY`, `TAURI_SIGNING_PRIVATE_KEY_PASSWORD`

### Config files
- Updater plugin: `front/src-tauri/tauri.conf.json` → `plugins.updater`
- Capability: `front/src-tauri/capabilities/updater.json`

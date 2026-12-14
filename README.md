# Tagum City Veterinary Office — VRMS

Full-stack **Veterinary Records Management System (VRMS)** built with **Laravel 12** (`backend/`) and **Quasar / Vue 3** (`frontend/`).

## Repository Structure

```text
Tagum-City-Vet/
├── backend/                 # Laravel 12 REST API + Sanctum auth + SQLite/MySQL
│   ├── app/
│   │   ├── Http/Controllers/Api/   # One controller per module (Auth, Dashboard, Incidents, ...)
│   │   ├── Models/                 # Eloquent models & role permissions
│   │   └── Services/AuditLogger.php
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/VrmsSeeder.php  # Seeded Tagum City barangays, clients, pets, events, stocks
│   └── routes/api.php              # /api/v1/* endpoints
├── frontend/                # Quasar (Vue 3 + Vite + Pinia + Vue Router + Leaflet)
│   └── src/
│       ├── assets/          # CVO seal, office photo, Tagum City 23-barangay coordinates
│       ├── components/      # Reusable UI components (BarangayHeatMap, ClientVerifyDialog)
│       ├── css/             # Theme tokens & global styles
│       ├── layouts/         # MainLayout (collapsible sidebar + logout confirmation)
│       ├── pages/           # 1 page file per VRMS module
│       ├── router/          # Auth-guarded routes
│       ├── services/        # Axios client & grouped API helpers (vrmsService.js)
│       └── stores/          # Pinia stores (auth, ui)
├── .github/PULL_REQUEST_TEMPLATE.md
├── CONTRIBUTING.md          # Git branching & merging guide (main / develop / feature/*)
└── README.md
```

## Quick Start

### 1. Backend (`backend/`)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
The API runs at `http://127.0.0.1:8000` (health check: `GET /api/v1/health`).

> **Note for Windows + OneDrive folders:** If `composer install` reports `bootstrap/cache must be present and writable` because of OneDrive's inherited `Everyone:(DENY)(DC)` ACL, clone/run outside OneDrive or grant explicit write permissions on `backend/bootstrap/cache` and `backend/storage`.

### 2. Frontend (`frontend/`)
```bash
cd frontend
pnpm install
pnpm dev
```
Quasar dev server proxies `/api/*` automatically to `http://127.0.0.1:8000`.

### Default Seeded Accounts
- **Head Admin:** `admin@yourcity.gov` / `Admin@12345` (also `admin@tagumvet.gov.ph`)
- **Vaccination Admin:** `jennifer.bacalso@tagumvet.gov.ph` / `Admin@12345`
- **Livestock Admin:** `maria.santos@tagumvet.gov.ph` / `Admin@12345`
- **Castration Admin:** `rogelio.delacruz@tagumvet.gov.ph` / `Admin@12345`

In `APP_ENV=local`, the 6-digit OTP verification code is shown on-screen for easy testing.

## Branching & Merging (`main` & `develop`)
See [CONTRIBUTING.md](CONTRIBUTING.md) for the full workflow:
- `main` — stable production-ready branch
- `develop` — active integration branch where features are merged and tested first
- `feature/<name>` / `fix/<name>` — short-lived branches created from `develop`

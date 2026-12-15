# Contributing & Git Workflow

This repository uses a clean **two-branch flow** (`main` and `develop`) so team members can build features independently and merge safely.

## Branches

| Branch | Purpose |
| :--- | :--- |
| `main` | Production-ready releases only. Merged from `develop` via Pull Request. |
| `develop` | Active integration branch for tested features. |
| `feature/<short-name>` | New pages, API endpoints, or enhancements branched from `develop`. |
| `fix/<short-name>` | Bug fixes branched from `develop`. |

## Daily Workflow

1. **Sync `develop` before starting work:**
   ```bash
   git checkout develop
   git pull origin develop
   ```
2. **Create a feature branch:**
   ```bash
   git checkout -b feature/my-task
   ```
3. **Commit neat, focused changes and push:**
   ```bash
   git add .
   git commit -m "feat: short summary of change"
   git push -u origin feature/my-task
   ```
4. **Open a Pull Request on GitHub into `develop`.**
5. **Release to `main`:** Once `develop` is verified (backend tests + frontend build pass), open a PR from `develop` → `main`.

## Coding Conventions

- **Backend (`backend/`)**: Keep business logic in `app/Http/Controllers/Api/` or `app/Services/`. Log user mutations with `AuditLogger::record(...)`. Add feature tests in `tests/Feature/`.
- **Frontend (`frontend/`)**: Keep API calls in `src/services/vrmsService.js`, shared state in `src/stores/`, reusable widgets in `src/components/`, and route views in `src/pages/`.

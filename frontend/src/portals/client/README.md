# Client Portal (Next Phase Scaffold)

This directory is reserved for the **Tagum City Veterinary Office – Client Portal**, which serves pet owners and livestock farmers using the `client` role defined in `src/auth/permissions.js`.

> **Note:** Do not implement Client Portal features on the `feature/super-admin-frontend` branch. Start this work in a dedicated branch off `develop` (e.g. `feature/client-portal`).

## Planned Scope

1. **Authentication & Registration:** Citizen registration, login, OTP verification, and `client` portal guard (`meta: { portal: 'client' }`).
2. **My Animals & Health Booklets:** View registered pets/livestock, QR ID cards, vaccination/deworming/castration history, and upload health booklet documents (feeds Super Admin's Pending Documents approval queue).
3. **Appointments & Events:** Book clinic/home-visit slots based on `GET /schedule` open hours (locked by default until Super Admin turns hours on), and register for `Published` outreach events.
4. **Incident Reporting:** Submit barangay incident reports with location pin and photos (feeds Super Admin's Incidents & Heat Map).

## How to Wire It

Follow [docs/ADDING-A-PORTAL.md](../../../../docs/ADDING-A-PORTAL.md):

1. Add `CLIENT_NAV` in `src/portals/client/nav.config.js`.
2. Add client pages under `src/pages/client-portal/`.
3. Register the `/client` route group in `src/router/routes.js` with `meta: { requiresAuth: true, portal: 'client' }`.

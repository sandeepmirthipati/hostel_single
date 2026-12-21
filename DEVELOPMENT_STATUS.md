# SHMS – Development Status

**Project:** Single Hostel Management System (SHMS)
**Workspace:** `d:\xampp\htdocs\hostel`
**Current Milestone:** Phase 1 Complete — Secure Role-Based Authentication, Session Management, Password Recovery & Account Password Updates
**Last Updated:** 2026-12-21

---

## 1. Public Homepage & Design Evolution (Pre-Phase 1)

- **Burgundy & Blush Luxury Public Website:** Converted public homepage to `#FFF9F5` Warm Ivory, `#FFFFFF` cards/navbar, `#8E2948` Primary Burgundy, `#F3C6B5` Secondary Peach, `#FCEBE7` Soft Blush, `#542638` Deep Wine, `#D9B477` Champagne, and `#EBDAD5` borders using `Cormorant Garamond` and `Manrope`.
- **Interactive Modules:** Removed all 3D models/assets in favour of curated photographic storytelling, slow auto-scrolling Facilities Explorer (`#facilities`), compact 3×3 icon-based Residence Services (`#services`), 7-day automatic Food Menu carousel (`#dining`), explicit `From / To` Hostel Timings + compact single-line Hostel Rules (`#policies`), Admissions Enquiry (`POST /admission-enquiry`), unified Contact + OpenStreetMap Leaflet explorer (`#contact` / `#location-map`), animated floating pill navigation, and privacy-conscious database visitor counter in the Warm Ivory/Blush footer.

---

## 2. Phase 1 Complete — Secure Authentication & Session Management

### Completed Deliverables
- [x] **Four-Role Server-Side Authentication (`LoginController`, `EnsureUserHasRole`)**
  - Supports **Super Admin**, **Hostel Admin**, **Hostel Warden**, and **Hostel Student** via email & password only (zero Google/OAuth/social login).
  - Enforces credential verification, account `is_active` check (`403` and session invalidation if suspended/inactive), optional UI role verification against database role, login throttling (`5` attempts / `60s`), and Remember Me persistence.
  - Redirects each authenticated role cleanly to its protected role destination placeholder (`/portal/super-admin`, `/portal/hostel-admin`, `/portal/warden`, `/portal/student`), backed by `PortalDashboardController` without premature Phase 2 CRUD dashboards.
- [x] **Hardened Session & Back-History Security**
  - Regenerates session IDs on login (`$request->session()->regenerate()`) and invalidates sessions + rotates CSRF tokens on logout.
  - Enabled `AuthenticateSession` (`$middleware->authenticateSessions()`), `redirectGuestsTo(route('login'))`, and `PreventBackHistory` (`no.cache` middleware setting `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`).
  - Configured HTTPS-aware `SESSION_SECURE_COOKIE` defaulting to `true` in `production` (`config/session.php`), alongside `http_only: true` and `same_site: lax`.
- [x] **Forgot Password & Reset Password (`PasswordResetController`)**
  - Implemented `GET /forgot-password`, `POST /forgot-password`, `GET /reset-password/{token}`, and `POST /reset-password` backed by Laravel's `Password` broker and `password_reset_tokens`.
  - Enforces rate limiting (`throttle:6,1` + explicit `RateLimiter`), prevents user enumeration (identical confirmation copy for existing vs unregistered emails), hashes new passwords via `Hash::make()`, deletes tokens on single use, clears DB user sessions on reset, and blocks `MAIL_MAILER=log` token output in production.
- [x] **Change Password for All Four Stakeholders (`ChangePasswordController`, `ChangePasswordRequest`)**
  - Implemented `GET /account/password` and `PUT /account/password` protected by `['auth', 'no.cache', 'role:...']`.
  - Verifies current password (`current_password`), enforces minimum 8-character letter+number policy, rejects reusing the current password (`different:current_password` + `Hash::check`), updates password via `Auth::logoutOtherDevices($newPassword)` so active sessions stay secure while other sessions invalidate cleanly, prunes other DB sessions, and regenerates current session ID/token.
- [x] **Approved Burgundy & Blush Auth UI**
  - Created `resources/views/layouts/auth.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/reset-password.blade.php`, `resources/views/portal/dashboard-placeholder.blade.php`, and `resources/views/portal/change-password.blade.php`.
  - Updated `#studentPortalModal` in `resources/views/layouts/app.blade.php` to link to `/forgot-password`, expose authenticated portal/change-password shortcuts, and redirect on login success.

---

## 3. SMTP Email Configuration Requirements

Local environment runs with `MAIL_MAILER=log`. Before enabling live password reset emails in staging/production, set the following environment variables in `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=noreply@yourdomain.example
MAIL_FROM_NAME="ABC Student Hostel (SHMS)"
```

---

## 4. Phase 1 Verification Status

- `php artisan test`: **Passed** (`AuthTest` + `HomepageTest` + `ExampleTest` + `Unit\ExampleTest`).
- `php artisan route:list`: Verified all auth, password recovery, change-password, and role portal routes.
- `php artisan config:clear`: Passed.
- `npm run build`: Passed cleanly.
- **Next Phase Queued:** Phase 2 — Role-Based Management Dashboards & Core Operations (awaiting Phase 1 review).

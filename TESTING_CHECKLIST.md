# Testing & Verification Checklist (Phase 8)

Use this checklist to verify every functional, meteorological, and security requirement on your PHP 8+ / MySQL 8+ environment.

## 1. Automated / Static Checks Completed in Workspace
- [x] All 14 required MySQL tables (+ `system_settings` and `contact_messages`) defined with PKs, FKs, indexes, and unique constraints in `database/schema.sql`.
- [x] All 11 Farmer pages (`farmer/*.php`) enforce `$portalRole = 'farmer'` (`requireRole('farmer')`).
- [x] All 9 Admin pages (`admin/*.php`) enforce `$portalRole = 'admin'` (`requireRole('admin')`).
- [x] All state-changing `POST` API endpoints validate CSRF tokens via `verifyCsrfToken()`.
- [x] All parameterized SQL queries use PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).
- [x] Sensitive directories (`config/`, `database/`, `includes/`, `lang/`, `services/`, `storage/`) protected via `.htaccess`.

---

## 2. End-to-End Runtime Verification Checklist (Run in XAMPP / Staging)

### A. Registration, Login & Session Security
- [ ] Register a new farmer on `register.php` with State → District → Block → Village cascade.
- [ ] Verify duplicate email or phone registration returns `409 Conflict` with a clear field error.
- [ ] Verify login on `login.php` works with valid credentials (`farmer@agripulse.local` / `admin@agripulse.local`) and rejects invalid passwords with `401`.
- [ ] Verify `POST /logout.php` destroys session and prevents accessing `farmer/dashboard.php` via browser Back button.

### B. Role Permissions (RBAC & IDOR)
- [ ] Log in as a farmer and attempt to open `admin/dashboard.php` or call `api/admin/users.php` → must redirect / return `403 Forbidden`.
- [ ] Log in as an admin and attempt to open `farmer/dashboard.php` → must redirect to `admin/dashboard.php`.
- [ ] As Farmer A, send `GET /api/weather/index.php?farm_id=<Farmer B farm>` → must return `404` / access denied.

### C. Farm, Crop & Growth-Stage CRUD
- [ ] Add multiple farms on `farmer/farms.php` (using village coordinate auto-fill and manual edit), set a primary farm, and remove a farm.
- [ ] Assign a crop on `farmer/crops.php`, verify planted area cannot exceed farm area, update its growth stage inline, and mark a crop as harvested.

### D. Real Weather Retrieval, Caching & Failure Handling
- [ ] Open `farmer/weather.php` and click **Refresh Live Weather** → confirm real Open-Meteo data loads, charts render (Temperature, Rainfall, Humidity), and `weather_records` / `weather_forecasts` populate in MySQL.
- [ ] Reload `farmer/weather.php` within cache TTL (1800s) → confirm response displays `(Cached)` with original `fetched_at`.
- [ ] Simulate offline/invalid upstream URL or switch provider to unconfigured `imd` in `admin/settings.php` → confirm `weather_records` logs `error`, stale cache displays explicit warning banner (never presented as current), and uncached requests show a `503` unavailable alert.

### E. Rule-Based Advisory Engine & Admin Approval Workflow
- [ ] Open `admin/advisory-rules.php`, confirm `WHEAT_CRI_IRRIGATION_REVIEW` starts in `pending_review`, approve it, and verify `audit_logs` records `admin_rule_approved`.
- [ ] Open `farmer/advisories.php`, `spray-advisory.php`, `irrigation.php`, `frost-protection.php`, and `history.php` → verify Spray, Irrigation, Frost, and Crop-Stage advisories evaluate accurately and persist snapshots in `advisory_logs`.

### F. Notifications & Multilingual Support
- [ ] Trigger an advisory evaluation twice on the same day → verify `notifications` does not create duplicate alerts (`dedup_key`).
- [ ] Broadcast an announcement from `admin/notifications.php` → verify it appears in `farmer/notifications.php` and can be marked read / all read.
- [ ] Switch language (`English` → `हिन्दी` → `ଓଡ଼ିଆ`) from header/topbar → verify navigation and headings update and persist in `users.preferred_lang`.

### G. Responsiveness & Security Hardening
- [ ] Test at mobile width (`375px`), tablet (`768px`), and desktop (`1280px`) → verify hamburger menu, sidebar drawer, cards, and scrollable tables work without horizontal overflow.
- [ ] Attempt `<script>alert(1)</script>` in farm name / contact form → verify output is escaped safely in HTML and DOM.
- [ ] Attempt direct HTTP request to `config/database.php`, `database/schema.sql`, or `storage/logs/` → verify Apache returns `403 Forbidden`.

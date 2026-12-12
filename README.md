# AgriPulse — Crop-Specific Weather & Spray Advisory App

A full-stack AgriTech web application built exclusively with **HTML5, CSS3, Vanilla JavaScript (ES6+), Core PHP 8+, and MySQL 8+** (with PHP PDO, Chart.js, Open-Meteo API, and optional IMD API integration).

---

## Key Capabilities

- **Farmer Portal (`farmer/`)**:
  - Account registration, login, personal profile, cascading administrative location selection (State → District → Block → Village), and language preference (`English`, `Hindi`, `Odia`).
  - Multi-farm plot management with coordinates (`latitude`, `longitude`), area, soil type, and irrigation source.
  - Crop & growth-stage management with sowing dates, expected harvest dates, and inline stage updates.
  - Real-time weather observations, 24-hour hourly trends, 7-day daily forecasts, and Chart.js visualizations (Temperature, Rainfall & Probability, Humidity).
  - Rule-based advisory modules: **Spray Weather Suitability**, **Irrigation & ET₀ Alerts**, **Frost Protection**, and **Crop-Stage Guidance**.
  - Deduplicated in-app notifications, read tracking, and immutable advisory history logs.
- **Admin / Agricultural Expert Portal (`admin/`)**:
  - Analytics dashboard with Chart.js crop distribution, pending expert review counters, Weather API telemetry, and audit logs.
  - Farmer account management (search, filter, activate, suspend).
  - Master crop catalog and configurable per-crop growth stage management.
  - Advisory rule authoring with source citations and **expert approval workflow**.
  - Expert advisory publishing, farmer alert broadcasts, and system/API settings management.

---

## Architecture & Security

- **Layered Core PHP Architecture**:
  - `index.php`, `about.php`, `contact.php`, `login.php`, `register.php`, `logout.php`, `farmer/*`, `admin/*` — Server-rendered views sharing `includes/` layouts and guards.
  - `api/*` — REST-style JSON endpoints (`auth`, `farmer`, `farms`, `crops`, `weather`, `advisories`, `notifications`, `admin`) returning structured HTTP status codes.
  - `services/` — Business logic isolated into `WeatherService.php`, `OpenMeteoService.php`, `IMDService.php`, `AdvisoryEngine.php`, and `NotificationService.php`.
  - `lang/` — Multilingual UI dictionaries (`en.php`, `hi.php`, `or.php`) decoupled from business logic.
- **Security Controls**:
  - `password_hash()` (bcrypt cost 12) and `password_verify()` with transparent rehash checks.
  - Strict PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).
  - CSRF token verification (`verifyCsrfToken()`) on all state-changing `POST` endpoints and forms.
  - Session hardening (`httponly`, `samesite=Lax`, `use_strict_mode`, idle timeout, `session_regenerate_id(true)`).
  - Strict Role-Based Access Control (`requireRole('farmer')`, `requireRole('admin')`) and farm-ownership checks on every farmer query.
  - XSS escaping via `e()` (`htmlspecialchars` UTF-8) on server output and `escapeHtml()` in DOM rendering.
  - Apache `.htaccess` rules blocking direct HTTP access to `config/`, `database/`, `includes/`, `lang/`, `services/`, and `storage/`.
  - HTTP response headers: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.

---

## External APIs & Expert-Approved Data Notice

1. **Open-Meteo API** (`https://api.open-meteo.com/v1/forecast`): Primary weather source queried strictly from the PHP backend and cached in MySQL (`weather_records` & `weather_forecasts`). No API key is required for standard non-commercial usage; outbound HTTPS access (`curl` or `allow_url_fopen`) is required on the PHP host.
2. **India Meteorological Department (IMD)**: Supported via `services/IMDService.php`, disabled by default until official IMD API access and credentials (`imd_enabled`, `imd_base_url`, `imd_api_key`) are configured in `config/local.php`.
3. **Agronomic Thresholds & Label Safety**: Seeded baseline rules in `database/seed.sql` cite general IMD Agromet and ICAR references. Qualified local agricultural experts / KVK officers should review and approve regional thresholds in **Admin → Advisory Rules** before production field use. The application never fabricates pesticide dosages or mixing instructions.

---

## Installation Instructions (XAMPP / PHP 8+ & MySQL 8+)

1. Place the project folder inside your web root (e.g., `c:\xampp\htdocs\Crop and spray Advisory`).
2. Start **Apache** and **MySQL** in XAMPP.
3. Import the database schema and initial seed data in MySQL / phpMyAdmin:
   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seed.sql;
   ```
4. Copy `config/local.example.php` to `config/local.php` and update database credentials (and optional IMD API keys).
5. Create initial demo user accounts using PHP CLI (uses `password_hash()`):
   ```bash
   php database/seed_users.php
   ```
   - Demo Admin / Expert: `admin@agripulse.local` / `Admin@1234`
   - Demo Farmer: `farmer@agripulse.local` / `Farmer@1234`
6. Ensure PHP `curl` and `pdo_mysql` extensions are enabled in `php.ini`.
7. Open `http://localhost/Crop%20and%20spray%20Advisory/index.php` in your browser.

---

## Development Phases Status

- [x] **Phase 1**: Project architecture, configuration, and MySQL 8+ database schema & seed data.
- [x] **Phase 2**: Landing page, public pages, authentication, session security, and responsive frontend.
- [x] **Phase 3**: Farmer dashboard, profile/location selection, multi-farm & crop-stage management.
- [x] **Phase 4**: Admin / Agricultural Expert dashboard and CRUD/approval modules.
- [x] **Phase 5**: Real weather API integration (Open-Meteo + optional IMD) with MySQL caching.
- [x] **Phase 6**: Rule-based agricultural advisory engine (Spray, Irrigation, Frost, Crop-Stage).
- [x] **Phase 7**: In-app notifications and multilingual support (English, Hindi, Odia).
- [x] **Phase 8**: Security testing, hardening, and final documentation ([TESTING_CHECKLIST.md](TESTING_CHECKLIST.md)).

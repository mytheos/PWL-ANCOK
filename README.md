<p align="center">
  <img src=".github/assets/arenatiket-mark.svg" alt="ticketqu" width="112" />
</p>

<h1 align="center">ticketqu</h1>

<p align="center">
  <b>Sit in your stadium seat before you buy the ticket.</b><br/>
  Interactive 3D stadium ticketing on Laravel 13 and pure WebGL: pick any sector on the top-down bowl map, step straight into eye-level Seat POV with a live 11-vs-11 match on the pitch, hold seats for 15 minutes during checkout, issue QR e-tickets, scan them at the gate, and manage fixtures &amp; occupancy from the admin panel.
</p>

<p align="center">
  <a href="https://github.com/mytheos/ticketing-booking-system/actions/workflows/ci.yml">
    <img src="https://github.com/mytheos/ticketing-booking-system/actions/workflows/ci.yml/badge.svg" alt="CI Status" />
  </a>
  <img src="https://img.shields.io/badge/FRAMEWORK-LARAVEL%2013-000000?style=flat-square&labelColor=555555" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.4%2B-627EEA?style=flat-square&labelColor=555555" alt="PHP 8.4+" />
  <img src="https://img.shields.io/badge/3D%20ENGINE-PURE%20WEBGL-F4B728?style=flat-square&labelColor=555555" alt="Pure WebGL" />
  <img src="https://img.shields.io/badge/RBAC-3%20ROLES-0EA5E9?style=flat-square&labelColor=555555" alt="3 RBAC Roles" />
  <img src="https://img.shields.io/badge/STADIUM%20SECTORS-12%20CLICKABLE-000000?style=flat-square&labelColor=555555" alt="12 Clickable Sectors" />
  <img src="https://img.shields.io/badge/TIME%20%26%20WEATHER-9%20PRESETS-8B5CF6?style=flat-square&labelColor=555555" alt="9 Environment Presets" />
  <a href="LICENSE">
    <img src="https://img.shields.io/badge/LICENSE-MIT-16A34A?style=flat-square&labelColor=555555" alt="MIT License" />
  </a>
</p>

---

ticketqu is for **football supporters and stadium operators who want zero guesswork when choosing a seat**: the fan comparing a low row behind the north goal against an elevated midfield seat, the evening matchgoer checking whether sunset glare hits the east stand, the gate officer scanning QR tickets at entry, and the admin monitoring sales, sector occupancy, and check-in logs.

> **Do not buy blind from a 2D sector block. Sit in the seat first.**
>
> - **1-to-1 coordinate geometry:** All 12 sectors (`01` to `12`) on the top-down SVG map and inside the 3D bowl share the exact same continuous superellipse contour (`p = 3.4`).
> - **True eye-level Seat POV:** Switching sectors, rows (`1–22`), or seat numbers moves the 3D camera directly to that seat's `(x, y, z)` elevation across the lower bowl and overhanging upper tier, surrounded by contoured 3D seats and silver stairway handrails.
> - **Time-of-day and weather preview:** Toggle **Siang (14:00)**, **Sore (17:30)**, or **Malam (19:30)** with **Cerah**, **Mendung**, or **Hujan** to inspect glare, floodlights, and 3D rain streaks from that exact seat.
> - **Transactional seat hold & double-booking guard:** Checkout holds seats for **15 minutes** inside a database transaction (`lockForUpdate` plus a unique active seat constraint) before payment confirmation. The stadium map and checkout use the same database records for paid seats and active holds. Expired or cancelled holds release their seats for booking.
> - **End-to-end 3-role workflow:** Role-based access control (`supporter`, `gate_officer`, `admin`) covering ticket booking, QR e-tickets, match-scoped gate check-in, match/pricing CRUD, and audit logs.

<img width="1440" alt="ticketqu 3D Seat Point-of-View from Sector 05, Row 6, Seat 3 in Clear Afternoon mode with live 11-vs-11 animated players and crowd" src=".github/assets/pov-day-clear.png" />
<p align="center"><sub>Live 3D Seat Point-of-View from Sector 05, Row 6, Seat 3: contoured 3D seats, handrails, overhanging upper balcony, crowd, 3D clouds, mini-map inset, and animated 11-vs-11 match demo.</sub></p>

---

## Try the demo

Every step is "do X, see Y" once the local Laravel server is running at `http://127.0.0.1:8000`.

| # | Do | See |
|---|---|---|
| 1 | Open the [match schedule](http://127.0.0.1:8000/#jadwal-laga) and select a fixture | Fixtures are grouped by month in kickoff order. Select any match row to preview seats for that game. Six demo teams have custom crests, and other teams display their initials |
| 2 | Drag the **Price Range Slider** or click any sector (`01`–`12`) on the SVG map | Out-of-range sectors dim automatically; the selected sector highlights in gold and updates gate, row, seat strip, and subtotal |
| 3 | Scroll to **Simulasi Duduk Langsung** and drag inside the 3D canvas | Real-time WebGL view straight from your selected seat with smooth damped look-around, animated 22 players + referee, and a clickable mini-map inset |
| 4 | Click **Sore · 17:30**, **Malam · 19:30**, or **Hujan** | Smooth sky, sun-angle, and floodlight transition, plus falling 3D rain streaks and wet pitch reflections |
| 5 | Click **Tinjau Stadion** (or the fullscreen icon) | Aerial diorama overview of the entire stadium, park perimeter, trees, and your active sector highlighted in gold |
| 6 | Sign in as a **Supporter**, click **Pesan Kursi Ini**, then confirm payment on `/pembayaran/{code}` | Seats are held for 15 minutes (`pending`); confirming payment issues a paid e-ticket (`/tiket/TKT-...`) with a real QR code and print layout |
| 7 | Sign in as **Gate Officer** (`/gate/checkin`). Select a match and scan the QR with the camera or a gallery image. You can also search for a ticket code and select it from the list | The page shows paid and checked-in tickets for that match, counted per seat. A cancelled match closes check-in. The server logs a rejected scan as `invalid` and leaves the checked-in total unchanged |
| 8 | Sign in as **Admin** (`/admin`) | Sales & occupancy dashboard, match and sector pricing controls (`/admin/pertandingan`, where updating one sector preserves the other sectors’ prices), filterable booking list (`/admin/pemesanan`), check-in audit log (`/admin/check-in`), and sold-seat 3D preview on `/stadion` |

---

## Demo Accounts (Seeded)

After running `php artisan migrate --seed`, the following accounts and sample paid tickets are ready to use:

| Role | Email | Password | Landing Route | Capabilities |
|---|---|---|---|---|
| **Supporter** | `suporter@arenatiket.id` | `password` | `/` | Browse 3D seat POV, book 1–4 adjacent seats, confirm/cancel 15-minute payment holds, view & print QR e-tickets (`/tiket`) |
| **Gate Officer** | `gate@arenatiket.id` | `password` | `/gate/checkin` | Scan QR tickets from the camera or gallery, search match tickets, and view per-match check-in totals and recent logs |
| **Admin** | `admin@arenatiket.id` | `password` | `/admin` | Monitor revenue & sector occupancy, CRUD matches & per-sector prices, filter bookings & check-in logs, preview sold seats on `/stadion` |

> Open a seeded paid ticket from the supporter's booking history to find its QR code and booking code.

---

## What Makes ticketqu Different

### Who This Is For

Meet **Raka**. Raka wants to buy two tickets for a big weekend derby at Gelora Bung Karno. Every ticketing site shows him a flat oval labeled `Sector 05` and `Sector 02`, a price tag, and a dropdown of row numbers. He has no idea if Row 6 behind the north goal leaves the far penalty box blocked by the crossbar, whether the 17:30 sun shines straight into the east stand, or how steep the overhanging upper balcony feels.

Raka does not want a static stock photo taken from someone else's row. He wants to click his seat, look left and right from it, test the sunset and rain, and check out knowing exactly what he paid for.

### The Solution

ticketqu pairs a role-based Laravel 13 ticketing platform with a zero-dependency WebGL 3D stadium engine:

1. **Shared contour geometry across 2D and 3D.** `StadiumCatalogData` defines all 12 sectors with continuous angles (`-45°` to `315°`). Both the SVG wedge map (`public/js/arenatiket.js`) and the 3D bowl (`public/js/stadium-3d.js`) evaluate the same `p = 3.4` superellipse contour, so clicking Sector `02` or Sector `11` aligns 1-to-1.
2. **Eye-level Seat POV with real foreground architecture.** Changing `Sektor`, `Baris`, or `Kursi` moves the damped camera smoothly to `(x, y + 1.42m, z)` inside a two-tier bowl featuring curved 3D seats around your position, silver stairway handrails, an overhanging upper balcony, VIP glass skyboxes, and dark vomitory tunnels.
3. **Live time-of-day and weather shaders.** Fragment-shader uniforms interpolate sky dome gradients, sun direction, cloud tint, stadium floodlights, wet turf specular highlights, and camera-facing 3D rain streaks in real time across 9 time-and-weather combinations.
4. **Animated 11-vs-11 match and stadium crowd.** 22 articulated players, 1 referee, and a bouncing ball play continuously while spectators populate all 12 sectors, keeping your immediate seat neighborhood clear.
5. **15-minute seat holds, QR gate scanning & admin operations.** `StadiumTicketingService` locks seats inside `DB::transaction` with `lockForUpdate()`, expires stale unpaid holds automatically, issues QR-coded e-tickets verified by `GateCheckinController`, and surfaces metrics and CRUD tools for stadium admins.

---

## Visual Tour & Features

### Match schedule

<img width="1440" alt="December fixtures grouped by month, with team crests, kickoff times and seat preview links" src=".github/assets/match-schedule.png" />

<details>
<summary>View the schedule on mobile</summary>

<img width="360" alt="Mobile fixture list with team names stacked beside the match date" src=".github/assets/match-schedule-mobile.png" />

</details>

### Stadium and tickets

<img width="1440" alt="ticketqu match hero, fixture switcher, 12-sector top-down stadium map, and sector detail panel" src=".github/assets/stadium-map.png" />
<p align="center"><sub>Match hero, fixture switcher, interactive 12-sector SVG stadium map with price range filter, and Sector 05 seat availability strip.</sub></p>

- **Interactive Match & Sector Picker**: Filter sectors in real time using the dual-thumb Rupiah price slider (`Rp 175.000`–`Rp 850.000`), choose 1–4 adjacent seats, and click individual seats directly in the row strip.
- **Live 11-vs-11 Animated Match Demo**: Articulated players and a referee move dynamically across a 2048×2048 procedural grass pitch with scrolling LED boards and dual Jumbotron scoreboards.

<img width="1440" alt="Sunset 17:30 simulation from Sector 05 Row 6 Seat 3" src=".github/assets/pov-sunset.png" />
<p align="center"><sub>Time-of-Day simulation: Sore 17:30 casts golden-amber sunset light across the upper bowl, clouds, and opposite stands.</sub></p>

<img width="1440" alt="Night 19:30 Rain simulation with floodlights and 3D rain streaks" src=".github/assets/pov-night-rain.png" />
<p align="center"><sub>Night and Rain simulation (Malam 19:30 · Hujan): stadium floodlights ignite, rain streaks fall across the bowl, and the pitch surface reflects wet highlights.</sub></p>

- **Aerial Stadium Diorama & Mini-Map**: Toggle **Tinjau Stadion** to inspect the entire sunlit stadium island, low-poly park trees, and gold-highlighted sector, or click sectors straight from the bottom-left mini-map inset inside fullscreen mode.

<img width="1440" alt="Full 3D stadium diorama aerial overview with drifting 3D clouds" src=".github/assets/stadium-overview.png" />
<p align="center"><sub>Aerial overview ("Tinjau Stadion"): multi-tier bowl, exterior park, trees, drifting 3D clouds, and active Sector 05 highlight.</sub></p>

- **Printable QR Electronic Ticket & Gate Scanner**: Completing payment generates `/tiket/{bookingCode}` with a real QR code (`public/js/ticket-qr.js`) and print layout, ready to be scanned by a gate officer on `/gate/checkin` (`public/js/gate-scanner.js`).

<img width="480" alt="Paid demo ticket with seat assignment, check-in status and QR code" src=".github/assets/electronic-ticket.png" />
<p align="center"><sub>Sample ticket for Persija vs Persib. The QR encodes a fictional booking code for this preview.</sub></p>

---

## Tech Stack

| Layer | Technology | Where |
|---|---|---|
| **Backend & Auth/RBAC** | Laravel 13 (`^13.17`), PHP 8.4+, Role Middleware | `app/Http/Controllers/`, `app/Http/Middleware/`, `app/Services/`, `routes/web.php` |
| **Database & Schema** | MySQL / MariaDB, Eloquent ORM, 6 domain migrations | `database/migrations/`, `app/Models/`, `docs/db-erd.html` |
| **Frontend & Styling** | Blade Templates, Bootstrap 5.3 + Bootstrap Icons (CDN, zero build step) | `resources/views/`, `public/css/arenatiket.css` |
| **3D Graphics Engine** | Custom Pure WebGL1 + GLSL Shaders + Procedural Canvas Textures | `public/js/stadium-3d.js` |
| **Client Interactivity** | Vanilla JS (2D SVG map, QR generator, gate QR scanner and ticket picker) | `public/js/arenatiket.js`, `public/js/ticket-qr.js`, `public/js/gate-scanner.js`, `public/js/gate-ticket-picker.js` |
| **Quality & CI** | PHPUnit 12 (5 feature suites), Laravel Pint, GitHub Actions | `tests/Feature/`, `.github/workflows/ci.yml` |

---

## Architecture

```mermaid
sequenceDiagram
    participant S as Supporter Browser
    participant G as Gate Officer
    participant A as Admin
    participant App as Laravel Controllers & Service
    participant DB as MySQL
    participant W as WebGL Stadium3DViewer

    S->>App: GET /stadion?pertandingan=persija-vs-persib
    App->>DB: Expire stale holds & load match, 12 sectors, occupied seats
    DB-->>App: Ticketing state payload
    App-->>S: Render Blade view + JSON state

    S->>W: Select Sector / Row / Seat / Time / Weather
    W-->>S: Move eye camera & interpolate shader uniforms

    S->>App: POST /pemesanan (auth + role:supporter)
    App->>DB: DB::transaction + lockForUpdate() -> pending (15m hold)
    DB-->>App: Booking TKT-XXXXXX (or 422 if seat taken)
    App-->>S: Redirect -> /pembayaran/TKT-XXXXXX

    S->>App: POST /pembayaran/TKT-XXXXXX/konfirmasi
    App->>DB: Mark status=paid & paid_at
    App-->>S: E-Ticket /tiket/TKT-XXXXXX (with QR code)

    G->>App: POST /gate/checkin (QR scan or selected ticket)
    App->>DB: Check match status, lock ticket, verify paid and unused, log result
    App-->>G: valid / already_used / invalid

    A->>App: GET /admin, /admin/pertandingan, /admin/pemesanan, /admin/check-in
    App->>DB: Query metrics, CRUD fixtures/prices, audit bookings & scans
```

For a detailed Indonesian walkthrough of the system flow and database ERD, see [`docs/alur-sistem.md`](docs/alur-sistem.md) and [`docs/db-erd.html`](docs/db-erd.html).

---

## Setup & Running Locally

### Requirements

- **PHP 8.4+** with `pdo_mysql`
- **Composer**
- **MySQL / MariaDB**

### Installation

```bash
git clone https://github.com/mytheos/ticketing-booking-system.git ticketqu
cd ticketqu
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty database named `ticketqu`. Configure `.env` with your MySQL server settings:

```dotenv
APP_NAME=ticketqu
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticketqu
DB_USERNAME=your_mysql_user
DB_PASSWORD=your_mysql_password
```

```bash
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Open [the local app](http://127.0.0.1:8000). The main Blade views use Bootstrap and JavaScript served from `public/`. Bootstrap and the QR libraries load from a CDN.

### Tests and code style

The latest MariaDB verification ran all nine migrations on an empty database and passed 29 tests with 306 assertions. Coverage includes role permissions, seat availability during checkout, cancelled-match check-in, and partial sector price updates.

Create a separate empty MySQL database such as `ticketqu_test`. Grant your test database user access to it before running the suite, which resets the database it targets.

```bash
env DB_CONNECTION=mysql DB_DATABASE=ticketqu_test php artisan test --compact
vendor/bin/pint --test
```

---

## Repository Layout

```text
ticketing-booking-system/
├── .github/
│   ├── assets/                  SVG logo mark & README screenshots
│   └── workflows/ci.yml         GitHub Actions CI (PHPUnit + Laravel Pint)
├── app/
│   ├── Http/
│   │   ├── Controllers/         Ticketing, Auth, Booking, Payment, GateCheckin & Admin*
│   │   ├── Middleware/          EnsureUserHasRole (RBAC guard)
│   │   └── Requests/            StoreBookingRequest, SaveMatchRequest, Auth requests
│   ├── Models/                  User, StadiumMatch, StadiumSector, MatchSectorPrice, Booking, BookedSeat, CheckinLog
│   ├── Services/                StadiumTicketingService (15m hold, transactions, expiry)
│   └── Support/                 StadiumCatalogData & RoleHomeRedirect
├── database/
│   ├── factories/               UserFactory, StadiumMatchFactory
│   ├── migrations/              Users, sectors, matches, sector prices, bookings, booked seats, check-in logs
│   └── seeders/                 DatabaseSeeder & StadiumSeeder (3 demo roles + 3 matches)
├── docs/
│   ├── alur-sistem.md           End-to-end system flow documentation
│   └── db-erd.html              Interactive database ERD diagram
├── public/
│   ├── css/arenatiket.css       Light-theme styling & stadium UI styles
│   └── js/                      arenatiket.js, stadium-3d.js, ticket-qr.js, gate-scanner.js
├── resources/views/
│   ├── admin/                   Dashboard, matches CRUD, bookings & check-in history
│   ├── auth/                    Login & register pages
│   ├── gate/                    Gate officer QR check-in page
│   ├── layouts/                 Shared app & admin layouts (Bootstrap 5.3 CDN)
│   └── ticketing/               Guest landing, stadium 2D/3D picker, payment, e-ticket & history
├── routes/web.php               Public, supporter, gate_officer, and admin routes
└── tests/Feature/               Auth/RBAC, Role Features, Check-in History, DB Schema & Ticketing tests
```

---

## Demo limits

- **Simulated payment only**: checkout holds seats for 15 minutes and validates payment method selection (`Transfer Bank Virtual`, `Dompet Digital`, `Kartu Debit atau Kredit`, `Virtual Account`, `QRIS`), then confirms status directly without integrating an external payment gateway.
- **Camera access.** A supported browser can scan QR codes after the gate officer grants camera permission. Gallery images and the searchable ticket list work without camera access.
- **Adjacent seats per booking**: supporters can book **1 to 4 adjacent seats** in the same row per transaction.
- **Procedural 3D geometry**: players, spectators, seats, and clouds are built procedurally in `public/js/stadium-3d.js` using pure WebGL1 so the app requires zero external 3D libraries or model downloads.

---

## License

[MIT](LICENSE)

> **Pick the sector. Sit in the row. Check the sunset and rain before you pay.**

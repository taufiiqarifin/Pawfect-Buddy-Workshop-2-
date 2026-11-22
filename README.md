<p align="center">
  <img src="docs/images/utem-logo.png" alt="University Logo" width="200"/>
</p>

<h1 align="center">🐾 Animal Rescue & Adoption Management System</h1>

<p align="center">
  <b>Developed for BITU3923 Workshop II at UTeM</b><br>
  A Heterogeneous Distributed Database Application built with Laravel 11<br>
  Supervised by Ts. Fathin Nabilla
</p>

<p align="center">
  <b>Group 21</b><br>
  Semester 1 · Session 2025/2026
</p>

<p align="center">
  <img src="docs/images/team-photo.png" alt="Team" width="600"/>
</p>

<p align="center">
  Taufiq · Shafiqah · Eilya · Atiqah · Danish
</p>

---

## Summary

- **What it is:** a Laravel 11 shelter system (stray reporting, rescue, animal and medical records, shelter slots, booking and adoption) where each module owns its own database.
- **The hard part:** five real databases across three engines (PostgreSQL, MySQL, MariaDB) with no cross-database foreign keys or `JOIN`s, so every cross-database rule lives in application code.
- **Verified:** 343 tests across 68 files run against real copies of all five databases, in CI on a self-hosted runner (since archived, see [`ws2-infra-homelab`](https://github.com/tttaufiqqq/ws2-infra-homelab)).

## 1. What this project is

- Picture a shelter that needs five different jobs done at once. This app does all five:
  - Someone logs a stray sighting off a phone in a car park.
  - A caretaker checks a rescue in.
  - A vet attaches a vaccination record.
  - An admin checks whether adoption revenue is trending up.
  - An adopter books a Saturday visit and pays online.
- Because it started life as a five-person team project, each of those jobs also owns its
  **own database**, on its own engine, on its own machine (now a personal homelab, not five
  people's laptops; see
  [`docs/01-architecture-migration.md`](docs/01-architecture-migration.md#origin-from-a-five-person-team-project-to-a-solo-homelab-rebuild)
  for how that happened).
- That's the part that makes this more than a CRUD app: **five real databases across three
  engines** (PostgreSQL, MySQL, MariaDB), talking to each other only through the application
  layer, connected over a private Tailscale mesh with no database port ever touching the public
  internet.
- There's no `JOIN` that can span two of them: every cross-database relationship, every
  rollback, every "is the other database even reachable right now" check is something this
  codebase has to handle itself.
- The full topology, the reasoning behind it, and exactly how cross-database writes stay
  consistent are written up in [`docs/03-db-architecture.md`](docs/03-db-architecture.md),
  [`docs/04-foreign-keys.md`](docs/04-foreign-keys.md), and
  [`docs/05-cross-db-queries.md`](docs/05-cross-db-queries.md); this README sticks to the tour.
- Built as an academic project for BITU3923 Workshop II at Universiti Teknikal Malaysia Melaka
  (UTeM); the goal was to demonstrate enterprise-shaped distributed-systems problems on a
  five-person homelab budget, not to shortcut them with a single convenient database.

> [!NOTE]
> **A note on "production":**
> - This project is deployed and hardened the way a real system would be, but the goal is to
>   show that engineering work to others, not to serve real users.
> - There's no real user base and no real data at stake.
> - The payment gateway (ToyyibPay) is deliberately kept on its sandbox permanently rather than
>   ever switching to live payments.
> - See [`docs/09-production-hardening.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/09-production-hardening.md) for the full scope
>   note.

## 2. Architecture

The system is described by two diagrams: first the business process the application supports, then the infrastructure it runs on.

<img src="docs/images/stray-animal-system-flow.png" alt="Swimlane process flow across Public User, Admin, Caretaker and Adopter: a stray report is reviewed, a caretaker rescues the animal, it is opened for adoption, and an adopter books, meets and pays" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Process flow: a public user reports a stray, an admin validates it and assigns a caretaker, the caretaker rescues the animal, and a public user books a visit and pays the adoption fee, which changes their role to Adopter.*

<img src="docs/images/database-architecture.jpeg" alt="Distributed Database Architecture: Tailscale VPN mesh connecting app-server to 4 database VMs" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Database architecture: one Linux app server (nginx + Laravel) reaches five databases over a Tailscale WireGuard mesh. Each database host's firewall accepts DB traffic only from the app server's Tailscale IP, and only ports 80 and 443 face the public internet.*

## 3. Limitations

- **The original databases are gone.** The app was built against five databases on a private Tailscale network, which has been taken down ([`ws2-infra-homelab`](https://github.com/tttaufiqqq/ws2-infra-homelab)). To run it now, point the five connections in `.env` at your own databases.
- **No cross-database integrity from the database engine.** Referential integrity across connections is enforced in application code ([`docs/04-foreign-keys.md`](docs/04-foreign-keys.md)).
- **Sandbox payments only.** ToyyibPay is never switched to live.
- **Not a high-availability design.** It ran on a single personal Proxmox node, which has since been retired.
- **Cost:** there was no cloud bill; it ran on existing homelab hardware.

## 4. Heterogeneous distributed database architecture

- Five Laravel connections, three engines, four physical machines, one rule that shapes
  everything else: **no foreign key can cross a connection**.
- A MariaDB server has no way to verify that an `animalID` column points at a real row in a
  MySQL table on a different machine, so every cross-database reference is validated in
  application code instead of by the database engine.
- All five connections run over a Tailscale WireGuard mesh: no database port is ever exposed to
  the public internet, and each VM's firewall accepts DB traffic only from the app-server's
  Tailscale IP.

| Connection | Module | Engine | Key tables |
|---|---|---|---|
| `users` | User Management | PostgreSQL 16 | users, roles, adopter_profiles, audit_log |
| `reporting` | Stray Reporting | MariaDB 10.11 | reports, rescues, images |
| `animals` | Animal & Medical | MySQL 9.5 | animals, medical_records, vaccinations, clinics, vets |
| `shelter` | Shelter Management | MySQL 9.5 | slots, sections, inventory, categories |
| `booking` | Booking & Adoption | MariaDB 10.11 | bookings, adoptions, transactions, visit_lists |

### 4.1 Why MariaDB for Booking & Adoption?


- It wasn't the first choice; the module was originally designed for SQL Server.
- It moved to MariaDB 10.11 because the whole stack runs on a homelab Proxmox cluster with
  limited RAM, and SQL Server's ~1GB idle footprint was too much to ask alongside three other
  VMs.
- MariaDB idles under 100MB and still offers everything the booking module actually needs:
  stored procedures, triggers, real transactions. That kept the "three different engines"
  constraint genuine rather than becoming an SQL-Server-everywhere shortcut.
- The full migration story (and why SSH tunnels were replaced with Tailscale along the way) is
  in [`docs/01-architecture-migration.md`](docs/01-architecture-migration.md).

### 4.2 Further reading

- For everything else about this architecture (the exact table ownership per connection, the
  cross-database query patterns the app relies on instead of `JOIN`, how referential integrity
  is enforced without real foreign keys, and the server hardening that keeps four independent
  machines surviving reboots unattended), see:

- [`docs/03-db-architecture.md`](docs/03-db-architecture.md): full topology, connection map, table ownership
- [`docs/04-foreign-keys.md`](docs/04-foreign-keys.md): native vs. logical foreign keys, where each is enforced
- [`docs/05-cross-db-queries.md`](docs/05-cross-db-queries.md): the query patterns that replace cross-DB `JOIN`
- [`docs/02-hardening.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/02-hardening.md): firewalls, systemd auto-start, defence-in-depth per machine
- [`docs/09-production-hardening.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/09-production-hardening.md): deploy safety, TLS, and
  everything else that turned this from "deployable" into production-grade
- [`docs/10-backups.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/10-backups.md): coordinated cross-database backups, integrity
  verification, retention, and the restore runbook
- [`docs/11-ci.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/11-ci.md): the self-hosted GitHub Actions runner and why it was self-hosted
  (archived in the infra repo)
- [`docs/12-cd.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/12-cd.md): the automatic deploy-on-green design (archived in the infra repo)
- [`docs/13-report-upload-413.md`](docs/13-report-upload-413.md): report submission stuck on
  "Submitting Report..." forever; nginx's default 1MB body limit (never raised to match the form's
  own 5-image/5MB validation rule) was silently 413'ing uploads instantly, the frontend just never
  showed the error
- `CLAUDE.md`: live server IPs, admin credentials, and the pre-migration checklist for provisioning
  the `workshop_2_prod`/`workshop_2_dev` databases/users on all 5 DB servers (3 engine types: MySQL,
  MariaDB, PostgreSQL)

## 5. Modules

- Each module below owns one database connection and one corner of the shelter's workflow. For the page-by-page journey through any of them, see its flow doc under [`docs/flows/`](docs/flows/), which also includes an activity diagram and a use-case diagram.

### 5.1 User Management (PostgreSQL)

- Everyone starts here: registration, login, password resets, and the role a user carries
  (Admin, Caretaker, or ordinary User) through Spatie's permission package.
- Adopters also keep a matching profile (housing type, energy tolerance, whether there are kids
  at home) that feeds straight into the adoption-matching algorithm in the Animals module.
- Admins can suspend or lock an account, force a password reset, and audit every sensitive
  action from a dashboard.
- → [`docs/flows/auth/flow.md`](docs/flows/auth/flow.md) ·
  [`docs/flows/users-admin/flow.md`](docs/flows/users-admin/flow.md)

### 5.2 Stray Reporting & Rescue Management (MariaDB)

- The public-facing entry point: anyone can drop a pin on a map and submit a stray sighting with
  photos, no account required.
- From there it's a handoff chain: a report becomes a rescue once a caretaker is assigned, the
  caretaker moves it through In Progress/Success/Failed, and completing a rescue creates the
  actual animal record(s) that then belong to the Animals module.
- → [`docs/flows/reporting/flow.md`](docs/flows/reporting/flow.md)

### 5.3 Animal & Medical Management (MySQL)

- The system of record for every animal: species, breed, medical history, vaccination schedule,
  which clinic and vet looked after them, and which shelter slot they occupy.
- This is also where the adoption-matching algorithm lives: scoring every available animal
  against an adopter's stated preferences (species, energy level, housing, size,
  kids-and-other-pets compatibility) and caching the result.
- → [`docs/flows/animals/flow.md`](docs/flows/animals/flow.md)

### 5.4 Shelter Management (MySQL)

- The physical side of the operation: sections, the individual slots animals actually occupy,
  and the inventory of food, medicine, and supplies that keeps the place running.
- A slot's status isn't something staff sets by hand day-to-day; it recomputes automatically
  from how many animals are currently assigned to it versus its capacity.
- → [`docs/flows/shelter/flow.md`](docs/flows/shelter/flow.md)

### 5.5 Booking & Adoption Management (MariaDB)

- Where the story ends, happily: an adopter builds a visit list, books an appointment, walks
  through a 3-step confirmation modal with a live fee breakdown, and pays through ToyyibPay.
- The payment callback has to survive duplicate webhook deliveries, browser-back races, and a
  gateway that might disagree with what the browser is claiming.
- If any step of "mark the booking complete, adopt the animal, free up the slot, record the
  transaction" fails partway through, all of it rolls back together rather than leaving an
  animal adopted with no payment on file.
- → [`docs/flows/booking-adoption/flow.md`](docs/flows/booking-adoption/flow.md)

### 5.6 Admin Dashboard & Notifications

- Sitting across all of the above: a Livewire-powered dashboard with booking trends, revenue by
  species, and audit summaries, plus a notification bell that merges bookings, rescues,
  transactions, and adoptions into one feed.
- Both are built to degrade gracefully: if one of the five databases is unreachable, the
  dashboard shows a warning banner and zeroed metrics for that slice instead of a 500 page.
- → [`docs/flows/dashboard-notifications/flow.md`](docs/flows/dashboard-notifications/flow.md)

<img src="docs/images/erd.png" alt="ERD Diagram" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Entity relationship diagram across the five connections.*

## 6. Testing

- This isn't a demo dressed up as a distributed system. There are **343 tests across 68 files**,
  every one of them running against real copies of all five databases (not mocks, not SQLite
  standing in), because a distributed-DB bug almost never shows up until a query actually
  crosses a connection boundary.
- Building that suite surfaced real, previously-unknown bugs: registration was completely broken
  at one point, password reset silently never sent an email, and a payment flow once trusted a
  client-supplied fee amount.
- The full breakdown (what's covered module by module, why each layer of testing exists, and the
  complete list of bugs the suite caught) is in [`docs/08-testing.md`](docs/08-testing.md).
- The suite runs in CI on a self-hosted GitHub Actions runner (needed to reach the
  Tailscale-only DB servers); see [`docs/11-ci.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/11-ci.md) in the infra repo.

## 7. Infrastructure from scratch

- This repo is application code only. Everything that provisions and runs the environment
  (Terraform, Ansible, the k3s/ArgoCD manifests and the drift check) lives in
  [`ws2-infra-homelab`](https://github.com/tttaufiqqq/ws2-infra-homelab).
- Its [`docs/07-terraform.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/07-terraform.md)
  and [`docs/06-ansible.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/06-ansible.md)
  hold the full walkthrough; this README won't duplicate it.
- That infrastructure has since been taken down, so that repo is now a documentation archive.
  The Dockerfile, compose file and CI workflow moved there too, so this repo holds application code
  only.

- That Proxmox node is a shared personal homelab, not infrastructure dedicated to this project
  alone; see [taufiq's homelab repo](https://github.com/tttaufiqqq/oracle-db-linux-proxmox) for
  the full VM/CT inventory, the other database engines and services it also runs, and how the
  Tailscale mesh and DNS layer these VMs sit on were built.

## 8. Running it locally

- The original homelab databases have been taken down, so you need five databases of your own: one
  PostgreSQL (`users`), two MySQL (`shelter`, `animals`) and two MariaDB (`reporting`, `booking`).
  Other engines won't do, because the booking module uses MariaDB stored procedures and triggers.
- **Prerequisites**: PHP 8.3+, Composer, Node.js & npm, Git, and those five databases.

```bash
# 1. Clone and install
git clone <repository-url>
cd Animal-Shelter-Workshop
composer setup          # composer install + .env + app key + built assets

# 2. Fill in the 5 database connections in .env (see .env.example for all fields)

# 3. Migrate + seed all 5 databases at once
php artisan db:fresh-all --seed
# (composer fresh is a shortcut for the same thing)

# 4. Start everything (server, queue worker, log viewer, and Vite) together
composer dev
```

- Then open `http://localhost:8000`.
- If it's your first time touching this codebase, one command is worth knowing before you run
  anything else:

> **Never use `migrate:fresh` here.**
> - Laravel's built-in version only drops tables on the *default* connection; with five named
>   connections and none of them default, it silently does nothing useful.
> - `php artisan db:fresh-all` is the custom command that actually wipes and rebuilds all five.

### 8.1 Try it out without creating an account

Every seeded account below uses the password `password`:

| Role | Email | What you can do with it |
|------|-------|--------------------------|
| Admin | admin1@gmail.com / admin2@gmail.com | Full system access, dashboard, audit log |
| Caretaker | caretaker1@gmail.com / caretaker2@gmail.com | Rescue operations, animal medical records |
| Public User | taufiq@ · shafiqah@ · atiqah@ · danish@ · eilya@gmail.com | Submit reports, book adoptions |

### 8.2 Everyday commands

```bash
# Database
php artisan db:fresh-all --seed     # wipe + reseed all 5 databases (see warning above)
php artisan migrate                 # apply new migrations only

# Development server (all services at once)
composer dev

# Tests: see docs/08-testing.md for what each layer actually proves
composer test
php artisan test --filter=TestName

# Code style
./vendor/bin/pint
```

## 9. Tech stack

| Layer                   | Technology                                |
|-------------------------|-------------------------------------------|
| **Backend Framework**   | Laravel 11 (PHP 8.3+)                     |
| **Frontend**            | Blade Templates + Tailwind CSS + Alpine.js|
| **Interactive Components** | Livewire 3.6                           |
| **Databases**           | PostgreSQL 16 + MySQL 9.5 + MariaDB 10.11 |
| **VPN / Networking**    | Tailscale (WireGuard mesh)                |
| **Authentication**      | Laravel Breeze                            |
| **Authorization**       | Spatie Laravel Permission                 |
| **Payment Gateway**     | ToyyibPay Integration                     |
| **Maps & Geolocation**  | Leaflet.js with clustering                |
| **Testing**             | Pest PHP 4 + Playwright (real distributed DBs, not mocks; see [`docs/08-testing.md`](docs/08-testing.md)) |
| **CI/CD**               | GitHub Actions, self-hosted homelab runner: archived with the infra repo: [`docs/11-ci.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/11-ci.md), [`docs/12-cd.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/12-cd.md) |
| **Code Quality**        | Laravel Pint (PHP CS Fixer)               |
| **Infrastructure**      | Terraform + Ansible ([`docs/07-terraform.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/07-terraform.md), [`docs/06-ansible.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/06-ansible.md)) |

## 10. Repository layout

```
Animal-Shelter-Workshop/
├── app/
│   ├── Http/Controllers/         # AnimalManagement, BookingAdoption, StrayReporting, ShelterManagement...
│   ├── Models/                   # every model declares an explicit $connection; see docs/03-db-architecture.md
│   ├── Services/                 # DatabaseConnectionChecker and friends
│   └── Livewire/                 # Dashboard, Notifications, ReportsTable, UserReportsTracker
├── database/
│   ├── migrations/               # one set per connection, all run together via db:fresh-all
│   └── seeders/
├── docs/
│   ├── flows/{module}/           # page flow + activity diagram + use-case diagram, per module
│   ├── images/                   # architecture, process-flow and ERD diagrams
│   ├── 03-db-architecture.md     # the full distributed-DB picture
│   ├── 08-testing.md             # what's tested and why
│   └── ...                       # numbered docs 01-13; see docs/README.md
├── tests/                        # Unit, Feature, Procedures, Browser; see docs/08-testing.md
├── routes/
│   ├── web.php
│   └── partials/                 # one route file per module
├── CLAUDE.md                     # local-only dev notes (gitignored, not in the repo)
└── README.md                     # this file
```

## 11. Security

- CSRF protection on every form
- SQL injection prevention via Eloquent's parameter binding
- XSS protection through Blade's automatic escaping
- Role-based access control
- Bcrypt password hashing
- Secure gateway integration for payments
- None of the database ports are reachable from outside the Tailscale mesh in the first place;
  see [`docs/02-hardening.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/02-hardening.md) for exactly how each of the four machines is
  locked down and kept running unattended
- [`docs/09-production-hardening.md`](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/09-production-hardening.md) covers how the app itself
  is served over HTTPS with a real certificate, secure cookies, and HSTS

## 12. What makes this one worth a second look

1. **Five databases, three engines, one application layer holding it all together**: with no
   cross-database foreign key to lean on.
2. **Graceful degradation that's actually tested, not just hoped for**: the app keeps serving
   readable pages when a database goes offline, and the test suite proves it (see
   [`docs/08-testing.md`](docs/08-testing.md)).
3. **A payment flow that doesn't trust the client**: the adoption fee is always recomputed
   server-side, and the ToyyibPay gateway's own status is cross-checked, not just assumed.
4. **343 tests against real infrastructure**, not a simplified local stand-in; see
   [`docs/08-testing.md`](docs/08-testing.md) for the bugs that testing actually caught.
5. **Real infrastructure-as-code**, not a README describing steps someone did by hand once;
   Terraform + Ansible can rebuild all four machines from nothing.

## 13. Docs index

Start with the [docs index](docs/README.md), which lists every document in reading order.

## 14. License and team

This project is developed for academic purposes as part of BITU3923 Workshop II at UTeM.

| Member | Module | Database Engine |
|--------|--------|----------------|
| **Taufiq** | User Management | PostgreSQL 16 |
| **Eilya** | Stray Reporting | MariaDB 10.11 |
| **Shafiqah** | Animal Management | MySQL 9.5 |
| **Atiqah** | Shelter Management | MySQL 9.5 |
| **Danish** | Booking & Adoption | MariaDB 10.11 |

**Supervisor:** Ts. Fathin Nabilla

For issues or questions, contact the development team, or start with [`docs/08-testing.md`](docs/08-testing.md), [`docs/flows/`](docs/flows/) and `CLAUDE.md`.

---

<p align="center">Made with ❤️ for Animal Welfare | UTeM BITU3923 Workshop II</p>

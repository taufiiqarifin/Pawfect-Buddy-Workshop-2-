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
- **The hard part:** five databases across three engines (PostgreSQL, MySQL, MariaDB) with no cross-database foreign keys or `JOIN`s, so every cross-database rule lives in application code.
- **Verified:** 343 tests across 68 files run against real copies of all five databases, not mocks.

## 1. What this project is

- Picture a shelter that needs five different jobs done at once. This app does all five:
  - Someone logs a stray sighting off a phone in a car park.
  - A caretaker checks a rescue in.
  - A vet attaches a vaccination record.
  - An admin checks whether adoption revenue is trending up.
  - An adopter books a Saturday visit and pays online.
- Because it started life as a five-person team project, each of those jobs also owns its
  **own database**, on its own engine (see
  [`docs/01-architecture-migration.md`](docs/01-architecture-migration.md#origin-from-a-five-person-team-project-to-a-solo-homelab-rebuild)
  for how that happened).
- That's the part that makes this more than a CRUD app: **five databases across three engines**
  (PostgreSQL, MySQL, MariaDB), talking to each other only through the application layer.
- No `JOIN` can span two of them, so every cross-database relationship, rollback and
  "is the other database reachable" check is handled by this codebase itself.
- The topology, the reasoning behind it, and how cross-database writes stay consistent are in
  [`docs/03-db-architecture.md`](docs/03-db-architecture.md),
  [`docs/04-foreign-keys.md`](docs/04-foreign-keys.md), and
  [`docs/05-cross-db-queries.md`](docs/05-cross-db-queries.md); this README sticks to the tour. All docs are listed in [`docs/README.md`](docs/README.md).

> [!NOTE]
> - There's no real user base and no real data at stake.
> - The payment gateway (ToyyibPay) is deliberately kept on its sandbox permanently.

## 2. Architecture

<img src="docs/images/stray-animal-system-flow.png" alt="Swimlane process flow across Public User, Admin, Caretaker and Adopter: a stray report is reviewed, a caretaker rescues the animal, it is opened for adoption, and an adopter books, meets and pays" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Process flow: a public user reports a stray, an admin validates it and assigns a caretaker, the caretaker rescues the animal, and a public user books a visit and pays the adoption fee, which changes their role to Adopter.*

<img src="docs/images/erd.png" alt="ERD Diagram" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Entity relationship diagram across the five connections.*

<img src="docs/images/database-architecture.jpeg" alt="Distributed database architecture: a Tailscale VPN mesh connecting one Linux app server (nginx and Laravel) to the five module databases, each behind its own firewall" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Original database architecture, shown for a general idea of the layout (host details are out of date): one app server reaches the five databases over a private mesh. The infrastructure itself is not in this repository; see [Infrastructure](#7-infrastructure).*

## 3. Limitations

- **No cross-database integrity from the database engine.** Referential integrity across connections is enforced in application code ([`docs/04-foreign-keys.md`](docs/04-foreign-keys.md)).
- **You supply the databases.** The original ones have been taken down, so running it needs five of your own ([Running it locally](#8-running-it-locally)), with MariaDB for `booking` (it uses stored procedures and triggers).
- **Sandbox payments only.** ToyyibPay is never switched to live.

## 4. Heterogeneous distributed database architecture

- Five connections, three engines, and **no foreign key can cross a connection**. So rules like "a
  booking must reference a real animal" are enforced in application code: validated before each
  write, guarded on delete and audited nightly. Commits across databases are sequential, so a
  failure between them can leave partial state.

| Connection | Module | Engine | Key tables |
|---|---|---|---|
| `users` | User Management | PostgreSQL 16 | users, roles, adopter_profiles, audit_log |
| `reporting` | Stray Reporting | MariaDB 10.11 | reports, rescues, images |
| `animals` | Animal & Medical | MySQL 9.5 | animals, medical_records, vaccinations, clinics, vets |
| `shelter` | Shelter Management | MySQL 9.5 | slots, sections, inventory, categories |
| `booking` | Booking & Adoption | MariaDB 10.11 | bookings, adoptions, transactions, visit_lists |

### Why MariaDB for Booking & Adoption?

- It wasn't the first choice; the module was originally designed for SQL Server.
- It moved to MariaDB 10.11 because SQL Server's ~1GB idle footprint was too much on a small
  budget. MariaDB idles under 100MB and still offers stored procedures, triggers and real
  transactions, which kept the "three different engines" constraint genuine. The full story is in
  [`docs/01-architecture-migration.md`](docs/01-architecture-migration.md).

## 5. Modules

Each module owns one database connection and one corner of the shelter's workflow.
[`docs/modules.md`](docs/modules.md) describes all six, and each links to its page-by-page flow under
[`docs/flows/`](docs/flows/), with an activity diagram and a use-case diagram.

| Module | Database | What it does |
|---|---|---|
| User Management | PostgreSQL | Registration, login, roles (Admin, Caretaker, User), adopter profiles, audit log |
| Stray Reporting & Rescue | MariaDB | Public stray reports with photos, then rescue assignment and status |
| Animal & Medical | MySQL | Animal records, medical and vaccination history, adoption matching |
| Shelter Management | MySQL | Sections, slots with automatic status, inventory |
| Booking & Adoption | MariaDB | Visit lists, bookings, ToyyibPay payment, transactional adoption |
| Dashboard & Notifications | all five | Livewire dashboard and one merged notification feed, degrading gracefully |

## 6. Testing

- There are **343 tests across 68 files**, every one running against real copies of all five
  databases (not mocks, not SQLite), because a distributed-DB bug almost never shows up until a
  query actually crosses a connection boundary.
- Building that suite surfaced real, previously-unknown bugs: registration was completely broken
  at one point, password reset silently never sent an email, and a payment flow once trusted a
  client-supplied fee amount.
- What's covered, why each layer exists, and every bug caught: [`docs/08-testing.md`](docs/08-testing.md).

## 7. Infrastructure

This repository is application code only. The infrastructure that ran it lives in
[`ws2-infra-homelab`](https://github.com/tttaufiqqq/ws2-infra-homelab), a documentation archive:

- Terraform, Ansible, the k3s/ArgoCD manifests, and the [container build](https://github.com/tttaufiqqq/ws2-infra-homelab/tree/main/app-build)
- [CI](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/11-ci.md) and [CD](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/12-cd.md), [backups](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/10-backups.md)
- [Architecture](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/architecture.md) and [implementation log](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/implementation-log.md)

## 8. Running it locally

The original databases have been taken down, so you need five of your own: one PostgreSQL (`users`),
two MySQL (`shelter`, `animals`) and two MariaDB (`reporting`, `booking`).

```bash
composer setup                       # install, .env, app key, built assets
# fill in the 5 database connections in .env (see .env.example)
php artisan db:fresh-all --seed      # migrate + seed all 5 databases (never use migrate:fresh here)
composer dev                         # server, queue worker, logs and Vite; open http://localhost:8000
```

Seeded accounts, everyday commands and the repository layout are in
[`docs/getting-started.md`](docs/getting-started.md).

## 9. Tech stack

| Layer                   | Technology                                |
|-------------------------|-------------------------------------------|
| **Backend Framework**   | Laravel 11 (PHP 8.3+)                     |
| **Frontend**            | Blade Templates + Tailwind CSS + Alpine.js|
| **Interactive Components** | Livewire 3.6                           |
| **Databases**           | PostgreSQL 16 + MySQL 9.5 + MariaDB 10.11 |
| **Authentication**      | Laravel Breeze                            |
| **Authorization**       | Spatie Laravel Permission                 |
| **Payment Gateway**     | ToyyibPay Integration                     |
| **Maps & Geolocation**  | Leaflet.js with clustering                |
| **Testing**             | Pest PHP 4 + Playwright (real databases, not mocks; see [`docs/08-testing.md`](docs/08-testing.md)) |
| **Code Quality**        | Laravel Pint (PHP CS Fixer)               |

## 10. Security

- CSRF protection on every form, SQL injection prevention via Eloquent's parameter binding,
  XSS protection through Blade's automatic escaping, role-based access control, bcrypt password
  hashing, and a secure payment gateway integration
- Server hardening, HTTPS and secrets handling are infrastructure concerns; see
  [Hardening](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/02-hardening.md) and
  [Production hardening](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/09-production-hardening.md)

## 11. What makes this one worth a second look

1. **Five databases, three engines, one application layer holding it all together**: with no
   cross-database foreign key to lean on.
2. **Graceful degradation that's actually tested, not just hoped for**: the app keeps serving
   readable pages when a database goes offline, and the test suite proves it (see
   [`docs/08-testing.md`](docs/08-testing.md)).
3. **A payment flow that doesn't trust the client**: the adoption fee is always recomputed
   server-side, and the ToyyibPay gateway's own status is cross-checked, not just assumed.

## 12. License and team

This project is developed for academic purposes as part of BITU3923 Workshop II at UTeM.

| Member | Module | Database Engine |
|--------|--------|----------------|
| **Taufiq** | User Management | PostgreSQL 16 |
| **Eilya** | Stray Reporting | MariaDB 10.11 |
| **Shafiqah** | Animal Management | MySQL 9.5 |
| **Atiqah** | Shelter Management | MySQL 9.5 |
| **Danish** | Booking & Adoption | MariaDB 10.11 |

**Supervisor:** Ts. Fathin Nabilla

For issues or questions, contact the development team, or start with [`docs/08-testing.md`](docs/08-testing.md) and [`docs/flows/`](docs/flows/).

---

<p align="center">Made with ❤️ for Animal Welfare | UTeM BITU3923 Workshop II</p>

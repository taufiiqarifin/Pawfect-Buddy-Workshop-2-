# Getting started

How to run the app locally and where things live. Back to the [README](../README.md).

## 1. Running it locally

- The original databases have been taken down, so you need five of your own: one PostgreSQL
  (`users`), two MySQL (`shelter`, `animals`) and two MariaDB (`reporting`, `booking`).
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

> **Never use `migrate:fresh` here.**
> - Laravel's built-in version only drops tables on the *default* connection; with five named
>   connections and none of them default, it silently does nothing useful.
> - `php artisan db:fresh-all` is the custom command that actually wipes and rebuilds all five.

### 1.1 Try it out without creating an account

Every seeded account below uses the password `password`:

| Role | Email | What you can do with it |
|------|-------|--------------------------|
| Admin | admin1@gmail.com / admin2@gmail.com | Full system access, dashboard, audit log |
| Caretaker | caretaker1@gmail.com / caretaker2@gmail.com | Rescue operations, animal medical records |
| Public User | taufiq@ · shafiqah@ · atiqah@ · danish@ · eilya@gmail.com | Submit reports, book adoptions |

### 1.2 Everyday commands

```bash
php artisan db:fresh-all --seed     # wipe + reseed all 5 databases (see warning above)
php artisan migrate                 # apply new migrations only
composer dev                        # development server (all services at once)
composer test                       # tests; see 08-testing.md for what each layer proves
php artisan test --filter=TestName
./vendor/bin/pint                   # code style
```

## 2. Repository layout

```
Animal-Shelter-Workshop/
├── app/
│   ├── Http/Controllers/         # AnimalManagement, BookingAdoption, StrayReporting, ShelterManagement...
│   ├── Models/                   # every model declares an explicit $connection; see 03-db-architecture.md
│   ├── Services/                 # DatabaseConnectionChecker and friends
│   └── Livewire/                 # Dashboard, Notifications, ReportsTable, UserReportsTracker
├── database/
│   ├── migrations/               # one set per connection, all run together via db:fresh-all
│   └── seeders/
├── docs/                         # architecture, testing, module write-ups; see README.md
├── tests/                        # Unit, Feature, Procedures, Browser; see 08-testing.md
├── routes/
│   ├── web.php
│   └── partials/                 # one route file per module
└── README.md                     # this file
```

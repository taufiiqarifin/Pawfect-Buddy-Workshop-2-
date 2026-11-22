# Modules

- Each module below owns one database connection and one corner of the shelter's workflow. For the page-by-page journey through any of them, see its flow doc under [`flows/`](flows/), which also includes an activity diagram and a use-case diagram.

## 1. User Management (PostgreSQL)

- Everyone starts here: registration, login, password resets, and the role a user carries
  (Admin, Caretaker, or ordinary User) through Spatie's permission package.
- Adopters also keep a matching profile (housing type, energy tolerance, whether there are kids
  at home) that feeds straight into the adoption-matching algorithm in the Animals module.
- Admins can suspend or lock an account, force a password reset, and audit every sensitive
  action from a dashboard.
- → [`flows/auth/flow.md`](flows/auth/flow.md) ·
  [`flows/users-admin/flow.md`](flows/users-admin/flow.md)

## 2. Stray Reporting & Rescue Management (MariaDB)

- The public-facing entry point: anyone can drop a pin on a map and submit a stray sighting with
  photos, no account required.
- From there it's a handoff chain: a report becomes a rescue once a caretaker is assigned, the
  caretaker moves it through In Progress/Success/Failed, and completing a rescue creates the
  actual animal record(s) that then belong to the Animals module.
- → [`flows/reporting/flow.md`](flows/reporting/flow.md)

## 3. Animal & Medical Management (MySQL)

- The system of record for every animal: species, breed, medical history, vaccination schedule,
  which clinic and vet looked after them, and which shelter slot they occupy.
- This is also where the adoption-matching algorithm lives: scoring every available animal
  against an adopter's stated preferences (species, energy level, housing, size,
  kids-and-other-pets compatibility) and caching the result.
- → [`flows/animals/flow.md`](flows/animals/flow.md)

## 4. Shelter Management (MySQL)

- The physical side of the operation: sections, the individual slots animals actually occupy,
  and the inventory of food, medicine, and supplies that keeps the place running.
- A slot's status isn't something staff sets by hand day-to-day; it recomputes automatically
  from how many animals are currently assigned to it versus its capacity.
- → [`flows/shelter/flow.md`](flows/shelter/flow.md)

## 5. Booking & Adoption Management (MariaDB)

- Where the story ends, happily: an adopter builds a visit list, books an appointment, walks
  through a 3-step confirmation modal with a live fee breakdown, and pays through ToyyibPay.
- The payment callback has to survive duplicate webhook deliveries, browser-back races, and a
  gateway that might disagree with what the browser is claiming.
- If any step of "mark the booking complete, adopt the animal, free up the slot, record the
  transaction" fails partway through, all of it rolls back together rather than leaving an
  animal adopted with no payment on file.
- → [`flows/booking-adoption/flow.md`](flows/booking-adoption/flow.md)

## 6. Admin Dashboard & Notifications

- Sitting across all of the above: a Livewire-powered dashboard with booking trends, revenue by
  species, and audit summaries, plus a notification bell that merges bookings, rescues,
  transactions, and adoptions into one feed.
- Both are built to degrade gracefully: if one of the five databases is unreachable, the
  dashboard shows a warning banner and zeroed metrics for that slice instead of a 500 page.
- → [`flows/dashboard-notifications/flow.md`](flows/dashboard-notifications/flow.md)

<img src="images/erd.png" alt="ERD Diagram" style="border: 1px solid #d0d7de; border-radius: 6px;">
*Entity relationship diagram across the five connections.*

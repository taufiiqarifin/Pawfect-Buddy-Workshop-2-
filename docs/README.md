# Docs index

This repository documents the application. Read these in order.

1. [Architecture migration](01-architecture-migration.md): how the project went from a five-person team setup to a solo rebuild, and why SSH tunnels were replaced with Tailscale. Read this first for the history.
2. [Database architecture](03-db-architecture.md): the full topology, connection map and table ownership across the five databases.
3. [Foreign keys](04-foreign-keys.md): native versus logical foreign keys, and where each is enforced.
4. [Cross-database queries](05-cross-db-queries.md): the query patterns that replace cross-database `JOIN`s.
5. [Testing](08-testing.md): what the 343 tests cover, why each layer exists, and the bugs they found.
6. [Modules](modules.md): what each of the six modules does, with links to its flow.
7. [Getting started](getting-started.md): running it locally, seeded accounts, everyday commands and the repository layout.

Page-by-page module journeys, with an activity diagram and a use-case diagram each, are under [`flows/`](flows/): [auth](flows/auth/flow.md), [users and admin](flows/users-admin/flow.md), [reporting](flows/reporting/flow.md), [animals](flows/animals/flow.md), [shelter](flows/shelter/flow.md), [booking and adoption](flows/booking-adoption/flow.md), and [dashboard and notifications](flows/dashboard-notifications/flow.md).

Diagrams used across the docs live in [`images/`](images/).

## Infrastructure docs

Servers, network, hardening, backups, CI/CD and the container build are documented in
[`ws2-infra-homelab`](https://github.com/tttaufiqqq/ws2-infra-homelab), starting from its
[docs index](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/README.md).

Start at the [repository README](../README.md) if you haven't already.

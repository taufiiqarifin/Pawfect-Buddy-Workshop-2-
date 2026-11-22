# Docs index

Read these in order.

1. [Architecture migration](01-architecture-migration.md): how the project went from a five-person team setup to a solo homelab rebuild, and why SSH tunnels were replaced with Tailscale. Read this first for the history behind the design.
2. [Hardening](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/02-hardening.md): firewalls, systemd auto-start and defence-in-depth for each machine.
3. [Database architecture](03-db-architecture.md): the full topology, connection map and table ownership across the five databases.
4. [Foreign keys](04-foreign-keys.md): native versus logical foreign keys, and where each is enforced.
5. [Cross-database queries](05-cross-db-queries.md): the query patterns that replace cross-database `JOIN`s.
6. [Ansible](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/06-ansible.md): configuring the database engines, app server and firewall rules.
7. [Terraform](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/07-terraform.md): provisioning the VMs and containers on Proxmox.
8. [Testing](08-testing.md): what the 343 tests cover, why each layer exists, and the bugs they found.
9. [Production hardening](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/09-production-hardening.md): deploy safety, TLS and the rest of what made it production-grade.
10. [Backups](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/10-backups.md): coordinated cross-database backups, integrity verification, retention and the restore runbook.
11. [CI](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/11-ci.md): the self-hosted GitHub Actions runner and why it is self-hosted.
12. [CD](https://github.com/tttaufiqqq/ws2-infra-homelab/blob/main/docs/12-cd.md): automatic deploy on green tests, path-based routing and automatic rollback (archived).
13. [Report upload 413](13-report-upload-413.md): a troubleshooting write-up of report submissions hanging on nginx's default body limit.

Page-by-page module journeys, with an activity diagram and a use-case diagram each, are under [`flows/`](flows/): [auth](flows/auth/flow.md), [users and admin](flows/users-admin/flow.md), [reporting](flows/reporting/flow.md), [animals](flows/animals/flow.md), [shelter](flows/shelter/flow.md), [booking and adoption](flows/booking-adoption/flow.md), and [dashboard and notifications](flows/dashboard-notifications/flow.md).

Diagrams used across the docs live in [`images/`](images/).

Start at the [repository README](../README.md) if you haven't already. It covers the same ground at a higher level.

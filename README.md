# Cowboy Property Management

IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

Final project. A dynamic property-management web application built with PHP, PDO, SQLite, HTML, CSS, and Bootstrap 5.3. Property managers track properties, units, renters, leases, payments, and maintenance requests; renters manage their own lease, payments, and maintenance requests.

## Run locally

```bash
php db/init-db.php      # build + seed db/cowboy.db (only needed to reset data)
php -S localhost:8000
```

Open http://localhost:8000/login.php

## Test users

| Username | Password | Role |
|---|---|---|
| `bsmith` | `mysecret` | Admin |
| `pjones` | `acrobat` | Renter (Peter Jones, Liberty Crossing #101) |

All other seeded accounts use password `cowboy2026` (e.g. `jpreston`, `cbradshaw`).

## Security

- Passwords hashed with `password_hash()` / verified with `password_verify()`
- Session check on every page (`requireLogin`), 20-minute idle timeout, `session_regenerate_id` on login
- Logout destroys the session and expires the cookie
- Role management on every page via `requireRole` (Admin vs Renter) with an `unauthorized.php` landing page; renters can only see their own lease, payments, and requests
- All SQL uses PDO prepared statements; all input sanitized (`security/validation.php`); all output escaped with `htmlspecialchars`
- CSRF token on every form

## CRUD use case sets (5 sets x 4 = 20 use cases)

| # | Set | Role | Pages |
|---|---|---|---|
| 1 | Users (user management) | Admin | `user/users.php`, `add-user.php`, `edit-user.php`, `delete-user.php` |
| 2 | Units | Admin | `unit/units.php`, `unit-details.php`, `add-unit.php`, `edit-unit.php`, `delete-unit.php` |
| 3 | Renters | Admin | `renter/renters.php`, `renter-details.php`, `add-renter.php`, `edit-renter.php`, `delete-renter.php` |
| 4 | Leases | Admin | `lease/leases.php`, `lease-details.php`, `add-lease.php`, `edit-lease.php`, `delete-lease.php` |
| 5 | Maintenance requests | Admin + Renter | `maintenance/maintenance.php`, `request-details.php`, `add-maintenance.php`, `edit-maintenance.php`, `delete-maintenance.php` |

## Interactive use cases (connect multiple entities)

1. **Rent payment** (`payment/make-payment.php`, `payment/payments.php`): renter (or admin) pays an unpaid rent month on a lease; touches payments + leases + renters + units + properties and keeps a running balance.
2. **Management reports** (`reports/reports.php` + KPI dashboard `index.php`): monthly rental collection per property, overdue renters with amounts owed, and maintenance status report; all built on multi-table JOINs.

## Database

SQLite file `db/cowboy.db` (7 tables: properties, units, renters, users, leases, payments, maintenance_requests; ~280 seeded rows). Schema in `db/setup-database.sql`, seed/reset script `db/init-db.php`.

## Folders

| Folder | Contents |
|---|---|
| `db/` | `db.php` (PDO connection), `queries.php` (shared JOIN/balance queries), `setup-database.sql`, `init-db.php`, `cowboy.db` |
| `security/` | `auth.php` (sessions, login, CSRF, roles), `validation.php` (sanitization/escaping) |
| `includes/` | Shared `header.php`, role-aware `nav.php`, `footer.php` |
| `user/` | User management CRUD + `profile.php` (own info + change password) |
| `unit/` | Unit CRUD |
| `renter/` | Renter CRUD |
| `lease/` | Lease CRUD |
| `maintenance/` | Maintenance request CRUD (renter-scoped) |
| `payment/` | Payment history + make/record payment |
| `reports/` | Collection, overdue, and maintenance reports |
| `css/` | `styles.css` (custom styles over Bootstrap 5.3 CDN) |
| `docs/` | Use case model, 22 use case documents with activity diagrams, Figma wireframes, final screens, ERD, manual test script. Start at `docs/README.md`; single-file version: `docs/Cowboy-Final-Documentation.pdf` |

Root: `index.php` (role-aware dashboard), `login.php`, `logout.php`, `unauthorized.php`.

Icons are Font Awesome and the font is Inter (Google Fonts), both from CDN.

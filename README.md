# Cowboy Property Management

IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

Final project. A dynamic property-management web application built with PHP, PDO, SQLite, HTML, CSS, and Bootstrap 5.3. Property managers track properties, units, renters, leases, payments, and maintenance requests; renters manage their own lease, payments, and maintenance requests.

## Run locally

```bash
php db/init-db.php                 # build + seed db/cowboy.db (only needed to reset data)
php -S localhost:8000 router.php   # router blocks direct URL access to db/, security/, includes/
```

Open http://localhost:8000/login.php

## Test users

| Username | Password | Role |
|---|---|---|
| `bsmith` | `mysecret` | Admin |
| `pjones` | `acrobat` | Renter (Peter Jones, Liberty Crossing #101) |

All other seeded accounts use password `cowboy2026` (e.g. `jpreston`, `cbradshaw`).

## Security, sessions, and authorization

The browser can send any request; the server decides whether it is allowed. Every protected action follows the Week 8 pattern: verify the password, create a fresh session, store a minimal trusted identity, reload the current user, check role and ownership, end the session cleanly.

- **Authentication** (`login.php`, `security/auth.php`): prepared SELECT by username, Active status required, `password_verify` against a `password_hash` value, one generic failure message. `session_regenerate_id(true)` after login (session fixation control). Session cookie is `httponly` and `samesite=Lax`, `secure` under HTTPS.
- **Session guard** (`requireLogin`): called before any HTML on every protected page. Redirects to login when there is no session, logs out after 1200 seconds (20 minutes) idle, reloads the user row from the database on every request and logs out Inactive accounts, refreshes `last_activity`.
- **Authorization** (`requireRole`): two roles, Admin and Renter. Admin-only pages call `requireRole($user, ['Admin'])` and send other roles to `unauthorized.php`. Shared pages (maintenance, payments) apply an ownership check in the SQL (`WHERE renter_id = ?` from the session) so a renter sees only their own lease, payments, and requests. Hiding a nav link is not a security boundary; the check lives on the page.
- **Logout** (`logout.php`): clears `$_SESSION`, expires the cookie, `session_destroy()`, redirects to login.
- **CSRF**: random token stored in the session, hidden field on every state-changing form, `verifyCsrfToken` with `hash_equals` on POST; failure is a 403 before any write.
- **Week 7 controls kept**: PDO prepared statements at the database boundary, server-side validation (`security/validation.php`), output encoding with `htmlspecialchars` at the HTML boundary, transactions where one action changes more than one table.
- **URL hardening** (`router.php`): the built-in server is started with a router that returns 404 for direct requests to `db/` (including `cowboy.db`), `security/`, `includes/`, and `docs/`, and for any `.db`/`.sql`/`.md` file; it also guards against path traversal. `db/init-db.php` additionally refuses to run outside the command line, so the database cannot be wiped or reseeded from a browser.
- **Numeric input hardening**: money and number fields reject non-finite values (`1e999` casts to Infinity and `is_numeric` accepts it) and absurd amounts, so bypassing the HTML `type="number"` attribute with dev tools cannot store Infinity (displayed as $0) in the database.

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

Three-tier layout from Week 7: the browser (HTML, CSS, Bootstrap) is the presentation tier, PHP with PDO is the application tier, SQLite is the data tier. Each folder has one job (separation of concerns). The final project keeps the Lab 7 layered structure rather than moving to a framework.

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

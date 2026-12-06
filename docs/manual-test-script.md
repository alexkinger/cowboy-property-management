# Manual test script (final project)

Full walkthrough of everything the app should be capable of, in rubric order.
Run locally (`php -S localhost:8000 router.php`) or in a Codespace
(`php -S 0.0.0.0:8000 router.php`, open the forwarded port).
Reset data anytime: stop the server, `php db/init-db.php`.

## Logins

| Username | Password | Role |
|---|---|---|
| `bsmith` | `mysecret` | Admin |
| `pjones` | `acrobat` | Renter (Peter Jones, Liberty Crossing #101) |
| other seeded renters, e.g. `jpreston`, `cbradshaw` | `cowboy2026` | Renter |

## 1. Security (login, sessions, logout)

- [ ] Visit any page (e.g. `/index.php`) logged out -> redirected to `/login.php`
- [ ] Wrong password -> "Invalid username or password" (no hint which part)
- [ ] Log in as `bsmith` -> admin dashboard, header shows "Bob Smith (Admin)"
- [ ] Logout -> "You have been logged out"; Back button + reload cannot re-enter a protected page
- [ ] Idle timeout: 20+ min idle session bounces to login with "session expired" (mention in demo)
- [ ] CSRF: every form has a hidden token; a forged POST without it gets 403 (code walkthrough point)
- [ ] URL hardening (run with `router.php`): `/db/cowboy.db`, `/db/init-db.php`,
      `/security/auth.php`, `/includes/header.php` all return 404
- [ ] `php db/init-db.php` works in the terminal, but requesting it over HTTP
      (even without the router) returns 403 "run this from the command line"
- [ ] Infinity fix: change a money input to type="text" via dev tools (or POST directly),
      enter `1e999` for unit price, bathroom count, or lease rent -> clear validation error,
      nothing stored; same for absurd amounts over $1,000,000

## 2. Authorization (roles)

- [ ] As `pjones`, sidebar shows only Dashboard, My Lease & Payments, Maintenance, My Profile
- [ ] As `pjones`, browse to `/unit/units.php`, `/user/users.php`, `/reports/reports.php` -> Not Authorized page
- [ ] As `pjones`, open someone else's request (`/maintenance/request-details.php?request_id=2`) -> Not Authorized

## 3. CRUD set 1: Users (admin)

- [ ] Create: Users -> Add User. Admin, or Renter linked to a renter without a login. Short/mismatched password -> error
- [ ] Read: list with search + role filter
- [ ] Update: name, email, role, status, optional password reset
- [ ] Delete: works on a test user; deleting your own account or the last active admin -> blocked

## 4. CRUD set 2: Units (admin)

- [ ] Create: Add Unit (property, number, bed/bath, rent, status)
- [ ] Read: searchable list; details show maintenance history + current renter -> lease link
- [ ] Update: edit fields, change status
- [ ] Delete: fresh unit deletes; unit with history (e.g. 101) blocked -> "mark Unavailable instead"

## 5. CRUD set 3: Renters (admin)

- [ ] Create: Add Renter (duplicate email -> error)
- [ ] Read: search + Prospect/Active/Former filter; details show lease history + balance due
- [ ] Update: contact info, status
- [ ] Delete: fresh renter deletes; renter with history (Peter Jones) blocked -> "set status Former"

## 6. CRUD set 4: Leases (admin)

- [ ] Create: New Lease offers only renters without an active lease + non-occupied units.
      Saving Active flips unit -> Occupied, renter -> Active.
      Demo: lease Liberty Crossing #102 to prospect Steve Yardley
- [ ] Read: search + status filter; details show term, deposit, payment history, balance
- [ ] Update: dates/rent; status Ended frees the unit (Vacant)
- [ ] Delete: lease with payments blocked (end instead); fresh no-payment lease deletes + re-vacates unit

## 7. CRUD set 5: Maintenance (admin + renter)

- [ ] Create (renter): as `pjones`, New Request; unit locked to his own; <10 char description -> error
- [ ] Read: admin sees all w/ search + status filter + submitter; renter sees only own
- [ ] Update (admin): status Pending -> In progress -> Completed; completing stamps completion date
- [ ] Delete (admin): delete a duplicate via confirmation page; renters have no edit/delete buttons

## 8. Interactive 1: Rent payments

- [ ] As `pjones`: dashboard + My Lease & Payments show Balance Due $1,150 for the current month (seeded relative to the month `init-db.php` ran)
- [ ] Make a Payment: only unpaid months offered, amount must equal rent; submit -> balance clears,
      payment in history, admin Payments page + reports update
- [ ] Paying the same month twice -> rejected
- [ ] As `bsmith`: Record Payment on any active lease (try overdue Kevin O'Brien / Marcus Lee)

## 9. Interactive 2: Reports + KPI dashboard (admin)

- [ ] Dashboard KPIs are live queries (units, occupancy %, vacant, collected this month,
      overdue count, open requests); adding the step-6 lease changes occupancy
- [ ] Reports: monthly rental collection by property (month picker, expected vs collected, rate, totals)
- [ ] Overdue renters seeded: Carl Bradshaw (2 mo), Marcus Lee (3 mo), Kevin O'Brien (1 mo),
      correct amounts, rows link to renter
- [ ] Maintenance report: counts by status + open items list

## 10. Profile (any role)

- [ ] Update name/email (renter phone syncs to renter record)
- [ ] Change password with current-password check; log out/in with new one
- [ ] Reset the DB afterward so `pjones/acrobat` works for graders

## Database facts (SQL rubric line)

7 tables (properties, units, renters, users, leases, payments, maintenance_requests),
~280 seeded rows (165 payments), foreign keys on, JOINs on every list page (2-5 tables),
all queries via PDO prepared statements.

Note: overdue math runs against the current month. Seed pays current renters through
Dec 2026, so numbers hold through a December demo; in January every renter shows one
more month owed (accurate, just more red rows). Re-seed before the demo for clean data.

# Final project use cases (checklist mapping)

This is the list to copy into the CRUD checklist for peer checking, and the
scope the documentation (use case model, activity diagrams, wireframes, ERD)
must match. The midterm documented sets 2 and 5 (UC-01..UC-08 in `docs/use-cases/`);
sets 1, 3, 4 and the interactive use cases were added for the final.

Logins for checking: `bsmith` / `mysecret` (Admin), `pjones` / `acrobat` (Renter).

## CRUD use cases (5 sets x 4 = 20)

Set 1 — Users (user management, Admin):
1. Add user (`user/add-user.php`)
2. View users (`user/users.php`, search + role filter)
3. Update user (`user/edit-user.php`, role/status/password reset; last-admin guard)
4. Delete user (`user/delete-user.php`; cannot delete self or last admin)

Set 2 — Units (Admin):
5. Add unit (`unit/add-unit.php`)
6. View units (`unit/units.php`, `unit/unit-details.php`)
7. Update unit (`unit/edit-unit.php`)
8. Delete unit (`unit/delete-unit.php`; blocked when history exists)

Set 3 — Renters (Admin):
9. Add renter (`renter/add-renter.php`)
10. View renters (`renter/renters.php`, `renter/renter-details.php`)
11. Update renter (`renter/edit-renter.php`)
12. Delete renter (`renter/delete-renter.php`; blocked when history exists)

Set 4 — Leases (Admin):
13. Add lease (`lease/add-lease.php`; marks unit Occupied, renter Active)
14. View leases (`lease/leases.php`, `lease/lease-details.php` with payment history)
15. Update lease (`lease/edit-lease.php`; ending a lease frees the unit)
16. Delete lease (`lease/delete-lease.php`; blocked when payments exist)

Set 5 — Maintenance requests (Admin + Renter):
17. Add request (`maintenance/add-maintenance.php`; renter files for own unit)
18. View requests (`maintenance/maintenance.php`; renter sees only own; `request-details.php`)
19. Update request (`maintenance/edit-maintenance.php`, Admin; status Pending / In progress / Completed)
20. Delete request (`maintenance/delete-maintenance.php`, Admin; e.g. duplicates)

## Interactive use cases (2)

I1. Rent payment — renter pays (or admin records) an unpaid rent month:
`payment/make-payment.php`, history and balance on `payment/payments.php`.
Connects payments + leases + renters + units + properties.

I2. Management reports — `reports/reports.php` (+ KPI dashboard `index.php`):
monthly rental collection per property, overdue renters with amounts owed,
maintenance report by status. Multi-table JOINs throughout.

## Security / authorization demo points

- Login with `password_verify`, sanitized input, CSRF tokens on all forms
- Session check + 20-minute idle timeout on every page; logout destroys session
- Two roles (Admin, Renter); role checks on every page; `unauthorized.php` shown
  when a Renter opens an Admin page (try `unit/units.php` as pjones)
- Renter data scoping: pjones only sees his own lease, payments, and requests

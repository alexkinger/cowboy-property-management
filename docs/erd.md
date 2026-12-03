# Entity Relationship Diagram (final)

Cowboy Property Management, IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

This is the schema that is implemented in `db/setup-database.sql` and seeded by `db/init-db.php`. It started from the instructor's suggested ERD (`suggested-erd-instructor.png`), was adapted for the midterm, and was finalised when the database was built. Seven tables, about 280 rows, foreign keys enforced (`PRAGMA foreign_keys = ON`), every query through PDO prepared statements.

```mermaid
erDiagram
    PROPERTIES ||--o{ UNITS : contains
    UNITS ||--o{ LEASES : "is leased under"
    RENTERS ||--o{ LEASES : signs
    LEASES ||--o{ PAYMENTS : "is paid by"
    USERS o|--o{ PAYMENTS : records
    UNITS ||--o{ MAINTENANCE_REQUESTS : "is subject of"
    RENTERS o|--o{ MAINTENANCE_REQUESTS : submits
    RENTERS o|--o| USERS : "logs in as"

    PROPERTIES {
        int property_id PK
        string property_name
        string address
        string city
        string state
        string zip
        string manager_name
    }

    UNITS {
        int unit_id PK
        int property_id FK
        string unit_number
        int bed
        decimal bath
        decimal price
        string status "Vacant | Occupied | Unavailable"
        string notes
    }

    RENTERS {
        int renter_id PK
        string first_name
        string last_name
        string email UK
        string phone
        string status "Prospect | Active | Former"
    }

    USERS {
        int user_id PK
        string username UK
        string password_hash
        string full_name
        string email UK
        string role "Admin | Renter"
        string status "Active | Inactive"
        int renter_id FK "nullable, Renter role only"
        datetime created_at
    }

    LEASES {
        int lease_id PK
        int unit_id FK
        int renter_id FK
        date start_date
        date end_date
        decimal monthly_rent
        decimal deposit
        string status "Pending | Active | Ended"
    }

    PAYMENTS {
        int payment_id PK
        int lease_id FK
        string period "rent month YYYY-MM"
        date payment_date
        decimal amount
        string method "Online | Check | Cash"
        int recorded_by FK "users.user_id, nullable"
    }

    MAINTENANCE_REQUESTS {
        int request_id PK
        int unit_id FK
        int renter_id FK "nullable"
        string issue
        string description
        string status "Pending | In progress | Completed"
        date submit_date
        date completed_date "nullable"
    }
```

## Changes since the midterm ERD

The midterm ERD kept all seven of the instructor's entities plus a USER_ACCOUNT table. Building the database and the five CRUD sets changed the following.

| Change | Reason |
|---|---|
| EMPLOYEE merged into USERS | The instructor's EMPLOYEE (emp_id, last, first, position) and our USER_ACCOUNT overlapped: every employee needs a login and every Admin login is an employee. One `users` table with `role = 'Admin'` covers "Employee" in the project description and the "user management CRUD" the rubric requires, and avoids a table with no CRUD pages of its own. |
| `PROPERTY.manager` is text (`manager_name`), not a FK | With EMPLOYEE gone, the manager's name is stored on the property. Properties are reference data with no CRUD set in scope, so a FK to users was not needed. |
| `PROPERTIES` gained `property_name`, `city`, `state`, `zip` | Every list page shows "Property / Unit" (for example, Liberty Crossing #101) and the collection report groups by property, so a name separate from the street address was needed. |
| `LEASE.emp_id` and `PAYMENT.emp_id`, `PAYMENT.renter_id` removed | The renter is reachable through the lease (`leases.renter_id`), so repeating it on payments would let the two disagree. The employee who recorded a payment is kept as `payments.recorded_by -> users`. |
| `LEASE.price`, `LEASE.period` replaced by `monthly_rent`, `start_date`, `end_date`, `deposit`, `status` | Months owed and the overdue report are computed from `start_date` through the current month; `period` as a single text field could not support that. `status` lets a lease be Pending before move-in and Ended after move-out while keeping its history. |
| `PAYMENT.period` is the rent month `YYYY-MM` | One payment covers exactly one rent month (BR-15). The unpaid-month list, the balance due, the collection report, and the overdue report all key on this column. |
| `MAINTENANCE.emp_id` (assigned employee) removed; `completed_date` added | Assignment was never shown on a page or asked for by the description. The maintenance report needs completed versus pending, so the completion date is stamped when status becomes Completed. |
| `RENTERS.status` added (Prospect / Active / Former) | The description separates "renters and prospective renters". Status is set to Active automatically when an Active lease is saved. |
| `USERS.status` (Active / Inactive) added | Lets an employee or renter be deactivated without deleting their history; `requireLogin()` refuses inactive accounts. |
| Table names are plural, snake_case | Matches the Week 6 / Lab 7 convention used in the course examples. |

Kept from the suggested ERD: all the core entities (property, unit, renter, lease, payment, maintenance), integer primary keys, `unit_number`, `bed`, `bath`, `price`, payment `amount` and `date`, maintenance `issue` and `status`.

## Entity purpose and pages

| Table | Rows (seed) | Purpose | CRUD set / pages |
|---|---|---|---|
| `properties` | 6 | Buildings Cowboy manages | Reference data; shown on every unit, lease, payment, and report row |
| `units` | 24 | Rentable units | Set 2: `unit/` (UC-01 to UC-04) |
| `renters` | 22 | Residents and prospects | Set 3: `renter/` (UC-13 to UC-16) |
| `users` | 24 | Login accounts, Admin or Renter | Set 1: `user/` (UC-09 to UC-12), `login.php`, `user/profile.php` |
| `leases` | 20 | A renter's term in a unit | Set 4: `lease/` (UC-17 to UC-20) |
| `payments` | 165 | One row per rent month paid | Interactive 1: `payment/` (UC-21) |
| `maintenance_requests` | 20 | Repair requests against a unit | Set 5: `maintenance/` (UC-05 to UC-08) |

## Joins used

| Page | Tables joined |
|---|---|
| `unit/units.php`, `unit/unit-details.php` | units, properties, leases (active), renters, maintenance_requests |
| `renter/renters.php`, `renter/renter-details.php` | renters, leases, units, properties, payments |
| `lease/leases.php`, `lease/lease-details.php` | leases, renters, units, properties, payments |
| `maintenance/maintenance.php`, `request-details.php` | maintenance_requests, units, properties, renters |
| `user/users.php` | users, renters |
| `payment/payments.php`, `payment/make-payment.php` | payments, leases, renters, units, properties, users |
| `reports/reports.php`, `index.php` | properties, units, leases, payments, renters, maintenance_requests |

## Business rules the model enforces

| ID | Rule | Where |
|---|---|---|
| BR-01 | A unit belongs to exactly one property. | `units.property_id NOT NULL` FK |
| BR-02 | A unit has at most one active lease and a renter has at most one active lease at a time. | New Lease offers only renters and units without an active lease; `add-lease.php` re-checks on save |
| BR-03 | A maintenance request must reference an existing unit. | `maintenance_requests.unit_id NOT NULL` FK |
| BR-04 | Request status is Pending, In progress, or Completed. Only an Admin may change it or delete a request. | CHECK constraint; `requireRole(['Admin'])` on edit and delete pages |
| BR-05 | A renter sees only their own lease, payments, and requests. | Queries filter on the session's `renter_id`; other ids redirect to Not Authorized |
| BR-06 | A unit with lease or maintenance history cannot be deleted; mark it Unavailable. | `delete-unit.php` count check |
| BR-07 | Passwords are stored only as `password_hash` output. | `users.password_hash`; `password_verify` at login |
| BR-08 | Delete is for mistakes and duplicates. Normal end-of-life is a status change: unit Unavailable, renter Former, lease Ended, user Inactive, request Completed. | All delete pages explain this when blocked |
| BR-09 | A Renter account links to exactly one renter record; a renter has at most one login. | `add-user.php` offers only renters without a login |
| BR-10 | At least one active Admin must always exist. | `edit-user.php` and `delete-user.php` guards |
| BR-11 | Renter email and user username / email are unique. | UNIQUE constraints; duplicate checks before insert |
| BR-12 | A renter with lease, request, or login history cannot be deleted; set Former. | `delete-renter.php` count check |
| BR-13 | Unit and renter status follow lease status in the same transaction (Active sets Occupied and Active; Ended sets Vacant). | `add-lease.php`, `edit-lease.php`, `delete-lease.php` transactions |
| BR-14 | A lease with payments cannot be deleted; set Ended. | `delete-lease.php` count check |
| BR-15 | A payment covers one rent month and equals the lease's monthly rent. | `make-payment.php` validation |
| BR-16 | A rent month is paid once per lease. | Unpaid-month list plus server re-check |

## Notes on identifiers

All primary keys are `INTEGER PRIMARY KEY AUTOINCREMENT`, following the Week 6 pattern. Pages pass the integer key in the query string (`?unit_id=`, `?renter_id=`, `?lease_id=`, `?request_id=`, `?user_id=`) and every UPDATE and DELETE uses that key in its WHERE clause through a prepared statement. The unit number shown on screen is `units.unit_number`, not the key.

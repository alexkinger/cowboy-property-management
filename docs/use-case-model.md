# Use Case Model (final)

Cowboy Property Management, IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

The final system covers five CRUD use case sets (20 use cases) and two interactive use cases, all backed by the SQLite database through PDO. The midterm documented two of the sets (units UC-01 to UC-04, maintenance requests UC-05 to UC-08); the final adds users, renters, and leases, plus rent payments and management reports. Every use case below is implemented and listed on the CRUD checklist in the same order.

Login, logout, the Not Authorized page, and My Profile are supporting flows (security and authorization in the rubric), not use cases, and are described at the end.

## Actors and goals

| Actor | System role | Description | Goals |
|---|---|---|---|
| Property Manager | Admin | Cowboy Properties employee who manages properties, renters, and the system itself ("Admin/Employee" in the project description) | Manage users, units, renters, leases, and maintenance requests; record office payments; read the KPI dashboard and reports |
| Renter | Renter | Resident with a lease on a unit, or a prospect with a login ("Renter" in the project description) | See their own lease and balance, pay rent, submit and track maintenance requests, keep their profile current |

## Use case diagram

```mermaid
flowchart TB
    PM(["Property Manager<br/>(Admin)"])
    RT(["Renter"])

    subgraph SYS["Cowboy Property Management System"]
        subgraph USERS["Set 1: User management"]
            UC09(["UC-09 Add User"])
            UC10(["UC-10 View Users"])
            UC11(["UC-11 Update User"])
            UC12(["UC-12 Delete User"])
        end
        subgraph UNITS["Set 2: Unit management"]
            UC01(["UC-01 Add Rental Unit"])
            UC02(["UC-02 View Rental Units"])
            UC03(["UC-03 Update Rental Unit"])
            UC04(["UC-04 Delete Rental Unit"])
        end
        subgraph RENTERS["Set 3: Renter management"]
            UC13(["UC-13 Add Renter"])
            UC14(["UC-14 View Renters"])
            UC15(["UC-15 Update Renter"])
            UC16(["UC-16 Delete Renter"])
        end
        subgraph LEASES["Set 4: Lease management"]
            UC17(["UC-17 Add Lease"])
            UC18(["UC-18 View Leases"])
            UC19(["UC-19 Update Lease"])
            UC20(["UC-20 Delete Lease"])
        end
        subgraph MAINT["Set 5: Maintenance requests"]
            UC05(["UC-05 Submit Maintenance Request"])
            UC06(["UC-06 View Maintenance Requests"])
            UC07(["UC-07 Update Maintenance Request"])
            UC08(["UC-08 Delete Maintenance Request"])
        end
        subgraph INTER["Interactive use cases"]
            UC21(["UC-21 Make Rent Payment"])
            UC22(["UC-22 Generate Management Reports"])
        end
    end

    USERS ~~~ UNITS ~~~ RENTERS ~~~ LEASES ~~~ MAINT ~~~ INTER
    PM --> USERS
    PM --> UNITS
    PM --> RENTERS
    PM --> LEASES
    PM --> MAINT
    PM --> UC21
    PM --> UC22
    RT --> UC05
    RT --> UC06
    RT --> UC21
```

## Use case index

Numbering keeps the midterm IDs (UC-01 to UC-08) and continues from there. The "Checklist #" column is the row number on the CRUD checklist handed to the grading team.

| ID | Checklist # | Use case | Primary actor | Pages | Document |
|---|---|---|---|---|---|
| UC-09 | 1 | Add User | Property Manager | `user/add-user.php` | [UC-09](use-cases/UC-09-add-user.md) |
| UC-10 | 2 | View Users | Property Manager | `user/users.php` | [UC-10](use-cases/UC-10-view-users.md) |
| UC-11 | 3 | Update User | Property Manager | `user/edit-user.php` (self-service: `user/profile.php`) | [UC-11](use-cases/UC-11-update-user.md) |
| UC-12 | 4 | Delete User | Property Manager | `user/delete-user.php` | [UC-12](use-cases/UC-12-delete-user.md) |
| UC-01 | 5 | Add Rental Unit | Property Manager | `unit/add-unit.php` | [UC-01](use-cases/UC-01-add-rental-unit.md) |
| UC-02 | 6 | View Rental Units | Property Manager | `unit/units.php`, `unit/unit-details.php` | [UC-02](use-cases/UC-02-view-rental-units.md) |
| UC-03 | 7 | Update Rental Unit | Property Manager | `unit/edit-unit.php` | [UC-03](use-cases/UC-03-update-rental-unit.md) |
| UC-04 | 8 | Delete Rental Unit | Property Manager | `unit/delete-unit.php` | [UC-04](use-cases/UC-04-delete-rental-unit.md) |
| UC-13 | 9 | Add Renter | Property Manager | `renter/add-renter.php` | [UC-13](use-cases/UC-13-add-renter.md) |
| UC-14 | 10 | View Renters | Property Manager | `renter/renters.php`, `renter/renter-details.php` | [UC-14](use-cases/UC-14-view-renters.md) |
| UC-15 | 11 | Update Renter | Property Manager | `renter/edit-renter.php` | [UC-15](use-cases/UC-15-update-renter.md) |
| UC-16 | 12 | Delete Renter | Property Manager | `renter/delete-renter.php` | [UC-16](use-cases/UC-16-delete-renter.md) |
| UC-17 | 13 | Add Lease | Property Manager | `lease/add-lease.php` | [UC-17](use-cases/UC-17-add-lease.md) |
| UC-18 | 14 | View Leases | Property Manager | `lease/leases.php`, `lease/lease-details.php` | [UC-18](use-cases/UC-18-view-leases.md) |
| UC-19 | 15 | Update Lease | Property Manager | `lease/edit-lease.php` | [UC-19](use-cases/UC-19-update-lease.md) |
| UC-20 | 16 | Delete Lease | Property Manager | `lease/delete-lease.php` | [UC-20](use-cases/UC-20-delete-lease.md) |
| UC-05 | 17 | Submit Maintenance Request | Renter, Property Manager | `maintenance/add-maintenance.php` | [UC-05](use-cases/UC-05-submit-maintenance-request.md) |
| UC-06 | 18 | View Maintenance Requests | Renter, Property Manager | `maintenance/maintenance.php`, `maintenance/request-details.php` | [UC-06](use-cases/UC-06-view-maintenance-requests.md) |
| UC-07 | 19 | Update Maintenance Request | Property Manager | `maintenance/edit-maintenance.php` | [UC-07](use-cases/UC-07-update-maintenance-request.md) |
| UC-08 | 20 | Delete Maintenance Request | Property Manager | `maintenance/delete-maintenance.php` | [UC-08](use-cases/UC-08-delete-maintenance-request.md) |
| UC-21 | Interactive 1 | Make Rent Payment | Renter, Property Manager | `payment/make-payment.php`, `payment/payments.php` | [UC-21](use-cases/UC-21-make-rent-payment.md) |
| UC-22 | Interactive 2 | Generate Management Reports | Property Manager | `reports/reports.php`, `index.php` | [UC-22](use-cases/UC-22-generate-management-reports.md) |

Each use case document contains the specification, main success scenario, alternative flows, activity diagram, business rules where they apply, and the wireframe or final screen it maps to.

## How the use cases meet the project description

| Project description item | Use cases |
|---|---|
| Properties and their property units (rented and available) | UC-01 to UC-04; occupancy KPI in UC-22 |
| Renters and prospective renters | UC-13 to UC-16 (status Prospect / Active / Former) |
| Leases and payments / overdue fees | UC-17 to UC-20; UC-21; overdue report in UC-22 |
| Maintenance requests | UC-05 to UC-08; maintenance report in UC-22 |
| Employee | Admin accounts in UC-09 to UC-12 |
| Renter: personal information | My Profile (supporting flow); UC-15 for the office |
| Renter: leases and account information | My Lease & Payments in UC-21 |
| Renter: make deposit / payments / overdue fees | UC-21 |
| Dashboard for KPI | UC-22 (total units, occupancy, vacant, collected this month, overdue renters, open requests) |
| Monthly rental collection for each property | UC-22 |
| List of overdue renters and amount overdue | UC-22 |
| Maintenance report (completed and pending statuses) | UC-22 |
| Login and user management | Supporting flows below; UC-09 to UC-12 |

## Supporting flows (security and authorization)

| Flow | Page | Behaviour |
|---|---|---|
| Login | `login.php` | Username and password checked with `password_verify` against `users.password_hash`; input sanitized; CSRF token on the form; same "Invalid username or password" message for either error; inactive accounts refused |
| Session check | every page via `security/auth.php` `requireLogin()` | Redirects to login when no session; 20-minute idle timeout; re-reads the user row on each request so a deactivated account is logged out immediately |
| Authorization | every page via `requireRole()` | Admin-only pages redirect Renters to `unauthorized.php`; renters' data is scoped by the renter id stored in the session, never by a URL value |
| Logout | `logout.php` | Clears `$_SESSION`, expires the cookie, destroys the session, returns to login with a message |
| My Profile | `user/profile.php` | Any user updates name, email, phone (synced to the renter record) and changes password after confirming the current one |

Screens: `docs/screens/01-login.png`, `docs/screens/35-unauthorized.png`, `docs/screens/34-profile.png`.

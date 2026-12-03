# UC-18 View Leases

## Specification

| Element | Specification |
|---|---|
| Name | View Leases |
| Goal | See every lease with its renter, unit, term, rent, and status, and for one lease its payment history and balance due |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **Leases** in the sidebar, or **View** on a lease row, or a lease link from unit or renter details |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The lease list, or the lease details page, is displayed |
| Failure outcome | A non-Admin user is sent to the Not Authorized page; an unknown lease id shows "Lease not found" |

## Main success scenario

1. Property Manager selects **Leases**.
2. System checks the session and the Admin role.
3. System queries `leases` JOIN `renters`, `units`, and `properties`, and displays renter, property / unit, start, end, rent, status, and actions.
4. Property Manager optionally searches by renter, property, or unit, or filters by status (Pending, Active, Ended).
5. Property Manager selects **View** on a lease.
6. System displays lease details: renter, unit and address, term, monthly rent, deposit, status, balance due with the months owed, and a payment history table (period, date paid, amount, method) with **+ Record Payment**, Edit, Delete, and Back actions.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Session is missing or expired | Redirect to Login |
| 2b | Logged-in user is a Renter | Redirect to the Not Authorized page (a renter sees their own lease on My Lease & Payments instead, UC-21) |
| 4a | No leases match the filters | Show "No leases match your search." row |
| 6a | Lease id in the URL does not exist | Show "Lease not found" (404) |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Leases]
        F[Search, filter, or select View]
    end
    subgraph SYS["System"]
        C{Logged in and Admin?}
        X[Redirect to Login or Not Authorized]
        D[Query leases JOIN renters, units, properties]
        E[Display lease list]
        G{Action?}
        H[Re-query with filters]
        I[Display lease details with payments and balance]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E --> F --> G
    G -- Filter --> H --> E
    G -- View --> I --> Z
```

## Screens

- `docs/screens/17-leases.png` (Leases list with search and status filter, `lease/leases.php`)
- `docs/screens/18-lease-details.png` (lease details with payment history, `lease/lease-details.php`)

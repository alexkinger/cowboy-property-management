# UC-14 View Renters

## Specification

| Element | Specification |
|---|---|
| Name | View Renters |
| Goal | See all renters and prospects, where each one lives, and for one renter their lease history and balance due |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **Renters** in the sidebar, or **View** on a renter row |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The renter list, or the renter details page, is displayed |
| Failure outcome | A non-Admin user is sent to the Not Authorized page; an unknown renter id shows "Renter not found" |

## Main success scenario

1. Property Manager selects **Renters**.
2. System checks the session and the Admin role.
3. System queries `renters` LEFT JOIN active `leases`, `units`, and `properties`, and displays name, email, phone, status, current unit, and actions.
4. Property Manager optionally searches by name or email, or filters by status (Prospect, Active, Former).
5. Property Manager selects **View** on a renter.
6. System displays renter details: contact information, status, lease history (property / unit, start, end, rent, status) and balance due, with Edit, Delete, and Back actions.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Session is missing or expired | Redirect to Login |
| 2b | Logged-in user is a Renter | Redirect to the Not Authorized page |
| 4a | No renters match the filters | Show "No renters match your search." row |
| 6a | Renter id in the URL does not exist | Show "Renter not found" (404) |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Renters]
        F[Search, filter, or select View]
    end
    subgraph SYS["System"]
        C{Logged in and Admin?}
        X[Redirect to Login or Not Authorized]
        D[Query renters JOIN leases, units, properties]
        E[Display renter list]
        G{Action?}
        H[Re-query with filters]
        I[Display renter details with lease history and balance]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E --> F --> G
    G -- Filter --> H --> E
    G -- View --> I --> Z
```

## Screens

- `docs/screens/12-renters.png` (Renters list with search and status filter, `renter/renters.php`)
- `docs/screens/13-renter-details.png` (renter details with lease history, `renter/renter-details.php`)

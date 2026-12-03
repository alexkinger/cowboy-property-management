# UC-20 Delete Lease

## Specification

| Element | Specification |
|---|---|
| Name | Delete Lease |
| Goal | Remove a lease that was entered in error before any rent was paid. A lease that has payments is ended (UC-19), never deleted, so the payment history stays intact (BR-08) |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the trash icon on the Leases list or **Delete** on lease details |
| Precondition | Property Manager is logged in with the Admin role; the lease exists |
| Success outcome | The lease is removed; if it was Active its unit is set back to Vacant; the Leases list no longer shows it |
| Failure outcome | The lease remains and the system explains why it cannot be deleted |

## Main success scenario

1. Property Manager selects **Delete** for a lease.
2. System displays a confirmation page showing renter, unit, term, rent, status, and the number of payments on file.
3. Property Manager selects **Yes, delete lease**.
4. System verifies the CSRF token and checks that the lease has no payments.
5. System begins a transaction, deletes the lease, sets the unit Vacant if the lease was Active, commits, and returns to the Leases list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Lease id in the URL does not exist | Show "Lease not found" (404) |
| 2b | Lease has payment history | Confirmation page explains this and disables the delete button |
| 3a | Property Manager selects **Cancel** | Return to lease details with no change |
| 4a | Payments exist (BR-14) | Show "This lease has payment history and cannot be deleted. Set its status to Ended instead." |
| 5a | Any statement fails | Roll back and show "Unable to delete the lease right now" |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Delete on a lease]
        D{Confirm?}
    end
    subgraph SYS["System"]
        C[Display confirmation with lease details and payment count]
        E[Return to lease details]
        F{Payments on file?}
        G[Show end the lease instead message]
        H[Delete lease and re-vacate unit]
        I[Display Leases list]
        Z([End])
    end
    B --> C --> D
    D -- Cancel --> E --> Z
    D -- Yes, delete --> F
    F -- Yes --> G --> Z
    F -- No --> H --> I --> Z
```

## Screens

- `docs/screens/21-delete-lease.png` (delete confirmation, `lease/delete-lease.php`)
- `docs/screens/17-leases.png` (trash icon in Actions column, list after delete)

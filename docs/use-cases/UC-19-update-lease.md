# UC-19 Update Lease

## Specification

| Element | Specification |
|---|---|
| Name | Update Lease |
| Goal | Change a lease's term, rent, or deposit, activate a Pending lease, or end a lease when the renter moves out so the unit becomes Vacant |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the pencil icon on the Leases list or **Edit** on lease details |
| Precondition | Property Manager is logged in with the Admin role; the lease exists |
| Success outcome | The lease is saved; status changes update the unit (Active sets Occupied, Ended sets Vacant); the Leases list shows the change |
| Failure outcome | The form stays visible with a specific correction message and no rows change |

## Main success scenario

1. Property Manager selects **Edit** for a lease.
2. System displays the Edit Lease form prepopulated (renter and unit read-only; start date, end date, monthly rent, deposit, status editable).
3. Property Manager changes the values and selects **Save Lease**.
4. System verifies the CSRF token and validates the values.
5. System begins a transaction and updates the lease row.
6. If status changed to Active, System sets the unit Occupied; if it changed from Active to Ended, System sets the unit Vacant.
7. System commits and returns to the Leases list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Lease id in the URL does not exist | Show "Lease not found" (404) |
| 4a | Dates missing or start not before end | Show "Enter a valid start and end date (start must be before end)" |
| 4b | Monthly rent not a positive amount | Show "Enter a valid monthly rent" |
| 4c | Deposit not a non-negative amount | Show "Enter a valid deposit amount" |
| 4d | Status not Pending, Active, or Ended | Show "Choose a valid status" |
| 5a | Any statement fails | Roll back and show "Unable to save the lease right now" |
| 3a | Property Manager selects **Cancel** | Return to the Leases list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Edit on a lease]
        D[Change term, rent, deposit, or status] --> E[Select Save Lease]
    end
    subgraph SYS["System"]
        C[Display Edit Lease form prepopulated]
        F[Verify CSRF token and validate]
        G{Valid?}
        H[Show correction message]
        I[Begin transaction and update lease]
        J{Status change?}
        K[Active: set unit Occupied]
        L[Ended: set unit Vacant]
        M[Commit and display Leases list]
        Z([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J
    J -- to Active --> K --> M
    J -- Active to Ended --> L --> M
    J -- None --> M
    M --> Z
```

## Business rules

- BR-08: ending a lease is the normal move-out path. Delete (UC-20) is only for leases with no payment history.
- BR-13: unit status follows lease status inside the same transaction.

## Screens

- `docs/screens/20-edit-lease.png` (Edit Lease form, `lease/edit-lease.php`)

# UC-17 Add Lease

## Specification

| Element | Specification |
|---|---|
| Name | Add Lease |
| Goal | Put a renter into a unit under a lease so rent can be tracked, the unit shows Occupied, and the renter becomes Active |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **+ New Lease** on the Leases page or the dashboard |
| Precondition | Property Manager is logged in with the Admin role; the renter exists and has no active lease; the unit exists and is not Occupied |
| Success outcome | The lease is saved; if Active, the unit status becomes Occupied and the renter status becomes Active; the lease appears in the Leases list |
| Failure outcome | The form remains visible with a specific correction message and no rows change |

## Main success scenario

1. Property Manager selects **+ New Lease**.
2. System displays the New Lease form. The renter list offers only renters without an active lease; the unit list offers only units that are not Occupied and have no active lease, with each unit's listed price.
3. Property Manager chooses the renter and unit, enters start date, end date, monthly rent, deposit, and status (Pending or Active), then selects **Save Lease**.
4. System verifies the CSRF token and validates the values.
5. System begins a transaction, inserts the lease, and if status is Active updates the unit to Occupied and the renter to Active.
6. System commits and returns to the Leases list showing the new lease.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 4a | Renter not chosen or already has an active lease (BR-02) | Show "Choose a renter without an active lease" |
| 4b | Unit not chosen or not available | Show "Choose an available unit" |
| 4c | Dates missing or start is not before end | Show "Enter a valid start and end date (start must be before end)" |
| 4d | Monthly rent is not a positive amount | Show "Enter a valid monthly rent" |
| 4e | Deposit is not a non-negative amount | Show "Enter a valid deposit amount" |
| 5a | Any statement fails | Roll back the transaction and show "Unable to save the lease right now" |
| 3a | Property Manager selects **Cancel** | Return to the Leases list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select + New Lease]
        D[Choose renter and unit, enter term, rent, deposit, status] --> E[Select Save Lease]
    end
    subgraph SYS["System"]
        C[Display New Lease form with available renters and units]
        F[Verify CSRF token and validate]
        G{Valid?}
        H[Show correction message]
        I[Begin transaction and insert lease]
        J{Status Active?}
        K[Set unit Occupied and renter Active]
        L[Commit and display Leases list]
        Z([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J
    J -- Yes --> K --> L
    J -- No --> L
    L --> Z
```

## Business rules

- BR-02: a unit has at most one active lease and a renter has at most one active lease at a time.
- BR-13: saving an Active lease is one transaction that also updates unit and renter status, so the three rows can never disagree.

## Screens

- `docs/screens/19-add-lease.png` (New Lease form, `lease/add-lease.php`)
- `docs/screens/17-leases.png` (Leases list after save)

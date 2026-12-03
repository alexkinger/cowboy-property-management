# UC-13 Add Renter

## Specification

| Element | Specification |
|---|---|
| Name | Add Renter |
| Goal | Record a renter or prospective renter so they can be offered a lease, contacted, and later given a login |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **+ Add Renter** on the Renters page |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The renter is saved with status Prospect (or the status chosen) and appears in the Renters list |
| Failure outcome | The form remains visible with a specific correction message and nothing is saved |

## Main success scenario

1. Property Manager selects **+ Add Renter**.
2. System displays the Add Renter form (first name, last name, email, phone, status).
3. Property Manager enters the details and selects **Save Renter**.
4. System verifies the CSRF token and validates the values.
5. System checks that no other renter uses the same email.
6. System inserts the renter row and returns to the Renters list showing the new renter.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 4a | First or last name is missing | Show "First and last name are required" |
| 4b | Email is missing or not a valid address | Show "A valid email address is required" |
| 5a | Email already belongs to another renter | Show "A renter with that email already exists" |
| 6a | Database error | Show a safe general message |
| 3a | Property Manager selects **Cancel** | Return to the Renters list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select + Add Renter]
        D[Enter renter details] --> E[Select Save Renter]
    end
    subgraph SYS["System"]
        C[Display Add Renter form]
        F[Verify CSRF token and validate]
        G{Valid and email unique?}
        H[Show correction message]
        I[Insert renter row]
        J[Display Renters list with new renter]
        K([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> K
```

## Business rules

- BR-11: renter email is unique; it is how a renter record is matched to a login account (UC-09) and how the office contacts the renter.
- Renter status is Prospect, Active, or Former. A renter becomes Active automatically when a lease is saved as Active (UC-17).

## Screens

- `docs/screens/14-add-renter.png` (Add Renter form, `renter/add-renter.php`)
- `docs/screens/12-renters.png` (Renters list after save)

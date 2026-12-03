# UC-15 Update Renter

## Specification

| Element | Specification |
|---|---|
| Name | Update Renter |
| Goal | Keep a renter's contact information and status current (for example, mark a renter Former after they move out) |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the pencil icon on the Renters list or **Edit** on renter details |
| Precondition | Property Manager is logged in with the Admin role; the renter exists |
| Success outcome | The changes are saved and the Renters list shows the updated record |
| Failure outcome | The form stays visible with a specific correction message and nothing is saved |

## Main success scenario

1. Property Manager selects **Edit** for a renter.
2. System displays the Edit Renter form prepopulated from the database.
3. Property Manager changes first name, last name, email, phone, or status and selects **Save Renter**.
4. System verifies the CSRF token and validates the values.
5. System checks that the email is not used by another renter.
6. System updates the renter row and returns to the Renters list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Renter id in the URL does not exist | Show "Renter not found" (404) |
| 4a | First or last name missing | Show "First and last name are required" |
| 4b | Email missing or invalid | Show "A valid email address is required" |
| 4c | Status is not Prospect, Active, or Former | Show "Choose a valid status" |
| 5a | Email belongs to another renter | Show "Another renter already uses that email" |
| 3a | Property Manager selects **Cancel** | Return to the Renters list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Edit on a renter]
        D[Change contact details or status] --> E[Select Save Renter]
    end
    subgraph SYS["System"]
        C[Display Edit Renter form prepopulated]
        F[Verify CSRF token and validate]
        G{Valid and email unique?}
        H[Show correction message]
        I[Update renter row]
        J[Display Renters list]
        K([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> K
```

## Notes

A renter with a login can also update their own name, email, and phone on **My Profile** (`user/profile.php`); the phone change is written through to the renter record so both stay in sync.

## Screens

- `docs/screens/15-edit-renter.png` (Edit Renter form, `renter/edit-renter.php`)

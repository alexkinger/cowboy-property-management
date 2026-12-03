# UC-16 Delete Renter

## Specification

| Element | Specification |
|---|---|
| Name | Delete Renter |
| Goal | Remove a renter record entered in error or a duplicate prospect. A renter who has moved out is set to Former (UC-15) so their lease and payment history is kept (BR-08) |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the trash icon on the Renters list or **Delete** on renter details |
| Precondition | Property Manager is logged in with the Admin role; the renter exists |
| Success outcome | The renter is removed and no longer appears in the Renters list |
| Failure outcome | The renter remains and the system explains why it cannot be deleted |

## Main success scenario

1. Property Manager selects **Delete** for a renter.
2. System displays a confirmation page showing the renter's name, email, phone, and status.
3. Property Manager selects **Yes, delete renter**.
4. System verifies the CSRF token and checks that the renter has no leases, maintenance requests, or login account.
5. System deletes the renter row and returns to the Renters list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Renter id in the URL does not exist | Show "Renter not found" (404) |
| 2b | Renter has lease, request, or login history | Confirmation page explains this and disables the delete button |
| 3a | Property Manager selects **Cancel** | Return to the Renters list with no change |
| 4a | History exists (BR-12) | Show "This renter has lease, maintenance, or login records and cannot be deleted. Set their status to Former instead." |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Delete on a renter]
        D{Confirm?}
    end
    subgraph SYS["System"]
        C[Display confirmation with renter details]
        E[Return to Renters list]
        F{Lease, request, or login history?}
        G[Show set status to Former message]
        H[Delete renter row]
        I[Display Renters list]
        Z([End])
    end
    B --> C --> D
    D -- Cancel --> E --> Z
    D -- Yes, delete --> F
    F -- Yes --> G --> Z
    F -- No --> H --> I --> Z
```

## Screens

- `docs/screens/16-delete-renter.png` (delete confirmation, `renter/delete-renter.php`)
- `docs/screens/12-renters.png` (trash icon in Actions column, list after delete)

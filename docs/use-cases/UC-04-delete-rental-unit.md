# UC-04 Delete Rental Unit

## Specification

| Element | Specification |
|---|---|
| Name | Delete Rental Unit |
| Goal | Remove a unit that was entered in error or no longer exists. A unit that is simply off the market is marked Unavailable rather than deleted, so its lease and request history is kept (BR-06) |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the trash icon on the unit list or **Delete** on unit details |
| Precondition | Property Manager is logged in with the Admin role; the unit exists |
| Success outcome | The unit is removed and no longer appears in the unit list |
| Failure outcome | The unit remains and the system explains why it cannot be deleted |

## Main success scenario

1. Property Manager selects **Delete** for a unit.
2. System displays a confirmation page showing the unit's details.
3. Property Manager selects **Yes, delete unit**.
4. System verifies the CSRF token and checks that the unit has no lease or maintenance request history.
5. System deletes the unit row and returns to the unit list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Unit id in the URL does not exist | Show "Unit not found" (404) |
| 2b | Unit has lease or request history | Confirmation page explains this and disables the delete button |
| 3a | Property Manager selects **Cancel** | Return to unit details with no change |
| 4a | Unit has any lease or maintenance history (BR-06) | Show "This unit has lease or maintenance history and cannot be deleted. Mark it Unavailable instead." |
| 5a | Database error | Show a safe general message |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager"]
        A([Start]) --> B[Select Delete on a unit]
        D{Confirm?}
    end
    subgraph SYS["System"]
        C[Display confirmation with unit details]
        E[Return to unit details]
        F{Lease or request history?}
        G[Show cannot delete message]
        H[Delete unit]
        I[Display unit list]
        Z([End])
    end
    B --> C --> D
    D -- Cancel --> E --> Z
    D -- Yes, delete --> F
    F -- Yes --> G --> Z
    F -- No --> H --> I --> Z
```

## Wireframes and screens

- Wireframes: `docs/wireframes/08-delete-unit.png` (delete confirmation), `docs/wireframes/03-unit-management.png` (trash icon, list after delete)
- Final screen: `docs/screens/11-delete-unit.png` (`unit/delete-unit.php`, showing the blocked case for a unit with history)

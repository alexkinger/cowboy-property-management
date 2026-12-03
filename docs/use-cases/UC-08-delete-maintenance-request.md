# UC-08 Delete Maintenance Request

## Specification

| Element | Specification |
|---|---|
| Name | Delete Maintenance Request |
| Goal | Remove a duplicate or mistaken request so the list stays accurate. Completed requests are kept as history with status Completed; delete is only for records that should never have existed (proposal: "authorized users may also delete duplicate requests") |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the trash icon on the request list or **Delete** on request details |
| Precondition | Property Manager is logged in with the Admin role; the request exists |
| Success outcome | The request is removed and no longer appears in the list |
| Failure outcome | The request remains and the system explains why |

## Main success scenario

1. Property Manager selects **Delete** for a request.
2. System displays a confirmation page showing the request's details.
3. Property Manager selects **Yes, delete request**.
4. System verifies the CSRF token, deletes the request row, and returns to the request list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 1a | Actor is a Renter (BR-04) | Redirect to the Not Authorized page; renters see no Delete button |
| 2a | Request id in the URL does not exist | Show "Request not found" (404) |
| 3a | Property Manager selects **Cancel** | Return to request details with no change |
| 4a | Database error | Show a safe general message |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager"]
        A([Start]) --> B[Select Delete on a request]
        D{Confirm?}
    end
    subgraph SYS["System"]
        C[Display confirmation with request details]
        E[Return to request details]
        F[Delete request]
        G[Display request list]
        Z([End])
    end
    B --> C --> D
    D -- Cancel --> E --> Z
    D -- Yes, delete --> F --> G --> Z
```

## Wireframes and screens

- Wireframes: `docs/wireframes/10-delete-request.png` (delete confirmation), `docs/wireframes/05-maintenance-requests.png` (trash icon, list after delete)
- Final screen: `docs/screens/26-delete-request.png` (`maintenance/delete-maintenance.php`)

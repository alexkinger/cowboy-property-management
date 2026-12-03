# UC-12 Delete User

## Specification

| Element | Specification |
|---|---|
| Name | Delete User |
| Goal | Remove a login account that was created in error or is no longer needed. An employee who has left is normally set to Inactive (UC-11) so their history is kept; delete is for mistakes and duplicates (BR-08) |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the trash icon on the Users list |
| Precondition | Property Manager is logged in with the Admin role; the user exists |
| Success outcome | The account is removed and no longer appears in the Users list |
| Failure outcome | The account remains and the system explains why it cannot be deleted |

## Main success scenario

1. Property Manager selects **Delete** for a user.
2. System displays a confirmation page showing the account's username, name, email, role, and status.
3. Property Manager selects **Yes, delete user**.
4. System verifies the CSRF token and checks that the account is not the logged-in user and not the last active Admin.
5. System deletes the user row and returns to the Users list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | User id in the URL does not exist | Show "User not found" (404) |
| 2b | The account is the logged-in user or the last active Admin | Confirmation page shows the reason and disables the delete button |
| 3a | Property Manager selects **Cancel** | Return to the Users list with no change |
| 4a | Account is the logged-in user | Show "You cannot delete your own account while logged in" |
| 4b | Account is the last active Admin (BR-10) | Show "Cannot delete the last active admin" |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Delete on a user]
        D{Confirm?}
    end
    subgraph SYS["System"]
        C[Display confirmation with account details]
        E[Return to Users list]
        F{Self or last active admin?}
        G[Show cannot delete message]
        H[Delete user row]
        I[Display Users list]
        Z([End])
    end
    B --> C --> D
    D -- Cancel --> E --> Z
    D -- Yes, delete --> F
    F -- Yes --> G --> Z
    F -- No --> H --> I --> Z
```

## Screens

- `docs/screens/06-delete-user.png` (delete confirmation, `user/delete-user.php`)
- `docs/screens/03-users.png` (trash icon in Actions column, list after delete)

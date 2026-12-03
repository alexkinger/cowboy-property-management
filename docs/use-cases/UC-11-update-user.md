# UC-11 Update User

## Specification

| Element | Specification |
|---|---|
| Name | Update User |
| Goal | Correct an account's name or email, change its role or status, or reset a forgotten password |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the pencil icon on the Users list |
| Precondition | Property Manager is logged in with the Admin role; the user exists |
| Success outcome | The changes are saved and the Users list shows the updated account |
| Failure outcome | The form stays visible with a specific correction message and nothing is saved |

## Main success scenario

1. Property Manager selects **Edit** for a user.
2. System displays the Edit User form prepopulated from the database (username read-only).
3. Property Manager changes full name, email, role, status, and optionally enters a new password.
4. Property Manager selects **Save User**.
5. System verifies the CSRF token and validates the values.
6. System checks that the change does not demote or deactivate the last active Admin.
7. System updates the user row (and the password hash if a new password was given).
8. System returns to the Users list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | User id in the URL does not exist | Show "User not found" (404) |
| 5a | Full name or email missing, or email invalid | Show the field message |
| 5b | Role or status is not one of the allowed values | Show "Choose a valid role and status" |
| 5c | New password entered but shorter than 8 characters | Show the password rule |
| 6a | This is the last active Admin and the change removes Admin or sets Inactive | Show "Cannot demote or deactivate the last active admin" |
| 7a | Email already used by another account | Show "Another user already uses that email" |
| 4a | Property Manager selects **Cancel** | Return to the Users list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Edit on a user]
        D[Change details or enter new password] --> E[Select Save User]
    end
    subgraph SYS["System"]
        C[Display Edit User form prepopulated]
        F[Verify CSRF token and validate]
        G{Valid and not last admin?}
        H[Show correction message]
        I[Update user row]
        J[Display Users list]
        K([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> K
```

## Business rules

- BR-10: the system must always keep at least one active Admin account so nobody is locked out.
- A user changing their own name, email, or password uses **My Profile** (`user/profile.php`), which requires the current password; this use case is the Admin's view.

## Screens

- `docs/screens/05-edit-user.png` (Edit User form, `user/edit-user.php`)
- `docs/screens/34-profile.png` (My Profile, self-service version of the same update)

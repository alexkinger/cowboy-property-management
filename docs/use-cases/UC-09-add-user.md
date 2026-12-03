# UC-09 Add User

## Specification

| Element | Specification |
|---|---|
| Name | Add User |
| Goal | Create a login account for a Cowboy employee (Admin) or for a renter so they can sign in to the system |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **+ Add User** on the Users page |
| Precondition | Property Manager is logged in with the Admin role; for a Renter account, the renter record already exists and has no login yet |
| Success outcome | The user is saved with a hashed password and appears in the user list |
| Failure outcome | The form remains visible with a specific correction message and nothing is saved |

## Main success scenario

1. Property Manager selects **+ Add User**.
2. System displays the Add User form (username, full name, email, role, linked renter, password, confirm password).
3. Property Manager enters the account details and selects **Save User**.
4. System verifies the CSRF token and validates the values.
5. System checks that the username and email are not already in use.
6. System hashes the password with `password_hash` and inserts the user row.
7. System returns to the Users list showing the new user.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 4a | Username is missing or not 3 to 30 letters, numbers, dots, or underscores | Show the username rule |
| 4b | Full name or email is missing, or email is not valid | Show "Full name is required" / "A valid email address is required" |
| 4c | Password is shorter than 8 characters | Show the password strength rule |
| 4d | Password and confirmation differ | Show "Password and confirmation do not match" |
| 4e | Role is Renter but no renter is linked, or the linked renter already has a login | Show "Renter accounts must be linked to a renter record without an existing login" |
| 5a | Username or email already exists | Show "A user with that username or email already exists" |
| 6a | Database error | Roll back and show a safe general message |
| 3a | Property Manager selects **Cancel** | Return to the Users list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select + Add User]
        D[Enter account details] --> E[Select Save User]
    end
    subgraph SYS["System"]
        C[Display Add User form]
        F[Verify CSRF token and validate values]
        G{Valid and unique?}
        H[Show correction message]
        I[Hash password and insert user]
        J[Display Users list with new user]
        K([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> K
```

## Business rules

- BR-07: passwords are stored only as `password_hash` output, never plain text.
- BR-09: a Renter account must link to exactly one renter record, and a renter record can have at most one login.
- The Users set is the "user management CRUD" the final rubric requires.

## Screens

- `docs/screens/04-add-user.png` (Add User form, `user/add-user.php`)
- `docs/screens/03-users.png` (Users list after save)

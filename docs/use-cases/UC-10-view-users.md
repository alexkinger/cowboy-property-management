# UC-10 View Users

## Specification

| Element | Specification |
|---|---|
| Name | View Users |
| Goal | See every login account, who it belongs to, its role and status, so accounts can be audited and managed |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **Users** in the sidebar |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The user list is displayed, optionally narrowed by search text or role |
| Failure outcome | A non-Admin user is sent to the Not Authorized page |

## Main success scenario

1. Property Manager selects **Users**.
2. System checks the session and the Admin role.
3. System queries `users` joined to `renters` and displays username, full name, email, role, status, linked renter, and Edit / Delete actions for each account.
4. Property Manager optionally types a search term (username, name, or email) or picks a role filter.
5. System re-runs the query with the filters and redisplays the list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Session is missing or expired | Redirect to Login |
| 2b | Logged-in user is a Renter | Redirect to the Not Authorized page |
| 5a | No accounts match the filters | Show "No users match your search." row |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Select Users]
        F[Enter search or pick role filter]
    end
    subgraph SYS["System"]
        C{Logged in and Admin?}
        X[Redirect to Login or Not Authorized]
        D[Query users JOIN renters]
        E[Display user list]
        G[Re-query with filters]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E --> F --> G --> E
    E --> Z
```

## Screens

- `docs/screens/03-users.png` (Users list with search and role filter, `user/users.php`)

# UC-07 Update Maintenance Request

## Specification

| Element | Specification |
|---|---|
| Name | Update Maintenance Request |
| Goal | Move a request through Pending, In progress, and Completed, and correct the issue or description, so renters can see progress |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the pencil icon on the request list or **Edit** on request details |
| Precondition | Property Manager is logged in with the Admin role; the request exists |
| Success outcome | The changes are saved and the list shows the new status |
| Failure outcome | The form remains visible with the entered values and specific correction messages |

## Main success scenario

1. Property Manager selects **Edit** for a request.
2. System displays the Edit Request form prepopulated with the current values.
3. Property Manager changes the status, issue, or description (unit and submit date are read-only).
4. Property Manager selects **Save Request**.
5. System verifies the CSRF token and validates the submitted values.
6. System updates the request, stamping today's date as the completed date when status becomes Completed (and clearing it if the request is reopened), and returns to the request list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 1a | Actor is a Renter (BR-04) | Redirect to the Not Authorized page; renters see no Edit button |
| 2a | Request id in the URL does not exist | Show "Request not found" (404) |
| 5a | Issue summary is missing | Show "A short issue summary is required" |
| 5b | Status is not Pending, In progress, or Completed | Show "Choose a valid status" |
| 5c | Database error | Show a safe general message |
| 3a | Property Manager selects **Cancel** | Return to the request list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager"]
        A([Start]) --> B[Select Edit on a request]
        E[Change status or fields] --> F[Select Save Request]
    end
    subgraph SYS["System"]
        C{Request exists?}
        X[Show request not found]
        D[Display form with current values]
        G[Validate values]
        H{Valid?}
        I[Show correction messages]
        J[Save changes]
        K[Display request list]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E
    F --> G --> H
    H -- No --> I --> E
    H -- Yes --> J --> K --> Z
```

## Wireframes and screens

- Wireframe: `docs/wireframes/06-submit-maintenance-request.png` (same form as Submit, prepopulated, status editable)
- Final screen: `docs/screens/25-edit-request.png` (`maintenance/edit-maintenance.php`)

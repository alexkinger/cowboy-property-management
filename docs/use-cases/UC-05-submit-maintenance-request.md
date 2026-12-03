# UC-05 Submit Maintenance Request

## Specification

| Element | Specification |
|---|---|
| Name | Submit Maintenance Request |
| Goal | Report a problem with a unit so the property manager can get it fixed |
| Primary actor | Renter (a Property Manager may also submit on a renter's behalf) |
| Trigger | Actor selects **+ New Request** on the Maintenance Requests page |
| Precondition | Actor is logged in. A Renter must have an active lease; the request is filed against that unit |
| Success outcome | The request is saved with status Pending and appears in the request list |
| Failure outcome | The form remains visible with specific correction messages |

## Main success scenario

1. Actor selects **+ New Request**.
2. System displays the New Maintenance Request form. For a Renter the unit is fixed to the unit on their active lease; a Property Manager chooses the unit from a list.
3. Actor enters a short issue summary and a description.
4. Actor selects **Submit Request**.
5. System verifies the CSRF token and validates the submitted values.
6. System inserts the request with status Pending, today's date, and the renter id (the Renter's own, or the unit's current renter when a Property Manager files it) and returns to the request list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Renter has no active lease | Show "No active lease is linked to your account" and no form |
| 5a | Unit is not a valid unit (Property Manager) | Show "Choose a valid unit" |
| 5b | Issue summary is missing | Show "A short issue summary is required" |
| 5c | Description is shorter than 10 characters | Show "Describe the problem using at least 10 characters" |
| 5d | Database error | Show a safe general message |
| 3a | Actor selects **Cancel** | Return to the request list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph ACT["Renter / Property Manager"]
        A([Start]) --> B[Select + New Request]
        D[Enter issue and description, choose unit if Admin] --> E[Select Submit Request]
    end
    subgraph SYS["System"]
        C[Display request form, unit fixed for Renter]
        F[Verify CSRF token and validate]
        G{Valid?}
        H[Show correction messages]
        I[Insert request as Pending with renter id]
        J[Display request list]
        Z([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> Z
```

## Wireframes and screens

- Wireframes: `docs/wireframes/06-submit-maintenance-request.png` (request form), `docs/wireframes/05-maintenance-requests.png` (list after save)
- Final screens: `docs/screens/24-add-request-renter.png` (`maintenance/add-maintenance.php` as Renter, unit locked), `docs/screens/33-maintenance-renter.png` (renter's own list)

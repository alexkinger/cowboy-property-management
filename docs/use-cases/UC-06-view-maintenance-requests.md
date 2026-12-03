# UC-06 View Maintenance Requests

## Specification

| Element | Specification |
|---|---|
| Name | View Maintenance Requests |
| Goal | Track the status of maintenance requests and open one for full details |
| Primary actor | Property Manager (sees all requests); Renter (sees only requests for their own unit) |
| Trigger | Actor selects **Maintenance** in the sidebar, or **View Request** on the dashboard |
| Precondition | Actor is logged in |
| Success outcome | The request list is displayed, filtered by role; selecting a request shows its details |
| Failure outcome | "Request not found" if the id does not exist; the Not Authorized page if a Renter opens another renter's request |

## Main success scenario

1. Actor selects **Maintenance**.
2. System queries `maintenance_requests` JOIN `units`, `properties`, LEFT JOIN `renters` and displays request, property / unit, renter, issue, status, date submitted, and actions. Renters see only requests with their own renter id.
3. Actor optionally searches by issue, unit, or property, or filters by status.
4. Actor selects **View** on a request.
5. System displays the request details: unit, submitted by, issue, description, status, date submitted, and date completed.
6. Property Manager may select **Edit** (UC-07) or **Delete** (UC-08). Renter selects **Back**.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | No requests exist for this actor | Show an empty list message and the **+ New Request** button |
| 3a | Search or filter has no matches | Show "No requests found." row |
| 5a | Request id in the URL does not exist | Show "Request not found" (404) |
| 5b | Renter opens a request that is not theirs (BR-05) | Redirect to the Not Authorized page |

## Activity diagram

```mermaid
flowchart TD
    subgraph ACT["Renter / Property Manager"]
        A([Start]) --> B[Select Maintenance]
        D[Optionally search or filter] --> E[Select View on a request]
        H[Choose Back, Edit, or Delete]
    end
    subgraph SYS["System"]
        C[Display request list for actor's role]
        F{Request exists and actor allowed?}
        G[Display request details]
        X[Show request not found]
        Z([End])
    end
    B --> C --> D
    E --> F
    F -- No --> X --> Z
    F -- Yes --> G --> H --> Z
```

## Wireframes and screens

- Wireframes: `docs/wireframes/05-maintenance-requests.png` (list), `docs/wireframes/02-dashboard.png` (recent requests panel), `docs/wireframes/09-request-details.png` (details)
- Final screens: `docs/screens/22-maintenance-admin.png` (`maintenance/maintenance.php` as Admin), `docs/screens/33-maintenance-renter.png` (same page as Renter, own requests only), `docs/screens/23-request-details.png` (`maintenance/request-details.php`)

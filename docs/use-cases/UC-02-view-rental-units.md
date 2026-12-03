# UC-02 View Rental Units

## Specification

| Element | Specification |
|---|---|
| Name | View Rental Units |
| Goal | See which units exist, their status, and who lives in them, and open one unit for full details |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **Units** in the sidebar |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The unit list is displayed; selecting a unit shows its details |
| Failure outcome | A non-Admin user is sent to the Not Authorized page; a "Unit not found" message is shown if the selected unit does not exist |

## Main success scenario

1. Property Manager selects **Units**.
2. System checks the session and the Admin role, queries `units` JOIN `properties` LEFT JOIN the active `leases` and `renters`, and displays unit number, property, bed / bath, rent, status, current renter, and actions.
3. Property Manager optionally types in the search box to narrow the list.
4. Property Manager selects **View** on a unit.
5. System displays the unit details: unit, property, status, current renter (linked to the lease), bed, bath, rent, notes, and the unit's recent maintenance requests.
6. Property Manager selects **Back to units**, **Edit** (UC-03), or **Delete** (UC-04).

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | No units exist | Show an empty list message and the **+ Add Unit** button |
| 3a | Search has no matches | Show "No units match your search." row |
| 1a | Logged-in user is a Renter | Redirect to the Not Authorized page |
| 5a | Unit id in the URL does not exist | Show "Unit not found" (404) |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager"]
        A([Start]) --> B[Select Units]
        D[Optionally search] --> E[Select View on a unit]
        H[Choose Back, Edit, or Delete]
    end
    subgraph SYS["System"]
        C[Display unit list]
        F{Unit exists?}
        G[Display unit details]
        X[Show Unit not found]
        K([End])
    end
    B --> C --> D
    E --> F
    F -- No --> X --> K
    F -- Yes --> G --> H --> K
```

## Wireframes and screens

- Wireframes: `docs/wireframes/03-unit-management.png` (unit list), `docs/wireframes/07-unit-details.png` (unit details)
- Final screens: `docs/screens/07-units.png` (`unit/units.php`), `docs/screens/08-unit-details.png` (`unit/unit-details.php`)

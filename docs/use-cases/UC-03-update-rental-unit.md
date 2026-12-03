# UC-03 Update Rental Unit

## Specification

| Element | Specification |
|---|---|
| Name | Update Rental Unit |
| Goal | Correct or change a unit's details (rent, status, bedrooms, notes) so records stay accurate |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects the pencil icon on the unit list or **Edit** on unit details |
| Precondition | Property Manager is logged in with the Admin role; the unit exists |
| Success outcome | The changes are saved and the unit list reflects them |
| Failure outcome | The form remains visible with the entered values and specific correction messages |

## Main success scenario

1. Property Manager selects **Edit** for a unit.
2. System displays the Edit Unit form prepopulated with the current values.
3. Property Manager changes one or more fields.
4. Property Manager selects **Save Unit**.
5. System verifies the CSRF token and validates the submitted values.
6. System updates the unit row and returns to the unit list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 2a | Unit id in the URL does not exist | Show "Unit not found" (404) |
| 5a | Property is not one of the existing properties | Show "Choose a valid property" |
| 5b | Unit number is missing | Show "Unit number is required" |
| 5c | Monthly rent is not a positive amount | Show "Enter a valid monthly rent amount" |
| 5d | Status is not Vacant, Occupied, or Unavailable | Show "Choose a valid status" |
| 5e | Database error | Show a safe general message |
| 3a | Property Manager selects **Cancel** | Return to the unit list with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager"]
        A([Start]) --> B[Select Edit on a unit]
        E[Change fields] --> F[Select Save Unit]
    end
    subgraph SYS["System"]
        C{Unit exists?}
        X[Show Unit not found]
        D[Display form with current values]
        G[Validate values]
        H{Valid?}
        I[Show correction messages]
        J[Save changes]
        K[Display unit list]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E
    F --> G --> H
    H -- No --> I --> E
    H -- Yes --> J --> K --> Z
```

## Notes

The proposal says unit management will "associate residents with their assigned units." In the ERD this happens through LEASE (renter_id, unit_id), not a field on the unit form, so the Current Renter on the unit list is read from the active lease. Unit status is also kept in step with leases automatically: saving an Active lease sets the unit Occupied and ending a lease sets it Vacant (UC-17, UC-19). Unavailable is the manual status for a unit that is off the market.

## Wireframes and screens

- Wireframe: `docs/wireframes/04-add-edit-unit.png` (same form as Add, prepopulated)
- Final screen: `docs/screens/10-edit-unit.png` (`unit/edit-unit.php`)

# UC-01 Add Rental Unit

## Specification

| Element | Specification |
|---|---|
| Name | Add Rental Unit |
| Goal | Record a new rental unit so it can be leased and tracked |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager selects **+ Add Unit** on the dashboard or the Unit Management page |
| Precondition | Property Manager is logged in with the Admin role; the property the unit belongs to already exists |
| Success outcome | The unit is saved and appears in the unit list |
| Failure outcome | The form remains visible with specific correction messages |

## Main success scenario

1. Property Manager selects **+ Add Unit**.
2. System displays the Add Unit form.
3. Property Manager chooses the property from the list and enters unit number, bedrooms, bathrooms, monthly rent, status, and optional notes.
4. Property Manager selects **Save Unit**.
5. System verifies the CSRF token and validates the submitted values.
6. System inserts the unit row and returns to the unit list showing the new unit.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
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
        A([Start]) --> B[Select + Add Unit]
        D[Enter unit details] --> E[Select Save Unit]
    end
    subgraph SYS["System"]
        C[Display Add Unit form]
        F[Validate values]
        G{Valid?}
        H[Show correction messages]
        I[Save unit]
        J[Display unit list with new unit]
        K([End])
    end
    B --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> K
```

## Notes

The proposal says unit management will "associate residents with their assigned units." In the ERD this happens through LEASE (renter_id, unit_id), not a field on the unit form, so the Current Renter shown on the unit list and unit details is read from the active lease (UC-17 Add Lease).

## Wireframes and screens

- Wireframe: `docs/wireframes/04-add-edit-unit.png` (Add / Edit Unit form), `docs/wireframes/03-unit-management.png` (unit list after save)
- Final screens: `docs/screens/09-add-unit.png` (`unit/add-unit.php`), `docs/screens/07-units.png`

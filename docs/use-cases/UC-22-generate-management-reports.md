# UC-22 Generate Management Reports (interactive use case 2)

## Specification

| Element | Specification |
|---|---|
| Name | Generate Management Reports |
| Goal | Give the Property Manager the three reports the project description asks for (monthly rental collection per property, overdue renters with amounts owed, maintenance by status) plus a live KPI dashboard, all computed from current data |
| Primary actor | Property Manager (Admin role) |
| Trigger | Property Manager logs in (dashboard) or selects **Reports** in the sidebar |
| Precondition | Property Manager is logged in with the Admin role |
| Success outcome | The dashboard KPIs and the three reports are displayed from live queries; changing the month redraws the collection report |
| Failure outcome | A non-Admin user is sent to the Not Authorized page |

Entities connected: PROPERTY, UNIT, LEASE, PAYMENT, RENTER, MAINTENANCE_REQUEST. This is the "sales report" style use case from the rubric: every figure is an aggregate across joined tables, and no report value is stored.

## Main success scenario

1. Property Manager logs in. System displays the dashboard KPIs: total units, occupancy percent, vacant units, rent collected this month, overdue renter count, open maintenance requests, plus the five most recent requests and the overdue rent list.
2. Property Manager selects **Reports**.
3. System displays **Monthly Rental Collection by Property** for the current month: for each property, active leases, expected rent (sum of active lease rents), collected (sum of payments for that month, JOIN payments, leases, units), collection rate, and totals.
4. Property Manager optionally changes the **Month** picker.
5. System re-runs the collection query for that month.
6. System displays **Overdue Renters**: each active lease whose paid-through month is behind the current month, with renter, email, property / unit, paid through, months owed, amount owed, and a total. Each row links to the renter.
7. System displays **Maintenance Report**: counts of Pending, In progress, and Completed requests and the list of open items (request, property / unit, issue, status, submitted), each linking to the request.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 1a | Session missing or expired | Redirect to Login |
| 1b | Logged-in user is a Renter | Dashboard shows the renter's own lease balance and requests instead; **Reports** is not in the sidebar and opening it directly shows Not Authorized |
| 4a | Month value is not a valid YYYY-MM | Ignore it and use the current month |
| 6a | No renter is behind | Show "No renters are overdue. Nice." row |
| 7a | No open requests | Show "No open maintenance requests." row |

## Activity diagram

```mermaid
flowchart TD
    subgraph PM["Property Manager (Admin)"]
        A([Start]) --> B[Log in or select Reports]
        F[Change month or follow a row link]
    end
    subgraph SYS["System"]
        C{Logged in and Admin?}
        X[Redirect to Login or Not Authorized]
        D[Run KPI, collection, overdue, and maintenance queries]
        E[Display dashboard KPIs and three reports]
        G{Action?}
        H[Re-run collection query for chosen month]
        I[Open renter or request details]
        Z([End])
    end
    B --> C
    C -- No --> X --> Z
    C -- Yes --> D --> E --> F --> G
    G -- Month --> H --> E
    G -- Row link --> I --> Z
    E --> Z
```

## Report definitions

| Report | Source tables | Calculation |
|---|---|---|
| KPI: Occupancy | units | Occupied / total units |
| KPI: Collected this month | payments | SUM(amount) WHERE period = current month |
| KPI: Overdue renters | leases, payments, renters | Count of active leases with months owed > 0 |
| KPI: Open requests | maintenance_requests | COUNT WHERE status <> Completed |
| Monthly rental collection | properties, units, leases, payments | Expected = SUM(active lease rent) per property; Collected = SUM(payments.amount) for the month per property; Rate = Collected / Expected |
| Overdue renters | leases, renters, units, properties, payments | Months owed = months from lease start through current month with no payment; Amount = months owed x monthly rent |
| Maintenance report | maintenance_requests, units, properties | COUNT by status; open items where status <> Completed |

## Screens

- `docs/screens/02-dashboard-admin.png` (KPI dashboard, `index.php` as Admin)
- `docs/screens/31-reports.png` (Reports page, `reports/reports.php`)
- `docs/screens/32-dashboard-renter.png` (renter dashboard for comparison)

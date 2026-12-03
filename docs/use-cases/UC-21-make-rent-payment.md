# UC-21 Make Rent Payment (interactive use case 1)

## Specification

| Element | Specification |
|---|---|
| Name | Make Rent Payment |
| Goal | Pay (renter) or record (Property Manager) one month of rent against a lease so the renter's balance, the lease's payment history, and the collection and overdue reports all update together |
| Primary actor | Renter (Renter role); Property Manager (Admin role) when recording a check or cash payment at the office |
| Trigger | Renter selects **Make a Payment** on the dashboard or My Lease & Payments; Property Manager selects **+ Record Payment** on lease details or the Payments page |
| Precondition | User is logged in; the renter has an active lease (or the Property Manager has chosen one); the lease has at least one unpaid rent month up to the current month |
| Success outcome | A payment row is inserted for the chosen month; the balance due on the dashboard and My Lease & Payments drops; the payment appears in the lease's history, the admin Payments page, and the monthly collection report |
| Failure outcome | The form remains visible with a specific message and no payment is recorded |

Entities connected: PAYMENT, LEASE, RENTER, UNIT, PROPERTY, USER (recorded_by). This is the "shopping cart" style use case from the rubric: it reads from several entities to build the offer (lease, rent, unpaid months) and writes a transaction row that changes what every other screen reports.

## Main success scenario

1. Renter opens **My Lease & Payments**. System shows the lease (unit and address, term, rent, deposit), the balance due with the months owed, and the payment history.
2. Renter selects **Make a Payment**.
3. System finds the renter's active lease (JOIN leases, units, properties), computes the unpaid months from lease start to the current month minus months already in `payments`, and displays the payment form offering only those months, with the rent amount and a method list (Online, Check, Cash).
4. Renter chooses the rent month and method, confirms the amount, and selects **Submit Payment**.
5. System verifies the CSRF token, confirms the month is still unpaid for this lease and the amount equals the monthly rent.
6. System inserts the payment (lease, period, today's date, amount, method, recorded_by = logged-in user).
7. System returns to My Lease & Payments; the balance due and payment history reflect the payment.

Admin variation: Property Manager opens **Record Payment**, picks an active lease from a list (renter, property, unit, rent), and steps 3 to 7 run for that lease, returning to the Payments list.

## Alternative flows

| Branch | Condition | System response |
|---|---|---|
| 3a | Renter has no active lease | Show "No active lease is linked to your account. Contact the office." |
| 3b | Every month through the current month is already paid | The month list is empty and the form explains there is nothing due |
| 5a | Month is not in the unpaid list (already paid, outside the term, or tampered with) | Show "Choose an unpaid rent month for this lease" |
| 5b | Amount does not equal the monthly rent (BR-15) | Show "Payment amount must equal the monthly rent ($X)" |
| 5c | Method is not Online, Check, or Cash | Show "Choose a payment method" |
| 2a | Property Manager has not chosen a lease yet | Show "Choose a lease first" |
| 4a | User selects **Cancel** | Return to the payments page with no change |

## Activity diagram

```mermaid
flowchart TD
    subgraph R["Renter or Property Manager"]
        A([Start]) --> B[Open My Lease and Payments or Record Payment]
        D[Choose rent month and method] --> E[Select Submit Payment]
    end
    subgraph SYS["System"]
        B2{Active lease found?}
        X[Show no active lease message]
        C[Compute unpaid months and display payment form]
        F[Verify CSRF token and validate month and amount]
        G{Valid?}
        H[Show correction message]
        I[Insert payment row]
        J[Display payments page with new balance and history]
        Z([End])
    end
    B --> B2
    B2 -- No --> X --> Z
    B2 -- Yes --> C --> D
    E --> F --> G
    G -- No --> H --> D
    G -- Yes --> I --> J --> Z
```

## Business rules

- BR-15: one payment covers exactly one rent month and must equal the lease's monthly rent. Partial payments are not accepted.
- BR-16: a rent month can be paid once per lease. The unpaid-month list and the server check both enforce it.
- BR-05 (scoping): a renter can only see and pay their own lease; the lease is looked up from the session's renter id, not from the URL.
- Months owed = months from lease start through the current month that have no payment row. This single rule drives the balance due, the overdue renters report, and the dashboard KPI, so they always agree.

## Screens

- `docs/screens/28-payments-renter.png` (My Lease & Payments, `payment/payments.php` as Renter)
- `docs/screens/29-make-payment-renter.png` (Make a Payment form as Renter, `payment/make-payment.php`)
- `docs/screens/30-record-payment-admin.png` (Record Payment as Admin for a chosen lease)
- `docs/screens/27-payments-admin.png` (Payments list as Admin with rent month filter)
- `docs/screens/18-lease-details.png` (payment history on the lease)

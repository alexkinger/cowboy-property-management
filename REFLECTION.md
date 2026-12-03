# Reflection: Objectives, Ethics, and Critical Thinking

Cowboy Property Management, IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

Updated for the final submission. The midterm version covered the front-end pages only; this version covers the finished system with its database, login, roles, five CRUD sets, and two interactive use cases.

## Is the business objective achieved?

Our proposal set the objective as making property management "more organized, efficient, and user-friendly" by letting property managers manage units, renters, leases, and maintenance requests in one place, and giving renters access to their own rental information. Against the project description's list:

| Objective from the description | What the system does |
|---|---|
| Track properties and units, rented and available | Units CRUD with status; dashboard shows total, occupied percent, and vacant count from live queries |
| Track renters and prospective renters | Renters CRUD with Prospect / Active / Former status; status updates itself when a lease is signed |
| Track leases and payments / overdue fees | Leases CRUD; one payment row per rent month; balance due and months owed computed on every page that shows a lease |
| Track maintenance requests | Maintenance CRUD; renters file against their own unit; admin moves status and the completion date is stamped |
| Employee records | Admin user accounts |
| Renter: personal information, lease and account, make payments | My Profile, My Lease & Payments, Make a Payment, all scoped to the logged-in renter |
| KPI dashboard, monthly collection per property, overdue renters, maintenance report | Reports page and dashboard, all aggregates across joined tables, month selectable |
| Login and user management | `password_verify`, sessions with idle timeout, CSRF tokens, Admin and Renter roles, Not Authorized page, Users CRUD |

What is not built: online card processing (payments are recorded, not charged), file attachments on requests, email notifications, and a properties CRUD (properties are seeded reference data because the proposal scoped five sets and properties change rarely). None of these were in the proposal. The rental process the description asks us to make "more effective and efficient" is covered end to end: prospect, lease, move-in, rent, repairs, move-out.

## How we used ethics

**Least privilege by default.** Two roles exist and every page declares which may open it. A renter never sees another renter's lease, balance, or request, and the renter id comes from the session, not the URL, so changing `?request_id=` to someone else's number lands on the Not Authorized page. Admin pages are not merely hidden from the sidebar; they are refused server-side.

**Protecting credentials.** Passwords are stored only as `password_hash` output and checked with `password_verify`. The login page gives one message for a wrong username or a wrong password so an attacker cannot enumerate accounts. Deactivating a user ends their access on the next request, without deleting their history.

**Honest money.** Rent is a renter's biggest monthly expense, so the payment flow is strict on purpose: one payment covers exactly one month, the amount must equal the rent, a month can be paid once, and only unpaid months are offered. The balance due, the overdue report, and the collection report are all computed from the same rule, so a renter and the office always see the same number.

**Keeping history instead of erasing it.** Every delete page blocks when a record has history and tells the user the right alternative (mark the unit Unavailable, set the renter Former, end the lease, deactivate the user). Delete is reserved for mistakes and duplicates. A completed repair stays Completed; it is not removed to make the list look cleaner.

**No surprises on destructive actions.** Delete always goes through a confirmation page that shows the record, with Cancel as the safe default. The two guards on user management (you cannot delete yourself, and you cannot remove the last active admin) exist so one click cannot lock the company out of its own system.

**Disclosing AI use.** `AI-use.txt` records where AI tools were used, what was kept, and what was rejected. All generated code was reviewed and tested before it was committed.

**Accessibility.** Every input has a visible label tied by `for` / `id`, icon-only actions carry `title` or `aria-label`, and status badges carry text as well as colour, so status never depends on colour alone. The only JavaScript is the Bootstrap bundle and auto-submit on the filter controls; every form still posts normally without it.

## How we used critical thinking

**Reworking the ERD when the build exposed gaps.** The suggested ERD had an EMPLOYEE table and a single LEASE `period` field. When we built the pages, EMPLOYEE duplicated the login table and `period` could not answer "how many months does this renter owe?" We merged employees into users with a role, replaced `period` with start and end dates, and keyed payments on the rent month. Every change is listed in `docs/erd.md` with the reason.

**Deriving instead of storing where it matters.** Balance due, months owed, occupancy, and collection rate are computed on each request from leases and payments rather than stored, so they cannot drift. Where we do store a status (unit Occupied, renter Active) it is written in the same transaction as the lease change that caused it, so the stored value and the derived truth cannot disagree either.

**Designing the delete rules around the business, not the database.** It would have been simpler to let every delete cascade. We asked what a property manager would actually want after a renter moves out, and the answer is to keep the lease and payment history and change a status. That decision shaped six pages and three business rules.

**Validating twice.** The browser gets `required`, `type="number"`, `min`, and `maxlength` for fast feedback, but every rule is re-checked in PHP against the database (unpaid months, available units, unique emails, last admin) because the client can be bypassed. CSRF tokens are verified on every POST.

**Testing the whole flow, not one page.** The manual test script (`docs/manual-test-script.md`) walks the rubric in order: sign a lease and watch the unit flip to Occupied and the dashboard occupancy change; pay a month as the renter and watch the balance, the lease history, the admin Payments page, and the report all update. Checking the stored data and the dependent pages after each action, not just the page that was submitted, is what the Module 10 material calls verifying the UI and the data.

**Keeping the scope honest.** The proposal named two CRUD sets for the midterm and the rubric asks for five plus two interactive use cases for the final. We built exactly that set, chose renters and leases because they connect the existing units and payments, and left properties as reference data rather than padding the count with a sixth CRUD set that the business rarely touches.

**Reviewing AI output instead of trusting it.** Generated scaffolding was checked line by line against the Week 7 and Lab 7 patterns the course taught (PDO prepared statements, `includes/` templates, `security/` helpers). Where the output drifted from those patterns it was rewritten, and two leftover files from an earlier lab were caught and removed in review.

# Cowboy Property Management: Change and Test Report (Dec 4)

Dec 4, 2026 · @Christian Sorensen

Three fixes were made to the updated project (the zip from Dec 4, 9:51 PM): stricter email validation, a readable "View" button on hover, and maintenance sorted by request number. After the fixes, all 276 automated checks pass (157 site-wide plus 119 on Renters, Maintenance and Reports), and no PHP warnings appear in the server log.

## What changed

Eight files changed; nothing else in the project was touched. Every email form now uses one shared check, so the rule lives in a single place.

| Fix | File | Change |
| --- | --- | --- |
| Email validation | security/validation.php | New validateEmail(): length limit, PHP syntax check, each part of the domain letters/digits/hyphens (no hyphen at either end), and the ending must be on the ALLOWED\_EMAIL\_TLDS list (com, net, org, edu, gov, mil, info, biz, us, ca, uk). |
| Email validation | renter/add-renter.php, renter/edit-renter.php | Replaced the old filter\_var check with validateEmail(). |
| Email validation | user/add-user.php, user/edit-user.php, user/profile.php | Same replacement, so users and profiles follow the same rule as renters. |
| View button | css/styles.css | New .btn-outline-primary rule. The existing .btn reset made the hover background match the white row, so Bootstrap's white hover text vanished. Hover is now white on purple. |
| Maintenance order | maintenance/maintenance.php | ORDER BY m.request\_id DESC instead of submit date first, so the list follows the REQ number in the first column. Change DESC to ASC to put REQ-001 on top. |

The old check accepted test@email.co, test@email.c, x@email.xyz and x@email.c0m. All four are now rejected. To allow `.co` again, add 'co' to ALLOWED\_EMAIL\_TLDS.

## Test results

Every check was written against the intended behavior, then run on the Dec 4 project without the fixes and again with them. Reports totals were compared with figures recomputed independently from the database.

| Area | Checks | Without fixes | With fixes |
| --- | --- | --- | --- |
| Email rules on all 5 forms, creation order, maintenance order, renter limits, hover contrast | 157 | 131 pass, 26 fail | 157 pass |
| Renters, admin: list, search, status filter, view, add, edit, delete | 37 | 36 pass, 1 fail (.co accepted) | 37 pass |
| Maintenance, admin: list, search, filter, create, view, edit, delete | 30 | 29 pass, 1 fail (wrong order) | 30 pass |
| Maintenance, renter: own requests only, create, blocked edit/delete | 17 | 17 pass | 17 pass |
| Reports: totals, overdue, maintenance counts, month picker, access | 16 | 16 pass | 16 pass |
| Access control: renter and logged-out visitors, logout | 18 | 18 pass | 18 pass |
| PHP warnings in the server log | 1 | 1 pass | 1 pass |

What the checks cover beyond the happy path:

- **Security:** every state-changing form refuses a POST without a CSRF token and saves nothing; SQL-injection text in search boxes and report filters returns no extra rows; HTML typed into names, issues and descriptions is shown escaped.
- **Ownership:** a renter sees only their own maintenance requests, is redirected away from other renters' requests, and forged edit or delete POSTs change nothing.
- **Reports:** expected rent, collected rent, overdue renters, overdue dollars and the Pending / In progress / Completed counts all equal the independent calculation, and bad month values fall back to the current month.
- **Deletes:** a renter with a lease, request or login is blocked with a message; one with no records is deleted after a confirmation page.

## Behavior to know about

None of these are bugs, and none were changed. They are worth knowing before the recording or the code review.

- **Dates are in UTC.** New requests get their submit date from SQLite's date('now'), and completed dates come from PHP. Both use UTC here, so a request filed after about 5 PM Mountain time in winter is stamped with the next day. To stamp local dates, set date\_default\_timezone\_set('America/Denver') and pass the date from PHP instead of using date('now'). Say so if you want that change.
- **Creation order is renter first, then user.** A Renter login must link to an existing renter that has no login yet. Admin users need no renter. A renter with no active lease can log in but sees a "No active lease" message instead of the request form.
- **Renters cannot edit or delete maintenance requests.** The pages redirect to the unauthorized page, even for the renter's own request. This matches the use cases and your notes.
- **Requests filed by an admin have no renter.** They show "Staff" as the submitter and are not visible to any renter.
- **Renters with records cannot be deleted.** The page explains this and suggests setting the status to Former.
- **Inactive accounts cannot log in** (rfletcher and mdiaz in the seed data), even with the right password.
- **Emails are trimmed and lower-cased** before they are checked and stored, so Val@Email.com and val@email.com count as the same renter.
- **Seed payments follow the current month** (new in this version), so the overdue totals on Reports change each month. The tests recompute them from the database, so they stay correct.

## How to apply the patch

1. From the project root, run `git apply cowboy-validation-hover-order-fixes.patch`. It was checked against the Dec 4 version and applies cleanly.
2. If your repo has moved on and the patch fails, copy the 8 files from cowboy-property-management-fixed.zip instead.
3. Run `php db/init-db.php` if you unzip a fresh copy, then `php -S localhost:8000` and try a renter with the email test@email.co. It should be rejected.

# Design Documents, Final Submission

Cowboy Property Management, IS 6465 Group 3: Alex King, Christian Sorensen, Nasly Gamboa

Updated from the midterm submission to cover the final system: five CRUD sets (20 use cases), two interactive use cases, login / session / role security, and the SQLite database the pages run on.

| Deliverable (rubric line 1) | Location |
|---|---|
| Use case model | [use-case-model.md](use-case-model.md), image: [diagrams/use-case-model.png](diagrams/use-case-model.png) |
| Use case documents (22) | [use-cases/](use-cases/) UC-01 through UC-22 |
| Activity diagrams (22) | Inside each use case document, images: [diagrams/UC-NN-activity.png](diagrams/) |
| Wireframes | [wireframes/](wireframes/), 10 Figma frames from the midterm (units, maintenance, login, dashboard) |
| Final screens | [screens/](screens/), 35 screenshots of the finished pages as Admin and as Renter, one or more per use case |
| ERD | [erd.md](erd.md), image: [diagrams/erd.png](diagrams/erd.png). Instructor's suggested ERD for comparison: [suggested-erd-instructor.png](suggested-erd-instructor.png) |
| CRUD checklist | `Group 3-project CRUD checklist v 1.0.docx` (blank, 20 rows in the order below) and the copy checked by another group, submitted alongside this folder |
| Business objective and ethics / critical thinking | [../REFLECTION.md](../REFLECTION.md) |
| Use case list for peer checking | [final-use-cases.md](final-use-cases.md) |
| Manual test script | [manual-test-script.md](manual-test-script.md) |

## Use case sets (checklist order)

| # | Set | Actor | Use cases | Pages |
|---|---|---|---|---|
| 1 | Users (user management) | Admin | UC-09 Add, UC-10 View, UC-11 Update, UC-12 Delete | `user/` |
| 2 | Units | Admin | UC-01 Add, UC-02 View, UC-03 Update, UC-04 Delete | `unit/` |
| 3 | Renters | Admin | UC-13 Add, UC-14 View, UC-15 Update, UC-16 Delete | `renter/` |
| 4 | Leases | Admin | UC-17 Add, UC-18 View, UC-19 Update, UC-20 Delete | `lease/` |
| 5 | Maintenance requests | Admin and Renter | UC-05 Submit, UC-06 View, UC-07 Update, UC-08 Delete | `maintenance/` |
| I1 | Make Rent Payment | Renter and Admin | UC-21 | `payment/` |
| I2 | Generate Management Reports | Admin | UC-22 | `reports/`, `index.php` |

## Wireframes versus final screens

The Figma wireframes were drawn before any code existed and were the design input for the midterm pages. The final pages were built from them; where the finished page differs (status dropdowns instead of free text, renter column read from the lease, search and filter bars, blocked-delete explanations) the use case document notes it. For the three sets added after the midterm (users, renters, leases) and the two interactive use cases, the pages were built directly on the same layout and components as the midterm pages, and the screenshots in `screens/` are the design record. Each use case document lists both the wireframe it came from, where one exists, and the final screen.

## Tools

Wireframes were drawn in Figma. The use case model, activity diagrams, and ERD are written in Mermaid so they render directly on GitHub and stay in version control next to the code; PNG exports are in `diagrams/` for the Canvas zip and the PDF. Screens were captured from the running application (PHP 8.3 built-in server, SQLite) at 1280 x 900.

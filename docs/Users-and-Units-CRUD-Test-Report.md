# Cowboy Property Management: Functional Testing and Verification Report

**Author:** Nasly Gamboa  
**Date:** December 5, 2026  
**Project:** IS 6465 – Group 3 Final Project  
**Testing Method:** Manual Functional Testing and Code Verification

## 1. Testing Overview

Manual functional testing was conducted on the User Management
and Unit Management modules to verify that the implemented
functionality aligns with the documented use cases and final
project requirements.

Testing included:

- Create, Read, Update, and Delete (CRUD) operations.
- Input validation and error handling.
- Authorization and business rule verification.
- SQL and database verification (Rubric Section 6).
- Code and folder organization (Rubric Section 7).

## 2. Testing Environment

- GitHub Codespaces
- PHP
- SQLite
- PDO database connection
- Web browser
- Main branch prior to final integration
- nasly-testing branch for testing documentation

## 3. User Management CRUD

### UC-09: Add User

| Test | Actual Result | Status |
|---|---|---|
| Create a user with valid information | User successfully created | PASS |
| Submit mismatched passwords | Password mismatch error displayed | PASS |
| Submit duplicate username and email | Duplicate user error displayed | PASS |

The application correctly displayed validation messages
when invalid information was submitted.

### UC-10: View Users

| Test | Actual Result | Status |
|---|---|---|
| Access User Management | User management interface displayed | PASS |
| View existing users | Existing user records displayed | PASS |

### UC-11: Update User

| Test | Actual Result | Status |
|---|---|---|
| Edit an existing user | User information successfully updated | PASS |
| Verify updated information | Updated information displayed | PASS |

### UC-12: Delete User

| Test | Actual Result | Status |
|---|---|---|
| Open deletion confirmation | Confirmation page displayed | PASS |
| Delete temporary test user | User successfully deleted | PASS |

### User Management Summary

All four User Management use cases passed the completed
manual functional walkthroughs.

Password confirmation and duplicate user validation were
also verified. No functional defects were identified during
the completed tests.

## 4. Unit Management CRUD

### UC-01: Add Rental Unit

| Test | Actual Result | Status |
|---|---|---|
| Create a unit with valid information | Unit successfully created | PASS |
| Submit with missing required fields | Submission prevented | PASS |
| Submit invalid field values | Validation prevented submission | PASS |
| Cancel unit creation | Returned without creating a unit | PASS |

### UC-02: View Rental Units

| Test | Actual Result | Status |
|---|---|---|
| View rental unit list | Existing units displayed | PASS |
| View individual unit details | Unit information displayed correctly | PASS |
| View current renter information | Associated renter displayed | PASS |
| View maintenance history | Associated maintenance record displayed | PASS |
| Open associated lease | Correct lease details displayed | PASS |
| Search for a nonexistent unit | No matching results displayed | PASS |
| Access an invalid unit ID | Unit not found message displayed | PASS |
| Access unit management as a renter | Access denied | PASS |

### UC-03: Update Rental Unit

| Test | Actual Result | Status |
|---|---|---|
| Update existing unit information | Changes saved successfully | PASS |
| Change unit status | Updated status displayed correctly | PASS |
| Submit invalid field values | Validation prevented submission | PASS |
| Cancel changes | Changes were not saved | PASS |
| Access an invalid unit ID | Unit not found message displayed | PASS |

### UC-04: Delete Rental Unit

| Test | Actual Result | Status |
|---|---|---|
| Open deletion confirmation | Confirmation page displayed | PASS |
| Cancel deletion | Unit remained in the system | PASS |
| Delete a unit without history | Test unit successfully deleted | PASS |
| Attempt to delete a unit with history | Deletion prevented through the interface | PASS |
| Access an invalid unit ID | Unit not found message displayed | PASS |

### Unit Management Summary

All four Unit Management use cases passed the completed
manual functional walkthroughs.

Business rule BR-06 was verified through the user interface.
The application prevented deletion of a unit with associated
lease and maintenance records and advised the administrator
to mark the unit as Unavailable instead.

## 5. Business Rules and Validation

The following behaviors were verified during manual testing:

- Required unit fields must be completed before submission.
- Invalid unit field values are rejected.
- Mismatched passwords are rejected.
- Duplicate user information is rejected.
- Renters cannot access administrative unit management pages.
- Invalid unit identifiers produce an appropriate error message.
- Units with associated lease or maintenance history cannot
  be deleted through the user interface.
- Administrators are advised to mark units with existing
  history as Unavailable instead of deleting them.
- Canceling unit creation, modification, or deletion does
  not apply the requested changes.

## 6. SQL and Database Verification

Additional database testing was conducted to verify
compliance with Section 6 of the final project rubric.

### Rubric Requirements

- All tables are properly implemented.
- Must have at least 5 tables (entities).
- Data are well populated (average of 20 rows).
- Must use at least 1 SQL JOIN in the use cases.

### Database Verification Results

| Requirement | Actual Result | Status |
|---|---|---|
| Database integrity | Integrity check returned ok | PASS |
| Foreign key integrity | 0 foreign key violations | PASS |
| Minimum 5 tables | 7 tables identified | PASS |
| Average of 20 rows per table | 42.71 rows per table | PASS |
| Minimum 1 SQL JOIN | 6 SQL JOIN statements identified | PASS |
| Functional query execution | Related records retrieved successfully | PASS |

### Database Tables

The following seven application tables were identified:

1. properties
2. units
3. renters
4. users
5. leases
6. payments
7. maintenance_requests

The local testing database contained a total of 299 records,
with an average of 42.71 records per table, exceeding the
minimum average required by the rubric.

### SQL JOIN Verification

Source code inspection of db/queries.php confirmed six
SQL JOIN statements.

| Line | SQL Operation |
|---|---|
| 48 | JOIN renters |
| 49 | JOIN units |
| 50 | JOIN properties |
| 51 | LEFT JOIN payments |
| 80 | JOIN units |
| 81 | JOIN properties |

The getLeaseBalances() function was successfully executed
through the Codespaces terminal.

The query retrieves related information from the leases,
renters, units, properties, and payments tables.

The returned information included:

- Renter information
- Unit number
- Property name
- Payments made
- Paid-through date
- Months owed
- Outstanding balance

This demonstrates successful execution of a query involving
multiple related database entities.

### Database Integrity Verification

The following SQLite integrity checks were executed:

- PRAGMA integrity_check
- PRAGMA foreign_key_check

Results:

- Integrity check: ok
- Foreign key violations: 0

The integrity checks were performed twice, with consistent
successful results.

All database verification commands were read-only.

The results provide evidence of database integrity and
successful relational query execution. They do not constitute
an exhaustive review of every database design decision.

Record counts reflect the local testing database and should
be reconfirmed after final project integration.

## 7. Code and Folder Organization

The following requirement from Section 7 of the final
project rubric was reviewed:

"Code must be organized in proper folders (security,
helper, db, user, customer, admin, or other functional
areas)."

The repository was inspected to verify that project files
are organized into separate functional areas.

### Repository Folder Structure

| Folder | Purpose |
|---|---|
| security/ | Authentication, authorization, and security functionality |
| db/ | Database connection, initialization, queries, and SQL scripts |
| user/ | User Management and profile functionality |
| unit/ | Rental Unit Management functionality |
| renter/ | Renter Management functionality |
| lease/ | Lease Management functionality |
| maintenance/ | Maintenance Request Management functionality |
| payment/ | Rent payment functionality |
| reports/ | Management reports |
| includes/ | Shared and reusable application components |
| css/ | Application styling |
| images/ | Application image resources |
| docs/ | Project documentation, diagrams, wireframes, and test reports |

### Folder Organization Verification

| Test | Actual Result | Status |
|---|---|---|
| Dedicated security folder | security/ present | PASS |
| Dedicated database folder | db/ present | PASS |
| Dedicated user management folder | user/ present | PASS |
| Dedicated unit management folder | unit/ present | PASS |
| Separation of functional modules | Multiple functional folders present | PASS |
| Shared application components | includes/ present | PASS |
| Separate documentation folder | docs/ present | PASS |

The repository demonstrates separation of application
functionality into appropriate folders.

The observed organization satisfies the specified folder
organization requirement. Other Section 7 requirements
are outside the scope of this verification.

## 8. Issues and Code Changes

No functional defects were identified during the completed
manual User Management and Unit Management tests.

No PHP source code modifications were required as a result
of these tests.

The local SQLite database was modified during CRUD testing.
These temporary database changes are not intended for
inclusion in the final repository.

The testing report was prepared on a separate local branch,
nasly-testing, to avoid modifying the shared main branch
before final project integration.

## 9. Overall Testing Results

| Module | Use Cases Tested | Passed |
|---|---|---|
| User Management | 4 | 4 |
| Unit Management | 4 | 4 |
| Total | 8 | 8 |

### Additional Rubric Verification

| Area | Result |
|---|---|
| Section 6 – Database table count | PASS |
| Section 6 – Database population | PASS |
| Section 6 – SQL JOIN requirement | PASS |
| Section 6 – Database integrity checks | PASS |
| Section 7 – Functional folder organization | PASS |

All eight assigned CRUD use cases passed the completed
manual functional walkthroughs.

Additional database and folder organization checks also
produced successful results.

## 10. Supporting Evidence

Screenshots were captured during selected tests, including:

- Password mismatch validation.
- Duplicate user validation.
- SQL JOIN functional query execution.
- Database integrity verification.

Additional manual tests were performed without capturing
individual screenshots.

## 11. Pending Verification

Final regression testing is recommended after the integration
of changes from all group members, particularly for:

- Updated user email validation.
- User creation and modification.
- View button appearance and functionality.
- Continued functionality of Unit Management.
- Final database record counts and integrity.

This report reflects the completed manual functional tests,
database checks, and repository inspection.

It does not claim exhaustive automated security testing,
direct CSRF verification, or simulated database failure
testing.

## 12. Conclusion

The User Management and Unit Management modules demonstrated
the expected functionality during the completed manual tests.

Database verification confirmed seven application tables,
299 records, an average of 42.71 records per table, six
SQL JOIN statements, and zero foreign key violations.

Repository inspection also confirmed that application files
are organized into separate functional areas, consistent
with the specified folder organization requirement.

Both assigned CRUD modules are ready for final integration
and post-merge regression testing.

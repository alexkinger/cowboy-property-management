# db/

- `db.php` — shared `openDatabase()` PDO connection (SQLite, foreign keys on, exceptions on)
- `queries.php` — shared multi-table queries: lease balances, overdue renters, unpaid periods
- `setup-database.sql` — schema for the 7 tables
- `init-db.php` — builds and seeds `cowboy.db` (run `php db/init-db.php` to reset)
- `cowboy.db` — the SQLite database (committed so graders can run the app immediately)

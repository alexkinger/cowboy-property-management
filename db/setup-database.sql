-- Cowboy Property Management - database schema (SQLite)
-- Run via db/init-db.php, which also seeds the data.

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS maintenance_requests;
DROP TABLE IF EXISTS leases;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS renters;
DROP TABLE IF EXISTS units;
DROP TABLE IF EXISTS properties;

CREATE TABLE properties (
    property_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    property_name TEXT NOT NULL,
    address       TEXT NOT NULL,
    city          TEXT NOT NULL,
    state         TEXT NOT NULL,
    zip           TEXT NOT NULL,
    manager_name  TEXT NOT NULL
);

CREATE TABLE units (
    unit_id     INTEGER PRIMARY KEY AUTOINCREMENT,
    property_id INTEGER NOT NULL REFERENCES properties(property_id),
    unit_number TEXT NOT NULL,
    bed         INTEGER NOT NULL DEFAULT 1,
    bath        REAL NOT NULL DEFAULT 1,
    price       REAL NOT NULL,
    status      TEXT NOT NULL DEFAULT 'Vacant'
                CHECK (status IN ('Vacant', 'Occupied', 'Unavailable')),
    notes       TEXT
);

CREATE TABLE renters (
    renter_id  INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name TEXT NOT NULL,
    last_name  TEXT NOT NULL,
    email      TEXT NOT NULL UNIQUE,
    phone      TEXT,
    status     TEXT NOT NULL DEFAULT 'Prospect'
               CHECK (status IN ('Prospect', 'Active', 'Former'))
);

CREATE TABLE users (
    user_id       INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name     TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    role          TEXT NOT NULL CHECK (role IN ('Admin', 'Renter')),
    status        TEXT NOT NULL DEFAULT 'Active'
                  CHECK (status IN ('Active', 'Inactive')),
    renter_id     INTEGER REFERENCES renters(renter_id),
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE leases (
    lease_id     INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_id      INTEGER NOT NULL REFERENCES units(unit_id),
    renter_id    INTEGER NOT NULL REFERENCES renters(renter_id),
    start_date   TEXT NOT NULL,
    end_date     TEXT NOT NULL,
    monthly_rent REAL NOT NULL,
    deposit      REAL NOT NULL DEFAULT 0,
    status       TEXT NOT NULL DEFAULT 'Active'
                 CHECK (status IN ('Pending', 'Active', 'Ended'))
);

CREATE TABLE payments (
    payment_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    lease_id     INTEGER NOT NULL REFERENCES leases(lease_id),
    period       TEXT NOT NULL,  -- rent month the payment covers, YYYY-MM
    payment_date TEXT NOT NULL,
    amount       REAL NOT NULL,
    method       TEXT NOT NULL DEFAULT 'Online'
                 CHECK (method IN ('Online', 'Check', 'Cash')),
    recorded_by  INTEGER REFERENCES users(user_id)
);

CREATE TABLE maintenance_requests (
    request_id     INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_id        INTEGER NOT NULL REFERENCES units(unit_id),
    renter_id      INTEGER REFERENCES renters(renter_id),
    issue          TEXT NOT NULL,
    description    TEXT,
    status         TEXT NOT NULL DEFAULT 'Pending'
                   CHECK (status IN ('Pending', 'In progress', 'Completed')),
    submit_date    TEXT NOT NULL DEFAULT (date('now')),
    completed_date TEXT
);

<?php
/**
 * Builds and seeds db/cowboy.db for Cowboy Property Management.
 *
 * Run from the project root (or anywhere):
 *   php db/init-db.php
 *
 * Creates the schema from setup-database.sql, then seeds:
 *   6 properties, 24 units, 22 renters, 20 leases, ~20 maintenance
 *   requests, a full payment history, and login accounts.
 *
 * Test users required by the assignment:
 *   bsmith / mysecret  (Admin)
 *   pjones / acrobat   (Renter, linked to renter Peter Jones)
 * All other seeded renter accounts use password: cowboy2026
 */

// Command-line only: never allow this to run from a browser URL,
// otherwise anyone could wipe and reseed the database without logging in.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: run this from the command line (php db/init-db.php).');
}

require_once __DIR__ . '/db.php';

$dbFile = __DIR__ . '/cowboy.db';
if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = openDatabase($dbFile);
$pdo->exec(file_get_contents(__DIR__ . '/setup-database.sql'));

// ---------------------------------------------------------------- properties
$properties = [
    // name, address, city, state, zip, manager
    ['Liberty Crossing',    '350 E 500 S',       'Salt Lake City', 'UT', '84111', 'Maria Vasquez'],
    ['Pioneer Park Lofts',  '401 W 300 S',       'Salt Lake City', 'UT', '84101', 'Dan Okafor'],
    ['Red Butte Flats',     '1480 E Foothill Dr','Salt Lake City', 'UT', '84108', 'Kelly Tran'],
    ['Jordan River Commons','940 W North Temple','Salt Lake City', 'UT', '84116', 'Scott Beck'],
    ['Alta View Terrace',   '9200 S 1300 E',     'Sandy',          'UT', '84094', 'Priya Shah'],
    ['Sugar House Station', '2100 S 1100 E',     'Salt Lake City', 'UT', '84106', 'Jim Larsen'],
];
$insProperty = $pdo->prepare('INSERT INTO properties(property_name, address, city, state, zip, manager_name) VALUES (?,?,?,?,?,?)');
foreach ($properties as $p) {
    $insProperty->execute($p);
}

// --------------------------------------------------------------------- units
// property_id, unit_number, bed, bath, price, status, notes
$units = [
    [1, '101', 1, 1,   1150, 'Occupied', ''],
    [1, '102', 2, 1.5, 1800, 'Vacant',   'Fresh paint, ready to show'],
    [1, '201', 2, 2,   1950, 'Occupied', ''],
    [1, '202', 3, 2,   2400, 'Occupied', ''],
    [2, '101', 1, 1,   1250, 'Occupied', ''],
    [2, '102', 1, 1,   1250, 'Occupied', ''],
    [2, '201', 2, 2,   2100, 'Vacant',   'Needs carpet replacement'],
    [2, '202', 2, 2,   2150, 'Occupied', ''],
    [3, '1A',  2, 1,   1700, 'Occupied', ''],
    [3, '1B',  2, 1,   1700, 'Occupied', ''],
    [3, '2A',  3, 2.5, 2600, 'Occupied', ''],
    [3, '2B',  3, 2.5, 2650, 'Vacant',   ''],
    [4, '101', 1, 1,   1050, 'Occupied', ''],
    [4, '102', 1, 1,   1050, 'Occupied', ''],
    [4, '103', 2, 1,   1450, 'Occupied', ''],
    [4, '104', 2, 1,   1450, 'Unavailable', 'Water damage repair in progress'],
    [5, '301', 2, 2,   1850, 'Occupied', ''],
    [5, '302', 2, 2,   1850, 'Occupied', ''],
    [5, '303', 3, 2,   2300, 'Occupied', ''],
    [5, '304', 1, 1,   1300, 'Vacant',   ''],
    [6, '10',  1, 1,   1400, 'Occupied', ''],
    [6, '11',  2, 2,   2000, 'Occupied', ''],
    [6, '12',  2, 2,   2000, 'Occupied', ''],
    [6, '14',  3, 2,   2550, 'Occupied', ''],
];
$insUnit = $pdo->prepare('INSERT INTO units(property_id, unit_number, bed, bath, price, status, notes) VALUES (?,?,?,?,?,?,?)');
foreach ($units as $u) {
    $insUnit->execute($u);
}

// ------------------------------------------------------------------- renters
// first, last, email, phone, status
$renters = [
    ['Peter',    'Jones',     'pjones@example.com',     '801-555-0101', 'Active'],   // 1 - test user
    ['Jessica',  'Preston',   'jpreston@example.com',   '801-555-0102', 'Active'],   // 2
    ['Carl',     'Bradshaw',  'cbradshaw@example.com',  '801-555-0103', 'Active'],   // 3
    ['Angela',   'Moss',      'amoss@example.com',      '801-555-0104', 'Active'],   // 4
    ['Luis',     'Herrera',   'lherrera@example.com',   '801-555-0105', 'Active'],   // 5
    ['Dana',     'Whitfield', 'dwhitfield@example.com', '801-555-0106', 'Active'],   // 6
    ['Marcus',   'Lee',       'mlee@example.com',       '801-555-0107', 'Active'],   // 7
    ['Sofia',    'Ricci',     'sricci@example.com',     '801-555-0108', 'Active'],   // 8
    ['Tom',      'Nakamura',  'tnakamura@example.com',  '801-555-0109', 'Active'],   // 9
    ['Rachel',   'Adeyemi',   'radeyemi@example.com',   '801-555-0110', 'Active'],   // 10
    ['Kevin',    'O\'Brien',  'kobrien@example.com',    '801-555-0111', 'Active'],   // 11
    ['Nina',     'Petrov',    'npetrov@example.com',    '801-555-0112', 'Active'],   // 12
    ['Jamal',    'Carter',    'jcarter@example.com',    '801-555-0113', 'Active'],   // 13
    ['Emily',    'Stone',     'estone@example.com',     '801-555-0114', 'Active'],   // 14
    ['Victor',   'Huang',     'vhuang@example.com',     '801-555-0115', 'Active'],   // 15
    ['Grace',    'Lindqvist', 'glindqvist@example.com', '801-555-0116', 'Active'],   // 16
    ['Omar',     'Haddad',    'ohaddad@example.com',    '801-555-0117', 'Active'],   // 17
    ['Beth',     'Calloway',  'bcalloway@example.com',  '801-555-0118', 'Active'],   // 18
    ['Ryan',     'Fletcher',  'rfletcher@example.com',  '801-555-0119', 'Former'],   // 19
    ['Monica',   'Diaz',      'mdiaz@example.com',      '801-555-0120', 'Former'],   // 20
    ['Steve',    'Yardley',   'syardley@example.com',   '801-555-0121', 'Prospect'], // 21
    ['Hannah',   'Brooks',    'hbrooks@example.com',    '801-555-0122', 'Prospect'], // 22
];
$insRenter = $pdo->prepare('INSERT INTO renters(first_name, last_name, email, phone, status) VALUES (?,?,?,?,?)');
foreach ($renters as $r) {
    $insRenter->execute($r);
}

// -------------------------------------------------------------------- leases
// unit_id, renter_id, start_date, end_date, monthly_rent, deposit, status
$leases = [
    [1,  1,  '2026-01-01', '2026-12-31', 1150, 1150, 'Active'],  // Peter Jones @ Liberty 101
    [3,  2,  '2026-03-01', '2027-02-28', 1950, 1950, 'Active'],
    [4,  3,  '2025-11-01', '2026-10-31', 2400, 2400, 'Active'],
    [5,  4,  '2026-02-01', '2027-01-31', 1250, 1250, 'Active'],
    [6,  5,  '2026-05-01', '2027-04-30', 1250, 1250, 'Active'],
    [8,  6,  '2026-04-01', '2027-03-31', 2150, 2150, 'Active'],
    [9,  7,  '2026-01-01', '2026-12-31', 1700, 1700, 'Active'],
    [10, 8,  '2026-06-01', '2027-05-31', 1700, 1700, 'Active'],
    [11, 9,  '2026-03-01', '2027-02-28', 2600, 2600, 'Active'],
    [13, 10, '2026-07-01', '2027-06-30', 1050, 1050, 'Active'],
    [14, 11, '2026-02-01', '2027-01-31', 1050, 1050, 'Active'],
    [15, 12, '2026-05-01', '2027-04-30', 1450, 1450, 'Active'],
    [17, 13, '2026-01-01', '2026-12-31', 1850, 1850, 'Active'],
    [18, 14, '2026-08-01', '2027-07-31', 1850, 1850, 'Active'],
    [19, 15, '2026-04-01', '2027-03-31', 2300, 2300, 'Active'],
    [21, 16, '2026-06-01', '2027-05-31', 1400, 1400, 'Active'],
    [22, 17, '2026-02-01', '2027-01-31', 2000, 2000, 'Active'],
    [23, 18, '2026-09-01', '2027-08-31', 2000, 2000, 'Active'],
    [24, 19, '2025-06-01', '2026-05-31', 2550, 2550, 'Ended'],
    [12, 20, '2025-09-01', '2026-08-31', 2650, 2650, 'Ended'],
];
$insLease = $pdo->prepare('INSERT INTO leases(unit_id, renter_id, start_date, end_date, monthly_rent, deposit, status) VALUES (?,?,?,?,?,?,?)');
foreach ($leases as $l) {
    $insLease->execute($l);
}

// ------------------------------------------------------------------ payments
// Every active lease gets monthly payments from its start month up to its
// "paid-through" month. Paid-through months are relative to the month the
// seed runs so the demo data stays current. Most renters are paid through
// this month; a few are behind so the overdue report has data. Lease 1
// (Peter Jones) owes this month so pjones can demo "make a payment".
$monthsAgo = static function (int $n): string {
    return (new DateTime('first day of this month'))->modify("-$n months")->format('Y-m');
};
$paidThrough = [
    1  => $monthsAgo(1), // Peter Jones: owes this month
    3  => $monthsAgo(2), // Carl Bradshaw: 2 months behind
    7  => $monthsAgo(3), // Marcus Lee: 3 months behind
    11 => $monthsAgo(1), // Kevin O'Brien: 1 month behind
];
$defaultPaidThrough = $monthsAgo(0);
$methods = ['Online', 'Online', 'Check', 'Online', 'Cash'];

$insPayment = $pdo->prepare('INSERT INTO payments(lease_id, period, payment_date, amount, method, recorded_by) VALUES (?,?,?,?,?,NULL)');
$leaseRows = $pdo->query("SELECT lease_id, renter_id, start_date, end_date, monthly_rent, status FROM leases")->fetchAll();
$i = 0;
foreach ($leaseRows as $lease) {
    $end = $lease['status'] === 'Ended'
        ? substr($lease['end_date'], 0, 7)
        : ($paidThrough[$lease['lease_id']] ?? $defaultPaidThrough);
    $period = new DateTime(substr($lease['start_date'], 0, 7) . '-01');
    $last = new DateTime($end . '-01');
    while ($period <= $last) {
        $day = str_pad((string) (1 + ($i % 5)), 2, '0', STR_PAD_LEFT);
        $insPayment->execute([
            $lease['lease_id'],
            $period->format('Y-m'),
            $period->format('Y-m') . '-' . $day,
            $lease['monthly_rent'],
            $methods[$i % count($methods)],
        ]);
        $period->modify('+1 month');
        $i++;
    }
}

// ------------------------------------------------------- maintenance requests
// unit_id, renter_id, issue, description, status, submit_date, completed_date
$requests = [
    [1,  1,  'Leaking faucet',        'The kitchen faucet is leaking and needs to be repaired.',            'Pending',     '2026-10-18', null],
    [11, 9,  'AC not cooling',        'The air conditioning unit is not cooling effectively.',               'In progress', '2026-10-24', null],
    [9,  7,  'Broken window',         'The window in the living room is broken and needs to be replaced.',   'Completed',   '2026-10-27', '2026-11-02'],
    [15, 12, 'Dishwasher not draining','The dishwasher is not draining properly and needs to be serviced.',  'In progress', '2026-10-27', null],
    [17, 13, 'Outlet not working',    'The electrical outlet in the living room is not working.',            'Completed',   '2026-10-27', '2026-11-05'],
    [3,  2,  'Garbage disposal jam',  'Disposal hums but does not spin.',                                    'Completed',   '2026-09-12', '2026-09-15'],
    [4,  3,  'Furnace short cycling', 'Heat turns on and off every few minutes.',                            'Pending',     '2026-11-20', null],
    [5,  4,  'Smoke detector beeping','Low battery chirp in hallway detector.',                              'Completed',   '2026-11-01', '2026-11-01'],
    [6,  5,  'Clogged bathtub drain', 'Tub drains very slowly.',                                             'In progress', '2026-11-18', null],
    [8,  6,  'Loose cabinet hinge',   'Kitchen cabinet door hanging loose.',                                 'Completed',   '2026-08-22', '2026-08-29'],
    [10, 8,  'Fridge too warm',       'Refrigerator not holding temperature.',                               'Pending',     '2026-11-25', null],
    [13, 10, 'Door lock sticking',    'Front door deadbolt hard to turn.',                                   'Completed',   '2026-10-05', '2026-10-08'],
    [14, 11, 'Ceiling stain',         'Brown water stain appeared on bedroom ceiling.',                      'In progress', '2026-11-10', null],
    [18, 14, 'Garbage chute door',    'Chute door on floor 3 will not close.',                               'Completed',   '2026-09-30', '2026-10-03'],
    [19, 15, 'Water heater noise',    'Loud popping from the water heater closet.',                          'Pending',     '2026-11-22', null],
    [21, 16, 'Window screen torn',    'Bedroom window screen has a large tear.',                             'Completed',   '2026-07-14', '2026-07-21'],
    [22, 17, 'Thermostat blank',      'Thermostat screen is blank, heat not responding.',                    'In progress', '2026-11-26', null],
    [23, 18, 'Bathroom fan rattle',   'Exhaust fan rattles loudly when running.',                            'Pending',     '2026-11-27', null],
    [16, null, 'Water damage repair', 'Unit offline: drywall and flooring replacement after pipe burst.',    'In progress', '2026-11-04', null],
    [2,  null, 'Make-ready touch up', 'Paint touch up and deep clean before showing.',                       'Completed',   '2026-10-30', '2026-11-06'],
];
$insRequest = $pdo->prepare('INSERT INTO maintenance_requests(unit_id, renter_id, issue, description, status, submit_date, completed_date) VALUES (?,?,?,?,?,?,?)');
foreach ($requests as $req) {
    $insRequest->execute($req);
}

// --------------------------------------------------------------------- users
$insUser = $pdo->prepare('INSERT INTO users(username, password_hash, full_name, email, role, status, renter_id) VALUES (?,?,?,?,?,?,?)');

// Assignment-required test users + team admin accounts.
$insUser->execute(['bsmith',    password_hash('mysecret', PASSWORD_DEFAULT), 'Bob Smith',          'bsmith@cowboyproperties.example',    'Admin',  'Active', null]);
$insUser->execute(['pjones',    password_hash('acrobat', PASSWORD_DEFAULT),  'Peter Jones',        'pjones@example.com',                 'Renter', 'Active', 1]);
$insUser->execute(['aking',     password_hash('cowboy2026', PASSWORD_DEFAULT), 'Alex King',        'aking@cowboyproperties.example',     'Admin',  'Active', null]);
$insUser->execute(['csorensen', password_hash('cowboy2026', PASSWORD_DEFAULT), 'Christian Sorensen','csorensen@cowboyproperties.example','Admin',  'Active', null]);
$insUser->execute(['ngamboa',   password_hash('cowboy2026', PASSWORD_DEFAULT), 'Nasly Gamboa',     'ngamboa@cowboyproperties.example',   'Admin',  'Active', null]);

// One Renter login per remaining non-prospect renter (renter_id 2-20).
$renterHash = password_hash('cowboy2026', PASSWORD_DEFAULT);
$renterRows = $pdo->query("SELECT renter_id, first_name, last_name, email, status FROM renters WHERE renter_id > 1 AND status <> 'Prospect'")->fetchAll();
foreach ($renterRows as $r) {
    $username = strtolower(substr($r['first_name'], 0, 1) . preg_replace('/[^a-z]/i', '', $r['last_name']));
    $status = $r['status'] === 'Active' ? 'Active' : 'Inactive';
    $insUser->execute([$username, $renterHash, $r['first_name'] . ' ' . $r['last_name'], $r['email'], 'Renter', $status, $r['renter_id']]);
}

// ------------------------------------------------------------------- summary
foreach (['properties', 'units', 'renters', 'users', 'leases', 'payments', 'maintenance_requests'] as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo str_pad($table, 22) . $count . " rows\n";
}
echo "\nDatabase created at db/cowboy.db\n";
echo "Logins: bsmith/mysecret (Admin), pjones/acrobat (Renter), others cowboy2026\n";

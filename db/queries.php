<?php
/**
 * Shared domain queries used by the dashboard, payments, and reports pages.
 * Rent is due monthly from the lease start month through the current month
 * (or the lease end month, whichever comes first). A lease is overdue when
 * it has fewer payments than months due.
 */

/** Current rent period as YYYY-MM. */
function currentPeriod()
{
    return date('Y-m');
}

/** Inclusive number of months from one YYYY-MM period to another. */
function monthsBetween($startPeriod, $endPeriod)
{
    if ($startPeriod === '' || $endPeriod === '' || $startPeriod > $endPeriod) {
        return 0;
    }
    [$sy, $sm] = array_map('intval', explode('-', $startPeriod));
    [$ey, $em] = array_map('intval', explode('-', $endPeriod));
    return ($ey - $sy) * 12 + ($em - $sm) + 1;
}

/** Months of rent due so far on a lease row (start..min(now, end)). */
function leaseMonthsDue($lease, $asOfPeriod = null)
{
    $asOfPeriod = $asOfPeriod ?? currentPeriod();
    $start = substr($lease['start_date'], 0, 7);
    $end = min(substr($lease['end_date'], 0, 7), $asOfPeriod);
    return monthsBetween($start, $end);
}

/**
 * All active leases with renter, unit, property, payment count, and computed
 * months_owed / amount_owed. JOINs leases + renters + units + properties + payments.
 */
function getLeaseBalances($pdo)
{
    $sql = "SELECT l.lease_id, l.start_date, l.end_date, l.monthly_rent, l.status,
                   r.renter_id, r.first_name, r.last_name, r.email,
                   u.unit_id, u.unit_number,
                   p.property_id, p.property_name,
                   COUNT(pay.payment_id) AS payments_made,
                   COALESCE(MAX(pay.period), '') AS paid_through
            FROM leases l
            JOIN renters r ON r.renter_id = l.renter_id
            JOIN units u ON u.unit_id = l.unit_id
            JOIN properties p ON p.property_id = u.property_id
            LEFT JOIN payments pay ON pay.lease_id = l.lease_id
            WHERE l.status = 'Active'
            GROUP BY l.lease_id
            ORDER BY p.property_name, u.unit_number";
    $rows = $pdo->query($sql)->fetchAll();

    foreach ($rows as &$row) {
        $due = leaseMonthsDue($row);
        $owedMonths = max(0, $due - (int) $row['payments_made']);
        $row['months_due'] = $due;
        $row['months_owed'] = $owedMonths;
        $row['amount_owed'] = round($owedMonths * (float) $row['monthly_rent'], 2);
    }
    unset($row);
    return $rows;
}

/** Only the overdue rows from getLeaseBalances(). */
function getOverdueLeases($pdo)
{
    return array_values(array_filter(getLeaseBalances($pdo), fn($r) => $r['months_owed'] > 0));
}

/** The renter's own active lease (with unit + property), or null. */
function getActiveLeaseForRenter($pdo, $renterId)
{
    $stmt = $pdo->prepare(
        "SELECT l.*, u.unit_number, u.bed, u.bath, p.property_name, p.address, p.city, p.state, p.zip
         FROM leases l
         JOIN units u ON u.unit_id = l.unit_id
         JOIN properties p ON p.property_id = u.property_id
         WHERE l.renter_id = ? AND l.status = 'Active'
         ORDER BY l.start_date DESC LIMIT 1"
    );
    $stmt->execute([(int) $renterId]);
    $lease = $stmt->fetch();
    return $lease ?: null;
}

/** Periods (YYYY-MM) still unpaid on a lease, oldest first. */
function getUnpaidPeriods($pdo, $lease)
{
    $stmt = $pdo->prepare('SELECT period FROM payments WHERE lease_id = ?');
    $stmt->execute([(int) $lease['lease_id']]);
    $paid = array_column($stmt->fetchAll(), 'period');

    $unpaid = [];
    $period = new DateTime(substr($lease['start_date'], 0, 7) . '-01');
    $last = new DateTime(min(substr($lease['end_date'], 0, 7), currentPeriod()) . '-01');
    while ($period <= $last) {
        $key = $period->format('Y-m');
        if (!in_array($key, $paid, true)) {
            $unpaid[] = $key;
        }
        $period->modify('+1 month');
    }
    return $unpaid;
}

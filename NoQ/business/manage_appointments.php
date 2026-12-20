
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();


// 1. VERIFY BUSINESS LOGIN

if (
    !isset($_SESSION['business_id']) ||
    !isset($_SESSION['business_account_id'])
) {
    header("Location: login.php");
    exit;
}

$businessId = (int) $_SESSION['business_id'];
$accountId = (int) $_SESSION['business_account_id'];

$sql = "SELECT
            ba.account_status,
            b.business_status,
            b.approval_status
        FROM business_account ba
        INNER JOIN business b
            ON ba.business_id = b.business_id
        WHERE ba.account_id = ?
        AND ba.business_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$accountId, $businessId]);

$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$business ||
    $business['account_status'] !== 'ACTIVE' ||
    $business['business_status'] !== 'ACTIVE' ||
    $business['approval_status'] !== 'APPROVED'
) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


// 2. CSRF TOKEN

if (empty($_SESSION['appointment_management_csrf'])) {
    $_SESSION['appointment_management_csrf'] =
        bin2hex(random_bytes(32));
}

$message = '';


// 3. HANDLE APPOINTMENT ACTIONS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['appointment_management_csrf'],
            $token
        )
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

    try {

        if ($appointmentId <= 0) {
            throw new Exception("Invalid appointment.");
        }

        if (!in_array($action, ['confirm', 'cancel'], true)) {
            throw new Exception("Invalid action.");
        }

        $conn->beginTransaction();


        // Lock appointment and verify business ownership.

        $sql = "SELECT
                    a.appointment_id,
                    a.customer_id,
                    a.service_id,
                    a.slot_id,
                    a.appointment_status,
                    ts.maximum_capacity

                FROM appointment a

                INNER JOIN service s
                    ON s.service_id = a.service_id

                INNER JOIN time_slot ts
                    ON ts.slot_id = a.slot_id

                WHERE a.appointment_id = ?
                AND s.business_id = ?

                FOR UPDATE";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $appointmentId,
            $businessId
        ]);

        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            throw new Exception(
                "Appointment not found or access denied."
            );
        }


    
        // CONFIRM APPOINTMENT
    

        if ($action === 'confirm') {

            if ($appointment['appointment_status'] !== 'BOOKED') {
                throw new Exception(
                    "Only booked appointments can be confirmed."
                );
            }

            $sql = "UPDATE appointment
                    SET appointment_status = 'CONFIRMED'
                    WHERE appointment_id = ?
                    AND appointment_status = 'BOOKED'";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    "Could not confirm this appointment."
                );
            }

            $message = "Appointment confirmed successfully!";
        }


    
        // CANCEL APPOINTMENT
    

        elseif ($action === 'cancel') {

            if (!in_array(
                $appointment['appointment_status'],
                ['BOOKED', 'CONFIRMED'],
                true
            )) {
                throw new Exception(
                    "This appointment cannot be cancelled."
                );
            }


            // Prevent cancellation while serving.

            $sql = "SELECT entry_id
                    FROM queue_entry
                    WHERE appointment_id = ?
                    AND entry_status = 'SERVING'
                    LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId]);

            if ($stmt->fetch()) {
                throw new Exception(
                    "This appointment is already being served."
                );
            }


            // Cancel appointment.

            $sql = "UPDATE appointment
                    SET appointment_status = 'CANCELLED'
                    WHERE appointment_id = ?
                    AND appointment_status IN ('BOOKED', 'CONFIRMED')";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    "Could not cancel this appointment."
                );
            }


            // Cancel associated waiting/called queue entry.

            $sql = "UPDATE queue_entry
                    SET entry_status = 'CANCELLED',
                        cancelled_at = NOW()
                    WHERE appointment_id = ?
                    AND entry_status IN ('WAITING', 'CALLED')";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId]);


            // Restore slot availability when capacity is freed.
            // Do not reopen CLOSED slots.

            $slotId = (int) $appointment['slot_id'];

            $sql = "UPDATE time_slot ts

                    SET ts.slot_status = 'AVAILABLE'

                    WHERE ts.slot_id = ?
                    AND ts.slot_status = 'FULL'

                    AND ts.maximum_capacity > (

                        (
                            SELECT COUNT(*)
                            FROM appointment a
                            WHERE a.slot_id = ts.slot_id
                            AND a.appointment_status
                            IN ('BOOKED', 'CONFIRMED')
                        )

                        +

                        (
                            SELECT COUNT(*)
                            FROM queue_entry qe
                            WHERE qe.slot_id = ts.slot_id
                            AND qe.entry_type = 'WALK_IN'
                            AND qe.entry_status
                            IN ('WAITING', 'CALLED', 'SERVING')
                        )

                    )";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$slotId]);

            $message = "Appointment cancelled successfully!";
        }


        $conn->commit();

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $message = $e->getMessage();
    }


    // Redirect after POST.

    $_SESSION['appointment_management_message'] = $message;

    header("Location: manage_appointments.php");
    exit;
}


// 4. GET MESSAGE

if (isset($_SESSION['appointment_management_message'])) {

    $message = $_SESSION['appointment_management_message'];

    unset($_SESSION['appointment_management_message']);
}


// 5. APPOINTMENT FILTERS

$search = trim($_GET['search'] ?? '');
$dateFilter = $_GET['date'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$paymentFilter = $_GET['payment'] ?? '';

$allowedStatuses = [
    'BOOKED',
    'CONFIRMED',
    'COMPLETED',
    'CANCELLED',
    'NO_SHOW'
];

$allowedPayments = [
    'PAID',
    'PENDING',
    'FAILED',
    'REFUNDED'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

if (!in_array($paymentFilter, $allowedPayments, true)) {
    $paymentFilter = '';
}


// Validate date format and actual calendar date.

if ($dateFilter !== '') {

    $dateObject = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dateFilter
    );

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $dateFilter
    ) {
        $dateFilter = '';
    }
}


// 6. GET FILTERED APPOINTMENTS

$sql = "SELECT

            a.appointment_id,
            a.customer_id,
            a.service_id,
            a.slot_id,
            a.appointment_status,

            c.name AS customer_name,

            s.service_name,
            s.fee,

            ts.slot_date,
            ts.start_time,
            ts.end_time,

            (
                SELECT p.payment_id
                FROM payment p
                WHERE p.appointment_id = a.appointment_id
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_id,

            COALESCE(
                (
                    SELECT p.payment_status
                    FROM payment p
                    WHERE p.appointment_id = a.appointment_id
                    ORDER BY p.payment_id DESC
                    LIMIT 1
                ),
                'NOT CREATED'
            ) AS payment_status,

            qe.entry_id,
            qe.serial_number,
            qe.entry_status AS queue_status

        FROM appointment a

        INNER JOIN service s
            ON s.service_id = a.service_id

        INNER JOIN customer c
            ON c.customer_id = a.customer_id

        INNER JOIN time_slot ts
            ON ts.slot_id = a.slot_id

        LEFT JOIN queue_entry qe
            ON qe.appointment_id = a.appointment_id

        WHERE s.business_id = ?";

$params = [$businessId];


// SEARCH

if ($search !== '') {

    $sql .= " AND (
        c.name LIKE ?
        OR s.service_name LIKE ?
        OR CAST(a.appointment_id AS CHAR) LIKE ?
    )";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}


// DATE FILTER

if ($dateFilter !== '') {

    $sql .= " AND ts.slot_date = ?";

    $params[] = $dateFilter;
}


// APPOINTMENT STATUS FILTER

if ($statusFilter !== '') {

    $sql .= " AND a.appointment_status = ?";

    $params[] = $statusFilter;
}


// PAYMENT STATUS FILTER

if ($paymentFilter !== '') {

    $sql .= " AND COALESCE(
        (
            SELECT p.payment_status
            FROM payment p
            WHERE p.appointment_id = a.appointment_id
            ORDER BY p.payment_id DESC
            LIMIT 1
        ),
        'NOT CREATED'
    ) = ?";

    $params[] = $paymentFilter;
}


$sql .= " ORDER BY
            ts.slot_date DESC,
            ts.start_time DESC,
            a.appointment_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 7. HELPER

function h($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>


<?php
$pageTitle = 'Manage Appointments - NoQ';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/*
   NOQ BUSINESS DESIGN SYSTEM
   Matches the Business Dashboard exactly */

.business-layout {
    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    display: flex;
    min-height: 100vh;
    background: var(--business-cream);
}

/* SIDEBAR — SAME AS DASHBOARD */

.business-sidebar {
    width: 255px;
    min-width: 255px;
    height: 100vh;
    min-height: 100vh;
    position: sticky;
    top: 0;
    display: flex;
    flex-direction: column;
    padding: 25px 17px;
    background: var(--business-navy);
    color: var(--business-cream);
    overflow-y: auto;
    z-index: 100;
}

.business-sidebar-logo {
    text-align: center;
    padding-bottom: 22px;
    margin-bottom: 20px;
    border-bottom: 1px solid rgba(250,237,219,.2);
}

.business-sidebar-logo img {
    width: 155px;
    max-width: 100%;
    height: auto;
}

.business-sidebar-logo p {
    color: var(--business-cream);
    font-size: 11px;
    margin: 7px 0 0;
    opacity: .75;
}

.business-sidebar-heading {
    color: var(--business-cream);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    padding: 0 12px;
    margin-bottom: 12px;
}

.business-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.business-sidebar-nav a {
    display: flex;
    align-items: center;
    min-height: 43px;
    padding: 10px 13px;
    border-radius: 8px;
    color: var(--business-cream);
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    transition: background .2s ease;
}

.business-sidebar-nav a:hover,
.business-sidebar-nav a.active {
    background: var(--business-sage);
    color: var(--business-cream);
}

.business-sidebar-nav a.active {
    font-weight: 700;
}

.business-sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;
    border-top: 1px solid rgba(250,237,219,.2);
}

.business-sidebar-bottom .noq-button {
    width: 100%;
    justify-content: center;
}

/* MAIN WORKSPACE */

.appointments-main {
    flex: 1;
    min-width: 0;
    min-height: 100vh;
    padding: 35px;
    background: var(--business-cream);
}

.appointments-container {
    width: 100%;
    max-width: 1450px;
    margin: 0 auto;
}

.appointments-welcome {
    padding: 25px 30px;
    margin-bottom: 25px;
    background: var(--business-navy);
    color: var(--business-cream);
    border-radius: 13px;
    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.appointments-welcome h1 {
    color: var(--business-cream);
    font-size: 28px;
    font-weight: 700;
    margin: 0 0 7px;
}

.appointments-welcome p {
    color: var(--business-cream);
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
    opacity: .9;
}

/* PANELS */

.appointment-panel {
    background: var(--business-navy);
    color: var(--business-cream);
    padding: 22px;
    border-radius: 13px;
    margin-bottom: 20px;
    box-shadow: 0 4px 14px rgba(12,68,97,.10);
}

.appointment-panel h2 {
    color: var(--business-cream);
    font-size: 19px;
    font-weight: 700;
    margin: 0 0 17px;
}

.appointment-panel p {
    color: var(--business-cream);
    font-size: 13px;
}

/* MESSAGE */

.appointment-message {
    background: var(--business-sage);
    color: white;
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: 600;
}

/* FILTERS */

.filter-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 13px;
    align-items: end;
}

.appointment-panel label {
    display: block;
    color: var(--business-cream);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
}

.appointment-panel input,
.appointment-panel select {
    width: 100%;
    min-width: 0;
    min-height: 42px;
    padding: 10px 12px;
    border: 1px solid rgba(250,237,219,.25);
    border-radius: 7px;
    background: var(--business-cream);
    color: var(--business-navy);
    font: inherit;
    font-size: 12px;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-top: 16px;
}

.filter-actions .noq-button {
    min-width: 145px;
}

.clear-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 9px 15px;
    border: 1px solid rgba(250,237,219,.5);
    border-radius: 7px;
    color: var(--business-cream);
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    transition: .2s ease;
}

.clear-link:hover {
    background: rgba(250,237,219,.12);
}

/* TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
}

.appointments-table {
    width: 100%;
    min-width: 1120px;
    border-collapse: collapse;
    color: var(--business-cream);
}

.appointments-table th {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: 13px 11px;
    background: #285B72;
    color: var(--business-cream);
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.appointments-table td {
    padding: 12px 10px;
    border-bottom: 1px solid rgba(250,237,219,.15);
    color: var(--business-cream);
    text-align: center;
    font-size: 11px;
    vertical-align: middle;
}

.appointments-table tbody tr:hover {
    background: rgba(250,237,219,.06);
}

.appointment-status {
    font-weight: 700;
    white-space: nowrap;
}

.appointment-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.appointment-actions form {
    display: inline-flex;
    margin: 0;
}

.appointment-actions .noq-button {
    min-height: 32px;
    padding: 7px 10px;
    font-size: 10px;
    white-space: nowrap;
}

.appointment-empty {
    padding: 28px 12px;
    text-align: center;
    color: var(--business-cream);
    opacity: .85;
    font-size: 13px;
}

/* BUTTONS — RETAIN NOQ ANIMATED BUTTON CLASSES */

.appointments-main .noq-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-family: inherit;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .25s ease;
}

.appointments-main .noq-button:hover {
    transform: translateY(-2px);
}

/* RESPONSIVE — SAME SIDEBAR BREAKPOINTS AS DASHBOARD */

@media(max-width: 1000px) {
    .business-sidebar {
        width: 225px;
        min-width: 225px;
    }

    .appointments-main {
        padding: 25px 20px;
    }

    .filter-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }
}

@media(max-width: 700px) {
    .business-layout {
        flex-direction: column;
    }

    .business-sidebar {
        position: relative;
        width: 100%;
        min-width: 0;
        height: auto;
        min-height: auto;
        padding: 15px;
        overflow: visible;
    }

    .business-sidebar-logo {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 12px;
        margin-bottom: 12px;
    }

    .business-sidebar-logo img {
        width: 115px;
    }

    .business-sidebar-logo p {
        margin: 0;
    }

    .business-sidebar-heading {
        display: none;
    }

    .business-sidebar-nav {
        display: grid;
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 7px;
    }

    .business-sidebar-nav a {
        min-height: 40px;
        padding: 8px;
        font-size: 11px;
    }

    .business-sidebar-bottom {
        margin-top: 12px;
        padding-top: 12px;
    }

    .business-sidebar-bottom .noq-button {
        max-width: 200px;
        margin: 0 auto;
    }

    .appointments-main {
        padding: 20px 15px;
    }
}

@media(max-width: 480px) {
    .appointments-welcome {
        padding: 22px 18px;
    }

    .appointments-welcome h1 {
        font-size: 22px;
    }

    .filter-grid {
        grid-template-columns: 1fr;
    }

    .appointment-panel {
        padding: 16px;
    }

    .filter-actions {
        flex-wrap: wrap;
    }

    .filter-actions .noq-button {
        flex: 1;
    }
}
</style>

<main class="business-layout">

    <?php
    $activePage = 'appointments';
    include __DIR__ . '/../includes/components/business-sidebar.php';
    ?>

    <section class="appointments-main">
        <div class="appointments-container">

            <section class="appointments-welcome">
                <h1>Manage Appointments</h1>
                <p>
                    Review bookings, confirm appointments and manage
                    customer appointment requests.
                </p>
            </section>

            <?php if ($message !== ''): ?>
                <div class="appointment-message"><?= h($message) ?></div>
            <?php endif; ?>

            <section class="appointment-panel">
                <h2>Search &amp; Filter</h2>

                <form method="GET">
                    <div class="filter-grid">
                        <div>
                            <label for="appointmentSearch">Search</label>
                            <input
                                id="appointmentSearch"
                                type="text"
                                name="search"
                                placeholder="Customer, service or appointment ID"
                                value="<?= h($search) ?>"
                            >
                        </div>

                        <div>
                            <label for="appointmentDate">Appointment Date</label>
                            <input
                                id="appointmentDate"
                                type="date"
                                name="date"
                                value="<?= h($dateFilter) ?>"
                            >
                        </div>

                        <div>
                            <label for="appointmentStatus">Appointment Status</label>
                            <select id="appointmentStatus" name="status">
                                <option value="">All Statuses</option>
                                <?php foreach ($allowedStatuses as $status): ?>
                                    <option
                                        value="<?= h($status) ?>"
                                        <?= $statusFilter === $status ? 'selected' : '' ?>
                                    ><?= h($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="paymentStatus">Payment Status</label>
                            <select id="paymentStatus" name="payment">
                                <option value="">All Payments</option>
                                <?php foreach ($allowedPayments as $payment): ?>
                                    <option
                                        value="<?= h($payment) ?>"
                                        <?= $paymentFilter === $payment ? 'selected' : '' ?>
                                    ><?= h($payment) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="filter-actions">
                        <button
                            type="submit"
                            class="noq-button noq-button-sage noq-button-medium"
                        >Apply Filters</button>

                        <a class="clear-link" href="manage_appointments.php">
                            Clear Filters
                        </a>
                    </div>
                </form>
            </section>

            <section class="appointment-panel">
                <h2>Appointments</h2>
                <p>Showing <?= count($appointments) ?> appointment(s).</p>

                <?php if (!empty($appointments)): ?>
                    <div class="table-wrapper">
                        <table class="appointments-table">
                            <thead>
                                <tr>
                                    <th>Appointment ID</th>
                                    <th>Customer</th>
                                    <th>Service</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Fee</th>
                                    <th>Payment</th>
                                    <th>Appointment Status</th>
                                    <th>Queue Serial</th>
                                    <th>Queue Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $a): ?>
                                    <tr>
                                        <td>#<?= (int)$a['appointment_id'] ?></td>
                                        <td><?= h($a['customer_name']) ?></td>
                                        <td><?= h($a['service_name']) ?></td>
                                        <td>
                                            <?= h(date('d M Y', strtotime($a['slot_date']))) ?>
                                        </td>
                                        <td>
                                            <?= h(date('h:i A', strtotime($a['start_time']))) ?>
                                            -
                                            <?= h(date('h:i A', strtotime($a['end_time']))) ?>
                                        </td>
                                        <td>৳<?= number_format((float)$a['fee'], 2) ?></td>
                                        <td class="appointment-status"><?= h($a['payment_status']) ?></td>
                                        <td class="appointment-status"><?= h($a['appointment_status']) ?></td>
                                        <td>
                                            <?= $a['serial_number'] !== null
                                                ? (int)$a['serial_number']
                                                : '—' ?>
                                        </td>
                                        <td><?= h($a['queue_status'] ?? 'NOT JOINED') ?></td>
                                        <td>
                                            <div class="appointment-actions">
                                                <?php if ($a['appointment_status'] === 'BOOKED'): ?>
                                                    <form method="POST">
                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= h($_SESSION['appointment_management_csrf']) ?>"
                                                        >
                                                        <input
                                                            type="hidden"
                                                            name="appointment_id"
                                                            value="<?= (int)$a['appointment_id'] ?>"
                                                        >
                                                        <input type="hidden" name="action" value="confirm">
                                                        <button
                                                            type="submit"
                                                            class="noq-button noq-button-sage noq-button-small"
                                                        >Confirm</button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (in_array(
                                                    $a['appointment_status'],
                                                    ['BOOKED', 'CONFIRMED'],
                                                    true
                                                )): ?>
                                                    <form
                                                        method="POST"
                                                        onsubmit="return confirm('Are you sure you want to cancel this appointment?');"
                                                    >
                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= h($_SESSION['appointment_management_csrf']) ?>"
                                                        >
                                                        <input
                                                            type="hidden"
                                                            name="appointment_id"
                                                            value="<?= (int)$a['appointment_id'] ?>"
                                                        >
                                                        <input type="hidden" name="action" value="cancel">
                                                        <button
                                                            type="submit"
                                                            class="noq-button noq-button-orange noq-button-small"
                                                        >Cancel</button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (!in_array(
                                                    $a['appointment_status'],
                                                    ['BOOKED', 'CONFIRMED'],
                                                    true
                                                )): ?>
                                                    <span>No Action</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="appointment-empty">
                        No appointments match your search or filters.
                    </div>
                <?php endif; ?>
            </section>

        </div>
    </section>
</main>

</body>
</html>

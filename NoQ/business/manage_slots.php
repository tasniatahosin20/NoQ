
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();


// 1. BUSINESS AUTHENTICATION

if (
    !isset($_SESSION['business_id']) ||
    !isset($_SESSION['business_account_id'])
) {
    header("Location: login.php");
    exit;
}

$businessId = (int) $_SESSION['business_id'];
$accountId = (int) $_SESSION['business_account_id'];

$sql = "SELECT ba.account_status,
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


// 2. GENERAL SETTINGS

$today = new DateTimeImmutable('today');

$dayCodes = [
    1 => 'MON',
    2 => 'TUE',
    3 => 'WED',
    4 => 'THU',
    5 => 'FRI',
    6 => 'SAT',
    7 => 'SUN'
];

if (empty($_SESSION['slots_csrf'])) {
    $_SESSION['slots_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';


// 3. SHARED CAPACITY CALCULATION

function getSlotBookings($conn, $slotId)
{
    $sql = "SELECT

            (
                SELECT COUNT(*)
                FROM appointment
                WHERE slot_id = ?
                AND appointment_status IN ('BOOKED', 'CONFIRMED')
            )

            +

            (
                SELECT COUNT(*)
                FROM queue_entry
                WHERE slot_id = ?
                AND entry_type = 'WALK_IN'
                AND entry_status IN
                ('WAITING', 'CALLED', 'SERVING')
            )";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$slotId, $slotId]);

    return (int) $stmt->fetchColumn();
}


// 4. HANDLE FORM SUBMISSIONS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['slots_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';

    try {

        // A. GENERATE QUEUES AND TIME SLOTS

        if ($action === 'generate') {

            $serviceId = filter_var(
                $_POST['service_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $numberOfDays = filter_var(
                $_POST['days_to_generate'] ?? '',
                FILTER_VALIDATE_INT
            );

            $capacity = filter_var(
                $_POST['maximum_capacity'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                !$serviceId ||
                $numberOfDays === false ||
                $numberOfDays < 1 ||
                $numberOfDays > 7 ||
                $capacity === false ||
                $capacity < 1 ||
                $capacity > 500
            ) {
                throw new Exception("Invalid generation settings.");
            }

            $stmt = $conn->prepare(
                "SELECT service_id,
                        service_name,
                        estimated_duration
                 FROM service
                 WHERE service_id = ?
                 AND business_id = ?
                 AND service_status = 'ACTIVE'"
            );

            $stmt->execute([$serviceId, $businessId]);

            $service = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$service) {
                throw new Exception("Invalid or inactive service.");
            }

            $duration = (int) $service['estimated_duration'];

            if ($duration < 1 || $duration > 480) {
                throw new Exception("Invalid service duration.");
            }

            $queuesCreated = 0;
            $queuesExisting = 0;
            $slotsCreated = 0;
            $slotsExisting = 0;
            $closedDays = 0;
            $unconfiguredDays = 0;
            $pastSlotsSkipped = 0;

            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT business_id
                 FROM business
                 WHERE business_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$businessId]);

            if (!$stmt->fetch()) {
                throw new Exception("Business not found.");
            }

            for ($i = 0; $i < $numberOfDays; $i++) {

                $dateObject = $today->modify("+$i days");

                $slotDate = $dateObject->format('Y-m-d');

                $dayCode = $dayCodes[
                    (int) $dateObject->format('N')
                ];

                $stmt = $conn->prepare(
                    "SELECT opening_time,
                            closing_time,
                            is_closed
                     FROM business_hours
                     WHERE business_id = ?
                     AND day_of_week = ?"
                );

                $stmt->execute([$businessId, $dayCode]);

                $hours = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$hours) {
                    $unconfiguredDays++;
                    continue;
                }

                if ((int) $hours['is_closed'] === 1) {
                    $closedDays++;
                    continue;
                }

                if (
                    empty($hours['opening_time']) ||
                    empty($hours['closing_time'])
                ) {
                    $unconfiguredDays++;
                    continue;
                }

                $opening = new DateTimeImmutable(
                    $slotDate . ' ' . $hours['opening_time']
                );

                $closing = new DateTimeImmutable(
                    $slotDate . ' ' . $hours['closing_time']
                );

                if ($closing <= $opening) {
                    $unconfiguredDays++;
                    continue;
                }


                // CREATE DAILY QUEUE

                $stmt = $conn->prepare(
                    "SELECT queue_id
                     FROM queue
                     WHERE business_id = ?
                     AND service_id = ?
                     AND queue_date = ?
                     AND queue_type = 'SEPARATE'
                     LIMIT 1
                     FOR UPDATE"
                );

                $stmt->execute([
                    $businessId,
                    $serviceId,
                    $slotDate
                ]);

                $existingQueue = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existingQueue) {

                    $queuesExisting++;

                } else {

                    $queueName = $service['service_name'] . ' Queue';

                    $stmt = $conn->prepare(
                        "INSERT INTO queue
                        (
                            business_id,
                            service_id,
                            queue_name,
                            queue_type,
                            queue_status,
                            queue_date
                        )
                        VALUES (?, ?, ?, 'SEPARATE', 'OPEN', ?)"
                    );

                    $stmt->execute([
                        $businessId,
                        $serviceId,
                        $queueName,
                        $slotDate
                    ]);

                    $queuesCreated++;
                }


                // AUTOMATIC SLOT GENERATION

                $interval = new DateInterval(
                    'PT' . $duration . 'M'
                );

                $start = $opening;

                while (true) {

                    $end = $start->add($interval);

                    if ($end > $closing) {
                        break;
                    }

                    if (
                        $i === 0 &&
                        $start <= new DateTimeImmutable()
                    ) {
                        $pastSlotsSkipped++;
                        $start = $end;
                        continue;
                    }

                    $startTime = $start->format('H:i:s');
                    $endTime = $end->format('H:i:s');

                    $stmt = $conn->prepare(
                        "SELECT slot_id
                         FROM time_slot
                         WHERE service_id = ?
                         AND slot_date = ?
                         AND start_time < ?
                         AND end_time > ?
                         LIMIT 1"
                    );

                    $stmt->execute([
                        $serviceId,
                        $slotDate,
                        $endTime,
                        $startTime
                    ]);

                    if ($stmt->fetch()) {

                        $slotsExisting++;

                    } else {

                        $stmt = $conn->prepare(
                            "INSERT INTO time_slot
                            (
                                service_id,
                                slot_date,
                                start_time,
                                end_time,
                                maximum_capacity,
                                slot_status
                            )
                            VALUES (?, ?, ?, ?, ?, 'AVAILABLE')"
                        );

                        $stmt->execute([
                            $serviceId,
                            $slotDate,
                            $startTime,
                            $endTime,
                            $capacity
                        ]);

                        $slotsCreated++;
                    }

                    $start = $end;
                }
            }

            $conn->commit();

            $_SESSION['slots_message'] =
                "Generation completed! " .
                "Queues created: $queuesCreated. " .
                "Existing queues: $queuesExisting. " .
                "Slots created: $slotsCreated. " .
                "Existing slots skipped: $slotsExisting. " .
                "Past slots skipped: $pastSlotsSkipped. " .
                "Closed days skipped: $closedDays. " .
                "Unconfigured days skipped: $unconfiguredDays.";

            header("Location: manage_slots.php");
            exit;
        }


        // B. CLOSE OR REOPEN SLOT

        elseif ($action === 'change_status') {

            $slotId = filter_var(
                $_POST['slot_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $newStatus = $_POST['new_status'] ?? '';

            if (
                !$slotId ||
                !in_array(
                    $newStatus,
                    ['AVAILABLE', 'CLOSED'],
                    true
                )
            ) {
                throw new Exception("Invalid slot request.");
            }

            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT ts.*,
                        s.business_id
                 FROM time_slot ts
                 INNER JOIN service s
                    ON ts.service_id = s.service_id
                 WHERE ts.slot_id = ?
                 AND s.business_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$slotId, $businessId]);

            $slot = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                throw new Exception("Slot not found.");
            }

            $booked = getSlotBookings($conn, $slotId);

            if ($newStatus === 'CLOSED') {

                if ($booked > 0) {
                    throw new Exception(
                        "Cannot close a slot with existing bookings."
                    );
                }

            } else {

                if ($slot['slot_date'] < $today->format('Y-m-d')) {
                    throw new Exception("Past slots cannot be reopened.");
                }

                if ($booked >= (int)$slot['maximum_capacity']) {
                    throw new Exception("Slot capacity is full.");
                }

                $dayCode = $dayCodes[
                    (int) date(
                        'N',
                        strtotime($slot['slot_date'])
                    )
                ];

                $stmt = $conn->prepare(
                    "SELECT opening_time,
                            closing_time,
                            is_closed
                     FROM business_hours
                     WHERE business_id = ?
                     AND day_of_week = ?"
                );

                $stmt->execute([$businessId, $dayCode]);

                $hours = $stmt->fetch(PDO::FETCH_ASSOC);

                if (
                    !$hours ||
                    (int)$hours['is_closed'] === 1 ||
                    empty($hours['opening_time']) ||
                    empty($hours['closing_time']) ||
                    $slot['start_time'] < $hours['opening_time'] ||
                    $slot['end_time'] > $hours['closing_time']
                ) {
                    throw new Exception(
                        "Slot is outside business operating hours."
                    );
                }

                if (
                    $slot['slot_date'] === $today->format('Y-m-d') &&
                    $slot['start_time'] <= date('H:i:s')
                ) {
                    throw new Exception(
                        "Past time slots cannot be reopened."
                    );
                }
            }

            $stmt = $conn->prepare(
                "UPDATE time_slot
                 SET slot_status = ?
                 WHERE slot_id = ?"
            );

            $stmt->execute([$newStatus, $slotId]);

            $conn->commit();

            $_SESSION['slots_message'] =
                "Slot status updated successfully!";

            header("Location: manage_slots.php");
            exit;
        }

        else {
            throw new Exception("Invalid action.");
        }

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $error = $e->getMessage();
    }
}


// 5. GET ACTIVE SERVICES

$stmt = $conn->prepare(
    "SELECT service_id,
            service_name,
            estimated_duration
     FROM service
     WHERE business_id = ?
     AND service_status = 'ACTIVE'
     ORDER BY service_name"
);

$stmt->execute([$businessId]);

$services = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 6. GET DAILY QUEUES

$stmt = $conn->prepare(
    "SELECT q.queue_id,
            q.queue_name,
            q.queue_date,
            q.queue_status,
            s.service_name
     FROM queue q
     INNER JOIN service s
        ON q.service_id = s.service_id
     WHERE q.business_id = ?
     AND q.queue_type = 'SEPARATE'
     AND q.queue_date >= ?
     ORDER BY q.queue_date ASC,
              s.service_name ASC"
);

$stmt->execute([
    $businessId,
    $today->format('Y-m-d')
]);

$queues = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 7. GET TIME SLOTS

$stmt = $conn->prepare(
    "SELECT ts.*,
            s.service_name
     FROM time_slot ts
     INNER JOIN service s
        ON ts.service_id = s.service_id
     WHERE s.business_id = ?
     AND ts.slot_date >= ?
     ORDER BY ts.slot_date ASC,
              s.service_name ASC,
              ts.start_time ASC"
);

$stmt->execute([
    $businessId,
    $today->format('Y-m-d')
]);

$slots = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 8. SUCCESS MESSAGE

if (isset($_SESSION['slots_message'])) {

    $message = $_SESSION['slots_message'];

    unset($_SESSION['slots_message']);
}


// 9. HELPER FUNCTIONS

function h($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatSlotTime($time)
{
    return date('h:i A', strtotime($time));
}


// 10. PREPARE SLOT CAPACITY

foreach ($slots as &$slot) {

    $slot['booked_count'] = getSlotBookings(
        $conn,
        (int)$slot['slot_id']
    );

    $slot['remaining'] = max(
        0,
        (int)$slot['maximum_capacity'] -
        $slot['booked_count']
    );

}

unset($slot);


// 11. PAGE HEADER

$pageTitle = 'Appointment Slots - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ BUSINESS DESIGN SYSTEM */

.business-layout {

    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    display: flex;
    min-height: 100vh;

    background: var(--business-cream);
}


/*
   LEFT SIDEBAR - DASHBOARD MATCH */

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


/* LOGOUT */

.business-sidebar-bottom {

    margin-top: auto;
    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.2);
}

.business-sidebar-bottom .noq-button {

    width: 100%;
    justify-content: center;
}


/*
   MAIN WORKSPACE */

.business-main {

    flex: 1;
    min-width: 0;

    min-height: 100vh;

    padding: 35px;

    background: var(--business-cream);
}

.business-main-container {

    width: 100%;
    max-width: 1100px;

    margin: 0 auto;
}


/*
   WELCOME HEADER */

.business-welcome {

    padding: 25px 30px;
    margin-bottom: 25px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.business-welcome h1 {

    color: var(--business-cream);

    font-size: 28px;
    font-weight: 700;

    margin: 0 0 7px;
}

.business-welcome p {

    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    margin: 0;
    opacity: .9;
}


/*
   NOTIFICATIONS */

.slots-message,
.slots-error {

    padding: 14px 18px;
    margin-bottom: 20px;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 600;
    line-height: 1.7;
}

.slots-message {

    background: var(--business-sage);
    color: white;
}

.slots-error {

    background: #f8d7da;
    color: #721c24;
}


/*
   INFORMATION CARD */

.slots-info {

    padding: 19px 23px;
    margin-bottom: 22px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 12px;
}

.slots-info h2 {

    color: var(--business-cream);

    font-size: 17px;
    margin: 0 0 8px;
}

.slots-info p {

    color: var(--business-cream);

    font-size: 12px;
    line-height: 1.7;

    margin: 0;
    opacity: .9;
}


/*
   CONTENT CARDS */

.slots-box {

    padding: 25px;
    margin-bottom: 23px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.slots-box h2 {

    color: var(--business-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0 0 20px;
}

.slots-box-description {

    color: var(--business-cream);

    font-size: 12px;
    line-height: 1.6;

    margin: -10px 0 20px;
    opacity: .8;
}


/*
   GENERATION FORM */

.slots-form-grid {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 18px 20px;
}

.slots-field {

    min-width: 0;
}

.slots-field label {

    display: block;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 9px;
}

.slots-field input,
.slots-field select {

    width: 100%;
    min-height: 44px;

    padding: 10px 12px;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 2px solid transparent;
    border-radius: 7px;

    font-family: Arial, sans-serif;
    font-size: 13px;

    box-sizing: border-box;
    outline: none;
}

.slots-field input:focus,
.slots-field select:focus {

    border-color: var(--business-sage);
}

.slots-field small {

    display: block;

    margin-top: 7px;

    color: var(--business-cream);

    font-size: 11px;
    opacity: .8;
}


/*
   NOQ BUTTONS */

.slots-actions {

    margin-top: 23px;
    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.18);
}

.slots-submit {

    min-height: 44px;
    min-width: 225px;

    padding: 12px 22px;

    border: none;
    border-radius: 7px;

    background: var(--business-sage);
    color: var(--business-cream);

    font-family: Arial, sans-serif;
    font-size: 13px;
    font-weight: 700;

    cursor: pointer;

    transition: all .25s ease;
}

.slots-submit:hover {

    background: #6B8E70;

    transform: translateY(-2px);

    box-shadow: 0 5px 12px rgba(0,0,0,.15);
}

.slots-submit:active {
    transform: translateY(0);
}

.slots-status-button {

    min-height: 34px;

    padding: 8px 12px;

    border: none;
    border-radius: 6px;

    font-family: Arial, sans-serif;
    font-size: 11px;
    font-weight: 700;

    cursor: pointer;

    transition: all .2s ease;
}

.slots-close-button {

    background: var(--business-orange);
    color: white;
}

.slots-reopen-button {

    background: var(--business-sage);
    color: white;
}

.slots-status-button:hover {
    transform: translateY(-2px);
    filter: brightness(.93);
}
.slots-actions .noq-button {
    width: auto;
    max-width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 12px 20px;
    white-space: normal;
    text-align: center;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

@media (max-width: 480px) {
    .slots-actions .noq-button {
        width: 100%;
    }
}


/*
   TABLES */

.slots-table-wrapper {

    width: 100%;

    overflow-x: auto;

    border-radius: 8px;
}

.slots-table {

    width: 100%;
    min-width: 650px;

    border-collapse: collapse;

    font-size: 12px;
}

.slots-table th {

    padding: 14px 12px;

    background: #285B72;
    color: var(--business-cream);

    font-size: 11px;
    font-weight: 700;

    white-space: nowrap;
}

.slots-table td {

    padding: 13px 12px;

    color: var(--business-cream);

    border-bottom: 1px solid rgba(250,237,219,.17);

    text-align: center;
    vertical-align: middle;
}

.slots-table tbody tr:hover {
    background: rgba(250,237,219,.06);
}

.slots-table td:first-child {
    font-weight: 700;
}


/*
   STATUS LABELS */

.slot-status {

    display: inline-block;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 700;

    white-space: nowrap;
}

.slot-available {

    background: #d9eadb;
    color: #205b31;
}

.slot-full {

    background: #ffe1b8;
    color: #754400;
}

.slot-closed {

    background: #f8d7da;
    color: #721c24;
}


/*
   CAPACITY */

.capacity-text {

    display: block;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 700;
}

.capacity-subtext {

    display: block;

    margin-top: 4px;

    color: var(--business-cream);

    font-size: 10px;
    opacity: .75;
}


/*
   EMPTY STATE */

.slots-empty {

    padding: 30px 18px;

    text-align: center;

    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    opacity: .8;
}


/*
   RESPONSIVE */

@media(max-width: 1000px) {

    .business-sidebar {
        width: 225px;
        min-width: 225px;
    }

    .business-main {
        padding: 25px 20px;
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

    .business-main {
        padding: 20px 15px;
    }

    .slots-box {
        padding: 20px 15px;
    }

}

@media(max-width: 520px) {

    .business-welcome {
        padding: 22px 18px;
    }

    .business-welcome h1 {
        font-size: 22px;
    }

    .slots-form-grid {
        grid-template-columns: 1fr;
    }

    .slots-submit {
        width: 100%;
        min-width: 0;
    }

}

</style>


<main class="business-layout">


    <!--          REUSABLE LEFT SIDEBAR
     -->

    <?php

    $activePage = 'slots';

    (static function ($activePage) {
        include __DIR__ . '/../includes/components/business-sidebar.php';
    })($activePage);

    ?>


    <!--          MAIN WORKSPACE
     -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- PAGE HEADER -->

            <section class="business-welcome">

                <h1>Appointment Slots</h1>

                <p>
                    Generate daily queues, manage appointment
                    availability and control your time slot capacity.
                </p>

            </section>


            <!-- NOTIFICATIONS -->

            <?php if ($message !== ''): ?>

                <div class="slots-message">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <?php if ($error !== ''): ?>

                <div class="slots-error">
                    <?= h($error) ?>
                </div>

            <?php endif; ?>


         


            <!-- =================================
                 GENERATION FORM
            ================================== -->

            <section class="slots-box">

                <h2>Generate Queues and Time Slots</h2>

                <p class="slots-box-description">
                    Configure the service, generation period
                    and maximum customer capacity.
                </p>


                <?php if (count($services) > 0): ?>

                    <form method="POST" action="manage_slots.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['slots_csrf']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="generate"
                        >


                        <div class="slots-form-grid">


                            <div class="slots-field">

                                <label>Select Service</label>

                                <select
                                    name="service_id"
                                    required
                                >

                                    <option value="">
                                        Choose a service
                                    </option>

                                    <?php foreach ($services as $service): ?>

                                        <option value="<?= (int)$service['service_id'] ?>">

                                            <?= h($service['service_name']) ?>

                                            (<?= (int)$service['estimated_duration'] ?> minutes)

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="slots-field">

                                <label>Generation Period</label>

                                <select
                                    name="days_to_generate"
                                    required
                                >

                                    <?php for ($i = 1; $i <= 7; $i++): ?>

                                        <option
                                            value="<?= $i ?>"
                                            <?= $i === 1 ? 'selected' : '' ?>
                                        >

                                            <?= $i === 1
                                                ? 'Today only'
                                                : 'Today + next ' . ($i - 1) . ' days'
                                            ?>

                                        </option>

                                    <?php endfor; ?>

                                </select>


                            </div>


                            <div class="slots-field">

                                <label>
                                    Maximum Customers Per Time Slot
                                </label>

                                <input
                                    type="number"
                                    name="maximum_capacity"
                                    value="5"
                                    min="1"
                                    max="500"
                                    required
                                >

                            </div>


                            <div class="slots-field">

                                <label>Slot Duration</label>

                                <input
                                    type="text"
                                    value="Automatically determined by service"
                                    readonly
                                >

                            </div>


                        </div>


                        <div class="slots-actions">

                            <?php

                            (static function () {
                                $buttonText = 'Generate Queues and Slots';
                                $buttonHref = '';
                                $buttonType = 'submit';
                                $buttonSize = 'medium';

                                include __DIR__ . '/../includes/components/button-sage.php';
                            })();

?>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="slots-empty">
                        No active services found.
                        Please add or activate a service first.
                    </div>

                <?php endif; ?>

            </section>


            <!-- =================================
                 GENERATED DAILY QUEUES
            ================================== -->

            <section class="slots-box">

                <h2>Generated Daily Queues</h2>

                <p class="slots-box-description">
                    View all upcoming queues generated
                    for your active services.
                </p>


                <div class="slots-table-wrapper">

                    <table class="slots-table">

                        <thead>

                            <tr>
                                <th>Queue ID</th>
                                <th>Service</th>
                                <th>Queue Name</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($queues) > 0): ?>

                                <?php foreach ($queues as $queue): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$queue['queue_id'] ?>
                                        </td>

                                        <td>
                                            <?= h($queue['service_name']) ?>
                                        </td>

                                        <td>
                                            <?= h($queue['queue_name']) ?>
                                        </td>

                                        <td>
                                            <?= h(date(
                                                'd M Y',
                                                strtotime($queue['queue_date'])
                                            )) ?>
                                        </td>

                                        <td>
                                            <?= h($queue['queue_status']) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5">
                                        No queues generated yet.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


        


        </div>

    </section>

</main>

</body>
</html>

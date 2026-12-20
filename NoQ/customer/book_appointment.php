
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/Database.php';

// BUILDER PATTERN - PRESERVED
require_once __DIR__ . '/../patterns/builder/Appointment.php';
require_once __DIR__ . '/../patterns/builder/AppointmentBuilder.php';
require_once __DIR__ . '/../patterns/builder/AppointmentDirector.php';
require_once __DIR__ . '/../patterns/builder/ConcreteAppointmentBuilder.php';

$conn = Database::getInstance()->getConnection();

$customerId = (int) $_SESSION['customer_id'];

$today = new DateTimeImmutable('today');
$todayString = $today->format('Y-m-d');
$lastDate = $today->modify('+7 days')->format('Y-m-d');

$error = '';


// ======================================
// HELPER
// ======================================

function h($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// ======================================
// 1. GET SERVICE
// ======================================

$serviceId = (int) (
    $_GET['service_id']
    ?? $_POST['service_id']
    ?? 0
);

if ($serviceId <= 0) {
    header('Location: dashboard.php');
    exit;
}

$sql = "SELECT
            s.service_id,
            s.service_name,
            s.description,
            s.fee,
            s.estimated_duration,
            s.payment_required,
            s.business_id,
            b.business_name

        FROM service s

        INNER JOIN business b
            ON b.business_id = s.business_id

        WHERE s.service_id = ?
        AND s.service_status = 'ACTIVE'
        AND b.business_status = 'ACTIVE'
        AND b.approval_status = 'APPROVED'

        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute([$serviceId]);

$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    die('Service not found or unavailable.');
}

$businessId = (int) $service['business_id'];


// ======================================
// 2. DATE AND PERIOD SELECTION
// ======================================

$selectedDate = $_GET['date'] ?? $todayString;

$selectedPeriod = $_GET['period'] ?? 'morning';

$selectedHour = isset($_GET['hour'])
    ? (int) $_GET['hour']
    : null;

$dateObject = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $selectedDate
);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $selectedDate ||
    $selectedDate < $todayString ||
    $selectedDate > $lastDate
) {
    $selectedDate = $todayString;
    $dateObject = $today;
}

$periods = [
    'morning' => [
        'name' => 'Morning',
        'start' => 6,
        'end' => 12
    ],
    'afternoon' => [
        'name' => 'Afternoon',
        'start' => 12,
        'end' => 17
    ],
    'evening' => [
        'name' => 'Evening',
        'start' => 17,
        'end' => 24
    ]
];

if (!isset($periods[$selectedPeriod])) {
    $selectedPeriod = 'morning';
}

$period = $periods[$selectedPeriod];

if (
    $selectedHour !== null &&
    (
        $selectedHour < $period['start'] ||
        $selectedHour >= $period['end']
    )
) {
    $selectedHour = null;
}


// ======================================
// 3. CSRF TOKEN
// ======================================

if (empty($_SESSION['appointment_csrf'])) {
    $_SESSION['appointment_csrf'] = bin2hex(random_bytes(32));
}


// ======================================
// 4. AVAILABLE SLOT CALCULATION
// ======================================

function getAvailableSlots(
    $conn,
    $serviceId,
    $date,
    $period,
    $selectedHour = null
) {

    $startHour = $selectedHour !== null
        ? $selectedHour
        : $period['start'];

    $endHour = $selectedHour !== null
        ? $selectedHour + 1
        : $period['end'];

    $startTime = sprintf('%02d:00:00', $startHour);

    $endTime = $endHour === 24
        ? '24:00:00'
        : sprintf('%02d:00:00', $endHour);

    $sql = "SELECT
                ts.slot_id,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                ts.maximum_capacity,
                ts.slot_status,

                (
                    SELECT COUNT(*)
                    FROM appointment a
                    WHERE a.slot_id = ts.slot_id
                    AND a.appointment_status
                    IN ('BOOKED', 'CONFIRMED')
                ) AS appointment_count,

                (
                    SELECT COUNT(*)
                    FROM queue_entry qe
                    WHERE qe.slot_id = ts.slot_id
                    AND qe.entry_type = 'WALK_IN'
                    AND qe.entry_status
                    IN ('WAITING', 'CALLED', 'SERVING')
                ) AS walk_in_count

            FROM time_slot ts

            WHERE ts.service_id = ?
            AND ts.slot_date = ?
            AND ts.start_time >= ?
            AND ts.start_time < ?
            AND ts.slot_status = 'AVAILABLE'

            ORDER BY ts.start_time ASC";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $serviceId,
        $date,
        $startTime,
        $endTime
    ]);

    $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $available = [];

    $now = new DateTimeImmutable();

    foreach ($slots as $slot) {

        $slotStart = new DateTimeImmutable(
            $slot['slot_date'] . ' ' . $slot['start_time']
        );

        if ($slotStart <= $now) {
            continue;
        }

        $used =
            (int) $slot['appointment_count'] +
            (int) $slot['walk_in_count'];

        $remaining =
            (int) $slot['maximum_capacity'] - $used;

        if ($remaining > 0) {
            $slot['remaining_capacity'] = $remaining;
            $available[] = $slot;
        }
    }

    return $available;
}


// ======================================
// 5. CONFIRM BOOKING
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['appointment_csrf'], $token)
    ) {

        $error = 'Invalid request. Please refresh the page.';

    } else {

        $slotId = (int) ($_POST['slot_id'] ?? 0);

        try {

            if ($slotId <= 0) {
                throw new Exception('Please select an hour first.');
            }

            $conn->beginTransaction();

            // Lock selected slot.

            $sql = "SELECT *
                    FROM time_slot
                    WHERE slot_id = ?
                    AND service_id = ?
                    FOR UPDATE";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$slotId, $serviceId]);

            $slot = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                throw new Exception('Selected slot not found.');
            }

            // Check booking date.

            if (
                $slot['slot_date'] < $todayString ||
                $slot['slot_date'] > $lastDate
            ) {
                throw new Exception(
                    'Booking date is outside the allowed 7-day period.'
                );
            }

            // Check past time.

            $slotStart = new DateTimeImmutable(
                $slot['slot_date'] . ' ' . $slot['start_time']
            );

            if ($slotStart <= new DateTimeImmutable()) {
                throw new Exception('This time has already passed.');
            }

            if ($slot['slot_status'] !== 'AVAILABLE') {
                throw new Exception('This slot is no longer available.');
            }

            // Lock daily queue.

            $sql = "SELECT queue_id, queue_status
                    FROM queue
                    WHERE business_id = ?
                    AND service_id = ?
                    AND queue_date = ?
                    AND queue_type = 'SEPARATE'
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $businessId,
                $serviceId,
                $slot['slot_date']
            ]);

            $queue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$queue) {
                throw new Exception(
                    'No queue has been generated for this date.'
                );
            }

            if ($queue['queue_status'] !== 'OPEN') {
                throw new Exception(
                    'This queue is currently closed or paused.'
                );
            }

            // Check shared capacity.

            $sql = "SELECT

                    (
                        SELECT COUNT(*)
                        FROM appointment
                        WHERE slot_id = ?
                        AND appointment_status
                        IN ('BOOKED', 'CONFIRMED')
                    )

                    +

                    (
                        SELECT COUNT(*)
                        FROM queue_entry
                        WHERE slot_id = ?
                        AND entry_type = 'WALK_IN'
                        AND entry_status
                        IN ('WAITING', 'CALLED', 'SERVING')
                    )";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$slotId, $slotId]);

            $usedCapacity = (int) $stmt->fetchColumn();

            if ($usedCapacity >= (int) $slot['maximum_capacity']) {
                throw new Exception(
                    'This hour has no available appointment capacity.'
                );
            }

            // Prevent duplicate booking.

            $sql = "SELECT appointment_id
                    FROM appointment
                    WHERE customer_id = ?
                    AND slot_id = ?
                    AND appointment_status
                    IN ('BOOKED', 'CONFIRMED')
                    LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$customerId, $slotId]);

            if ($stmt->fetch()) {
                throw new Exception(
                    'You already have a booking for this slot.'
                );
            }

            // Generate next serial number.

            $queueId = (int) $queue['queue_id'];

            $sql = "SELECT COALESCE(MAX(serial_number), 0) + 1
                    FROM queue_entry
                    WHERE queue_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$queueId]);

            $serialNumber = (int) $stmt->fetchColumn();

            // ======================================
            // BUILDER PATTERN
            // ======================================

            $nameLower = strtolower($service['service_name']);

            $isMedical =
                strpos($nameLower, 'mri') !== false ||
                strpos($nameLower, 'blood') !== false ||
                strpos($nameLower, 'x-ray') !== false ||
                strpos($nameLower, 'x ray') !== false ||
                strpos($nameLower, 'xray') !== false ||
                strpos($nameLower, 'doctor') !== false ||
                strpos($nameLower, 'consultation') !== false;

            if ($isMedical) {
                $builder = new MedicalAppointmentBuilder();
            } else {
                $builder = new GeneralAppointmentBuilder();
            }

            $director = new AppointmentDirector();

            $appointmentData = $director->CreateAppointment(
                $builder,
                $customerId,
                $businessId,
                $serviceId,
                $slotId,
                (int) $service['payment_required']
            );

            // Save appointment.

            $sql = "INSERT INTO appointment
                    (
                        customer_id,
                        service_id,
                        slot_id,
                        appointment_status
                    )
                    VALUES (?, ?, ?, 'BOOKED')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $appointmentData->customerId,
                $appointmentData->serviceId,
                $appointmentData->slotId
            ]);

            $appointmentId = (int) $conn->lastInsertId();

            // Create pending payment.

            $sql = "INSERT INTO payment
                    (
                        customer_id,
                        business_id,
                        appointment_id,
                        entry_id,
                        amount,
                        payment_method,
                        payment_status
                    )
                    VALUES (?, ?, ?, NULL, ?, 'ONLINE', 'PENDING')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $customerId,
                $businessId,
                $appointmentId,
                (float) $service['fee']
            ]);

            $paymentId = (int) $conn->lastInsertId();

            // Update slot status when full.

            if (
                $usedCapacity + 1 >=
                (int) $slot['maximum_capacity']
            ) {

                $stmt = $conn->prepare(
                    "UPDATE time_slot
                     SET slot_status = 'FULL'
                     WHERE slot_id = ?"
                );

                $stmt->execute([$slotId]);
            }

            $conn->commit();

            $_SESSION['appointment_csrf'] = bin2hex(random_bytes(32));

            header('Location: payment.php?id=' . $paymentId);
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}


// ======================================
// 6. GET AVAILABLE HOURS
// ======================================

$availableHours = [];

for (
    $hour = $period['start'];
    $hour < $period['end'];
    $hour++
) {

    $hourSlots = getAvailableSlots(
        $conn,
        $serviceId,
        $selectedDate,
        $period,
        $hour
    );

    if (!empty($hourSlots)) {
        $availableHours[$hour] = $hourSlots[0];
    }
}


// ======================================
// 7. SELECTED SLOT
// ======================================

$selectedSlot = null;

if ($selectedHour !== null) {

    $hourSlots = getAvailableSlots(
        $conn,
        $serviceId,
        $selectedDate,
        $period,
        $selectedHour
    );

    if (!empty($hourSlots)) {
        $selectedSlot = $hourSlots[0];
    }
}


// ======================================
// 8. PAGE HEADER
// ======================================

$pageTitle = 'Book Appointment - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>


<style>
* {
    box-sizing: border-box;
}

.booking-page {
    background: #FAEEDC;
    min-height: 100vh;
    padding: 20px 30px 30px;
    color: #104761;
    font-family: 'Poppins', Arial, sans-serif;
}

.booking-container {
    max-width: 1350px;
    margin: auto;
}

/* HEADER */

.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    gap: 15px;
}

.booking-header h1 {
    color: #104761;
    font-size: 27px;
    margin: 0 0 4px;
}

.booking-header p {
    margin: 0;
    color: #617B7C;
    font-size: 13px;
}

/* SERVICE SUMMARY - HORIZONTAL */

.booking-service {
    background: #104761;
    color: #FAEEDC;
    padding: 22px 28px;
    border-radius: 13px;
    margin-bottom: 17px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 30px;
    box-shadow: 0 5px 15px #10476115;
}

.booking-service-main {
    flex: 1;
    min-width: 0;
}

.booking-service h2 {
    color: #FAEEDC;
    font-size: 24px;
    margin: 0 0 4px;
}

.booking-business {
    color: #E7E9DB;
    font-size: 14px;
    margin: 0;
}

.booking-description {
    color: #E7E9DB;
    font-size: 13px;
    margin-top: 12px;
}

.booking-service-details {
    display: flex;
    gap: 10px;
    flex-shrink: 0;
}

.booking-info-item {
    background: #789B80;
    padding: 13px 16px;
    border-radius: 9px;
    min-width: 130px;
}

.booking-info-item span {
    display: block;
    color: #FFFFFF;
    font-size: 11px;
    margin-bottom: 5px;
}

.booking-info-item strong {
    display: block;
    color: #FFFFFF;
    font-size: 15px;
    font-variant-numeric: tabular-nums;
}

/* ALL PANELS SAGE GREEN */

.booking-panel {
    background: #DCE8D8;
    border: 1px solid #A5BBA1;
    border-radius: 13px;
    padding: 18px 22px;
    margin-bottom: 15px;
    box-shadow: 0 3px 10px #10476108;
}

.booking-panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 13px;
}

.booking-panel-heading h2 {
    color: #104761;
    font-size: 18px;
    margin: 0;
}

.booking-panel-heading p {
    color: #607A7C;
    font-size: 12px;
    margin: 0;
}

/* DATE SELECTION */

.date-grid {
    display: grid;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 9px;
}

.booking-option {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    min-width: 0;
    min-height: 65px;
    padding: 8px 5px;
    background: #C5D8C1;
    color: #104761;
    border: 1px solid #A5BBA1;
    border-radius: 9px;
    text-decoration: none;
    transition: background .2s, color .2s, transform .2s;
}

.booking-option:hover {
    background: #B4CCB0;
    transform: translateY(-2px);
}

.booking-option.selected {
    background: #104761;
    color: #FFFFFF;
    border-color: #104761;
}

.option-name {
    font-size: 12px;
}

.option-number {
    font-size: 21px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.booking-option.selected .option-name,
.booking-option.selected .option-number {
    color: #FFFFFF;
}

/* PERIOD SELECTION */

.period-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.period-grid .booking-option {
    min-height: 68px;
}

.period-grid strong {
    font-size: 15px;
}

.period-grid span {
    font-size: 12px;
}

/* HOUR SELECTION */

.hour-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 9px;
}

.hour-grid .booking-option {
    min-height: 62px;
}

.hour-grid strong {
    font-size: 14px;
    font-variant-numeric: tabular-nums;
}

.hour-grid small {
    color: #416D51;
    font-size: 11px;
    font-weight: 700;
}

.hour-grid .selected small {
    color: #FFFFFF;
}

.booking-muted {
    color: #607A7C;
    font-size: 12px;
    margin-top: 9px;
}

/* SELECTED APPOINTMENT */

.selected-booking {
    background: #104761;
    color: #FAEEDC;
    padding: 19px 22px;
    border-radius: 12px;
    margin-top: 18px;
    animation: bookingReveal .25s ease;
}

.selected-booking h3 {
    color: #FAEEDC;
    font-size: 19px;
    margin: 0 0 8px;
}

.selected-booking p {
    color: #FAEEDC;
    font-size: 13px;
}

.selected-time {
    background: #285C72;
    border: 1px solid #527C8C;
    border-radius: 9px;
    padding: 13px 17px;
    margin: 12px 0;
}

.selected-time span {
    font-size: 11px;
    color: #E5EADD;
}

.selected-time strong {
    display: block;
    font-size: 23px;
    color: #FFFFFF;
    font-variant-numeric: tabular-nums;
}

/* BUTTON */

.booking-confirm {
    width: 100%;
    min-height: 49px;
    margin-top: 12px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
}

.booking-confirm:disabled {
    opacity: .7;
    cursor: wait;
}

.booking-back {
    white-space: nowrap;
}

/* EMPTY STATE */

.booking-empty {
    background: #C5D8C1;
    border: 1px dashed #789B80;
    border-radius: 9px;
    padding: 18px;
    text-align: center;
    color: #104761;
    font-size: 13px;
}

/* ERROR */

.booking-message {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 13px;
}

.booking-error {
    background: #F8D7DA;
    color: #721C24;
    border: 1px solid #E6AEB4;
}

/* ANIMATION */

@keyframes bookingReveal {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .booking-service {
        align-items: flex-start;
        flex-direction: column;
        gap: 17px;
    }

    .booking-service-details {
        width: 100%;
    }

    .booking-info-item {
        flex: 1;
        min-width: 0;
    }

    .date-grid {
        grid-template-columns: repeat(4, 1fr);
    }

    .hour-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

@media(max-width: 600px) {
    .booking-page {
        padding: 15px 12px 25px;
    }

    .booking-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .booking-header h1 {
        font-size: 23px;
    }

    .booking-service {
        padding: 18px;
    }

    .booking-service h2 {
        font-size: 21px;
    }

    .booking-service-details {
        flex-wrap: wrap;
    }

    .booking-info-item {
        flex: 1 1 28%;
        padding: 10px;
    }

    .booking-info-item strong {
        font-size: 13px;
    }

    .booking-panel {
        padding: 15px;
    }

    .date-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 7px;
    }

    .period-grid {
        grid-template-columns: 1fr;
    }

    .hour-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .selected-booking {
        padding: 16px;
    }
}

@media(max-width: 360px) {
    .hour-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<main class="booking-page">
<div class="booking-container">

    <header class="booking-header">
        <div>
            <h1>Book Your Appointment</h1>
            <p>Choose a date and time that works for you.</p>
        </div>

        <a href="services.php?business_id=<?= $businessId ?>"
           class="noq-button noq-button-sage noq-button-medium booking-back">
            Back to Services
        </a>
    </header>

    <?php if ($error !== ''): ?>
        <div class="booking-message booking-error">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <!-- SERVICE INFORMATION -->

    <section class="booking-service">

        <div class="booking-service-main">

            <h2><?= h($service['service_name']) ?></h2>

            <p class="booking-business">
                <?= h($service['business_name']) ?>
            </p>

            <?php if (!empty($service['description'])): ?>
                <p class="booking-description">
                    <?= h($service['description']) ?>
                </p>
            <?php endif; ?>

        </div>

        <div class="booking-service-details">

            <div class="booking-info-item">
                <span>Service Fee</span>
                <strong>
                    ৳<?= number_format((float)$service['fee'], 2) ?>
                </strong>
            </div>

            <div class="booking-info-item">
                <span>Estimated Duration</span>
                <strong>
                    <?= (int)$service['estimated_duration'] ?> minutes
                </strong>
            </div>

            <div class="booking-info-item">
                <span>Advance Booking</span>
                <strong>7 Days</strong>
            </div>

        </div>

    </section>

    <!-- DATE SELECTION -->

    <section class="booking-panel">

        <div class="booking-panel-heading">
            <h2>1. Choose Your Date</h2>
            <p><?= h($dateObject->format('F Y')) ?></p>
        </div>

        <div class="date-grid">

            <?php for ($i = 0; $i <= 7; $i++): ?>

                <?php
                $date = $today->modify("+$i days");
                $dateValue = $date->format('Y-m-d');

                $url = '?service_id=' . $serviceId .
                       '&date=' . $dateValue .
                       '&period=' . $selectedPeriod;
                ?>

                <a class="booking-option <?= $selectedDate === $dateValue ? 'selected' : '' ?>"
                   href="<?= h($url) ?>">

                    <span class="option-name">
                        <?= $i === 0 ? 'Today' : h($date->format('D')) ?>
                    </span>

                    <strong class="option-number">
                        <?= h($date->format('d')) ?>
                    </strong>

                </a>

            <?php endfor; ?>

        </div>

        <p class="booking-muted">
            Selected date:
            <strong><?= h($dateObject->format('l, d F Y')) ?></strong>
        </p>

    </section>

    <!-- PERIOD SELECTION -->

    <section class="booking-panel">

        <div class="booking-panel-heading">
            <h2>2. Choose a Time Period</h2>
        </div>

        <div class="period-grid">

            <?php foreach ($periods as $key => $p): ?>

                <a class="booking-option <?= $selectedPeriod === $key ? 'selected' : '' ?>"
                   href="?service_id=<?= $serviceId ?>&date=<?= h($selectedDate) ?>&period=<?= h($key) ?>">

                    <strong><?= h($p['name']) ?></strong>

                    <span>
                        <?= h(date('g A', strtotime(sprintf('%02d:00', $p['start'])))) ?>
                        –
                        <?= $p['end'] === 24
                            ? '12 AM'
                            : h(date('g A', strtotime(sprintf('%02d:00', $p['end']))))
                        ?>
                    </span>

                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- HOUR SELECTION -->

    <section class="booking-panel">

        <div class="booking-panel-heading">
            <h2>3. Choose an Available Hour</h2>
        </div>

        <p class="booking-muted" style="margin-top:-5px;margin-bottom:14px;">
            NoQ automatically selects the earliest available slot within your chosen hour.
        </p>

        <?php if (!empty($availableHours)): ?>

            <div class="hour-grid">

                <?php foreach ($availableHours as $hour => $slot): ?>

                    <a class="booking-option <?= $selectedHour === (int)$hour ? 'selected' : '' ?>"
                       href="?service_id=<?= $serviceId ?>&date=<?= h($selectedDate) ?>&period=<?= h($selectedPeriod) ?>&hour=<?= $hour ?>">

                        <strong>
                            <?= h(date('g:i A', strtotime(sprintf('%02d:00', $hour)))) ?>
                        </strong>

                        <small>Available</small>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="booking-empty">
                No available hours in this period.
                <p>Please choose another date or time period.</p>
            </div>

        <?php endif; ?>

        <!-- SELECTED APPOINTMENT -->

        <?php if ($selectedHour !== null && $selectedSlot): ?>

            <div class="selected-booking">

                <h3>Your Selected Appointment</h3>

                <p>
                    <?= h(date('l, d F Y', strtotime($selectedSlot['slot_date']))) ?>
                </p>

                <div class="selected-time">

                    <span>Appointment Time</span>

                    <strong>
                        <?= h(date('h:i A', strtotime($selectedSlot['start_time']))) ?>
                        –
                        <?= h(date('h:i A', strtotime($selectedSlot['end_time']))) ?>
                    </strong>

                </div>

                <p>
                    Available capacity:
                    <strong><?= (int)$selectedSlot['remaining_capacity'] ?></strong>
                </p>

                <p>
                    Service fee:
                    <strong>৳<?= number_format((float)$service['fee'], 2) ?></strong>
                </p>

                <form method="POST" id="bookingForm">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= h($_SESSION['appointment_csrf']) ?>">

                    <input type="hidden"
                           name="service_id"
                           value="<?= $serviceId ?>">

                    <input type="hidden"
                           name="slot_id"
                           value="<?= (int)$selectedSlot['slot_id'] ?>">

                    <button type="submit"
                            class="noq-button noq-button-sage booking-confirm"
                            id="confirmBooking">

                        Confirm Appointment & Continue to Payment

                    </button>

                </form>

                <p class="booking-muted" style="color:#FAEEDC;">
                    You will proceed to payment after confirmation.
                </p>

            </div>

        <?php elseif ($selectedHour !== null): ?>

            <div class="booking-message booking-error">
                This hour is no longer available. Please choose another hour.
            </div>

        <?php endif; ?>

    </section>

    <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:15px;">

        <a href="my_appointments.php"
           class="noq-button noq-button-secondary noq-button-medium">
            My Appointments
        </a>

        <a href="dashboard.php"
           class="noq-button noq-button-secondary noq-button-medium">
            Dashboard
        </a>

    </div>

</div>
</main>

<script>
document.getElementById('bookingForm')?.addEventListener('submit', function () {

    const button = document.getElementById('confirmBooking');

    if (button) {
        button.disabled = true;
        button.textContent = 'Processing Your Appointment...';
    }

});
</script>

</body>
</html>

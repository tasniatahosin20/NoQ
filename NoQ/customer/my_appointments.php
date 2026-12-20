
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();
$customerId = (int) $_SESSION['customer_id'];

$timezone = new DateTimeZone('Asia/Dhaka');
$now = new DateTimeImmutable('now', $timezone);
$today = $now->format('Y-m-d');

if (empty($_SESSION['my_appointments_csrf'])) {
    $_SESSION['my_appointments_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';


// ======================================
// 1. CANCEL APPOINTMENT
// ======================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'cancel'
) {
    $token = $_POST['csrf_token'] ?? '';
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['my_appointments_csrf'], $token)
    ) {
        $message = 'Invalid request. Please refresh the page.';
        $messageType = 'error';

    } elseif ($appointmentId <= 0) {
        $message = 'Invalid appointment.';
        $messageType = 'error';

    } else {

        try {
            $conn->beginTransaction();

            $sql = "SELECT
                        a.appointment_id,
                        a.appointment_status,
                        ts.slot_date,
                        ts.start_time,
                        qe.entry_id,
                        qe.entry_status
                    FROM appointment a
                    INNER JOIN time_slot ts
                        ON ts.slot_id = a.slot_id
                    LEFT JOIN queue_entry qe
                        ON qe.appointment_id = a.appointment_id
                    WHERE a.appointment_id = ?
                    AND a.customer_id = ?
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId, $customerId]);

            $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$appointment) {
                throw new Exception('Appointment not found.');
            }

            $appointmentTime = new DateTimeImmutable(
                $appointment['slot_date'] . ' ' .
                $appointment['start_time'],
                $timezone
            );

            if (
                !in_array(
                    $appointment['appointment_status'],
                    ['BOOKED', 'CONFIRMED'],
                    true
                ) ||
                $appointmentTime <= $now ||
                in_array(
                    $appointment['entry_status'],
                    ['CALLED', 'SERVING', 'COMPLETED'],
                    true
                )
            ) {
                throw new Exception(
                    'This appointment can no longer be cancelled online.'
                );
            }

            // Update appointment.

            $sql = "UPDATE appointment
                    SET appointment_status = 'CANCELLED'
                    WHERE appointment_id = ?
                    AND customer_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId, $customerId]);

            // Update associated queue entry.

            if (!empty($appointment['entry_id'])) {

                $sql = "UPDATE queue_entry
                        SET entry_status = 'CANCELLED',
                            cancelled_at = NOW()
                        WHERE entry_id = ?
                        AND entry_status = 'WAITING'";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    (int)$appointment['entry_id']
                ]);
            }

            // Record cancellation history.

            $sql = "INSERT INTO appointment_history
                    (appointment_id, change_type, change_reason)
                    VALUES (?, 'CANCELLED', 'Cancelled by customer')";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$appointmentId]);

            $conn->commit();

            $_SESSION['my_appointments_csrf'] =
                bin2hex(random_bytes(32));

            header('Location: my_appointments.php?cancelled=success');
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}


// ======================================
// 2. SUCCESS MESSAGES
// ======================================

if (($_GET['cancelled'] ?? '') === 'success') {
    $message = 'Your appointment has been cancelled.';
    $messageType = 'success';
}

if (($_GET['booked'] ?? '') === 'success') {
    $message = 'Your appointment was booked successfully.';
    $messageType = 'success';
}


// ======================================
// 3. GET APPOINTMENTS
// ======================================

$sql = "SELECT
            a.appointment_id,
            a.appointment_status,
            a.created_at,

            s.service_name,
            b.business_name,

            ts.slot_date,
            ts.start_time,
            ts.end_time,

            qe.entry_id,
            qe.serial_number,
            qe.entry_status,

            p.payment_id,
            p.payment_status

        FROM appointment a

        INNER JOIN service s
            ON s.service_id = a.service_id

        INNER JOIN business b
            ON b.business_id = s.business_id

        INNER JOIN time_slot ts
            ON ts.slot_id = a.slot_id

        LEFT JOIN queue_entry qe
            ON qe.appointment_id = a.appointment_id

        LEFT JOIN payment p
            ON p.payment_id = (
                SELECT p2.payment_id
                FROM payment p2
                WHERE p2.appointment_id = a.appointment_id
                ORDER BY p2.payment_id DESC
                LIMIT 1
            )

        WHERE a.customer_id = ?

        AND (
            ts.slot_date > CURDATE()

            OR (
                ts.slot_date = CURDATE()
                AND ts.end_time >= CURTIME()
            )
        )

        ORDER BY
            ts.slot_date ASC,
            ts.start_time ASC,
            a.appointment_id ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$customerId]);

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ======================================
// 4. HELPERS
// ======================================

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function statusClass($status): string
{
    return match ($status) {
        'CONFIRMED', 'CALLED', 'SERVING' => 'confirmed',
        'BOOKED', 'WAITING', 'RESCHEDULED' => 'booked',
        'COMPLETED' => 'completed',
        'CANCELLED', 'NO_SHOW' => 'cancelled',
        'EXPIRED' => 'expired',
        default => 'neutral'
    };
}


// ======================================
// 5. PAGE HEADER
// ======================================

$pageTitle = 'My Appointments - NoQ';

require_once __DIR__ . '/../includes/header.php';


// ======================================
// 6. REUSABLE APPOINTMENT CARD
// ======================================

$renderAppointmentCard = function ($appointment) use ($today, $now) {

    $appointmentStatus = $appointment['appointment_status'];
    $queueStatus = $appointment['entry_status'];

    $appointmentDate = date(
        'Y-m-d',
        strtotime($appointment['slot_date'])
    );

    $isPastAppointment = $appointmentDate < $today;
    $isTodayAppointment = $appointmentDate === $today;
    $isFutureAppointment = $appointmentDate > $today;

    $appointmentTime = new DateTimeImmutable(
        $appointment['slot_date'] . ' ' .
        $appointment['start_time'],
        new DateTimeZone('Asia/Dhaka')
    );

    // Only these queue statuses allow live tracking.

    $activeQueueStatuses = [
        'WAITING',
        'CALLED',
        'SERVING'
    ];

    // Determine whether the appointment can be tracked.

    $canTrackQueue =
        $isTodayAppointment &&
        !empty($appointment['entry_id']) &&
        in_array($queueStatus, $activeQueueStatuses, true) &&
        !in_array(
            $appointmentStatus,
            ['CANCELLED', 'COMPLETED'],
            true
        );

    // Determine whether cancellation is allowed.

    $canCancel =
        in_array(
            $appointmentStatus,
            ['BOOKED', 'CONFIRMED'],
            true
        ) &&
        !in_array(
            $queueStatus,
            ['CALLED', 'SERVING', 'COMPLETED'],
            true
        ) &&
        $appointmentTime > $now;

    // Display expired appointments clearly.

    $displayStatus = $queueStatus ?: $appointmentStatus;

    if (
        $isPastAppointment &&
        in_array(
            $displayStatus,
            ['BOOKED', 'CONFIRMED', 'WAITING', 'CALLED', 'SERVING'],
            true
        )
    ) {
        $displayStatus = 'EXPIRED';
    }

    $cardWidth = '100%';
    $cardHeight = 'auto';

    ob_start();
    ?>

    <div class="appointment-card">

        <!-- SERVICE AND BUSINESS -->

        <div class="appointment-card-top">

            <div>
                <h2><?= h($appointment['service_name']) ?></h2>

                <p class="appointment-business">
                    <?= h($appointment['business_name']) ?>
                </p>
            </div>

            <span class="appointment-status <?= h(statusClass($displayStatus)) ?>">
                <?= h(str_replace('_', ' ', $displayStatus)) ?>
            </span>

        </div>


        <!-- APPOINTMENT DETAILS -->

        <div class="appointment-details">

            <div class="appointment-detail">
                <span>Appointment Date</span>

                <strong>
                    <?= h(date(
                        'd M Y',
                        strtotime($appointment['slot_date'])
                    )) ?>
                </strong>
            </div>

            <div class="appointment-detail">
                <span>Appointment Time</span>

                <strong>
                    <?= h(date(
                        'h:i A',
                        strtotime($appointment['start_time'])
                    )) ?>
                    –
                    <?= h(date(
                        'h:i A',
                        strtotime($appointment['end_time'])
                    )) ?>
                </strong>
            </div>

            <div class="appointment-detail">
                <span>Serial Number</span>

                <strong>
                    <?= $appointment['serial_number'] !== null
                        ? h($appointment['serial_number'])
                        : 'Not assigned' ?>
                </strong>
            </div>

        </div>


        <!-- ACTIONS -->

        <div class="appointment-actions">

            <span class="appointment-reference">
                Booking #<?= (int)$appointment['appointment_id'] ?>
            </span>

            <div class="appointment-action-buttons">


                <!-- PAYMENT -->

                <?php if (
                    in_array(
                        $appointment['payment_status'] ?? '',
                        ['PENDING', 'FAILED'],
                        true
                    ) &&
                    !empty($appointment['payment_id'])
                ): ?>

                    <a
                        href="payment.php?id=<?= (int)$appointment['payment_id'] ?>"
                        class="noq-button noq-button-orange noq-button-medium"
                    >
                        Pay Now
                    </a>


                <!-- TRACK QUEUE: TODAY'S ACTIVE ENTRIES ONLY -->

                <?php elseif ($canTrackQueue): ?>

                    <a
                        href="track_queue.php?entry_id=<?= (int)$appointment['entry_id'] ?>"
                        class="noq-button noq-button-sage noq-button-medium"
                    >
                        Track Queue
                    </a>


                <!-- PAST APPOINTMENT -->

                <?php elseif ($isPastAppointment): ?>

                    <span class="appointment-reference">
                        Queue Expired
                    </span>


                <!-- FUTURE APPOINTMENT -->

                <?php elseif ($isFutureAppointment): ?>

                    <span class="appointment-reference">
                        Queue tracking available on appointment day
                    </span>


                <!-- TODAY BUT NO ACTIVE QUEUE -->

                <?php elseif (
                    in_array(
                        $queueStatus,
                        ['COMPLETED', 'CANCELLED', 'NO_SHOW'],
                        true
                    )
                ): ?>

                    <span class="appointment-reference">
                        <?= h(str_replace('_', ' ', $queueStatus)) ?>
                    </span>

                <?php else: ?>

                    <span class="appointment-reference">
                        Queue entry not available
                    </span>

                <?php endif; ?>


                <!-- CANCEL APPOINTMENT -->

                <?php if ($canCancel): ?>

                    <form
                        method="POST"
                        class="cancel-form"
                        onsubmit="return confirm('Are you sure you want to cancel this appointment?');"
                    >

                        <input type="hidden" name="action" value="cancel">

                        <input
                            type="hidden"
                            name="appointment_id"
                            value="<?= (int)$appointment['appointment_id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['my_appointments_csrf']) ?>"
                        >

                        <button
                            type="submit"
                            class="noq-button noq-button-orange noq-button-medium"
                        >
                            Cancel Appointment
                        </button>

                    </form>

                <?php endif; ?>


            </div>

        </div>

    </div>

    <?php

    $cardContent = ob_get_clean();

    ob_start();

    require __DIR__ . '/../includes/components/card.php';

    return ob_get_clean();
};

?>


<style>

/* =========================================
   MY APPOINTMENTS - NOQ
   ========================================= */

.appointments-page {
    min-height: 100vh;
    padding: 28px;
    background: var(--noq-cream);
}

.appointments-container {
    max-width: 1250px;
    width: 100%;
    margin: 0 auto;
}


/* PAGE HEADER */

.appointments-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding: 22px 26px;
    margin-bottom: 22px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: var(--noq-radius);
    box-shadow: var(--noq-shadow);
}

.appointments-header h1 {
    color: var(--noq-cream);
    font-size: 27px;
    margin-bottom: 5px;
}

.appointments-header p {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: .9;
}


/* MESSAGES */

.appointment-message {
    padding: 14px 18px;
    margin-bottom: 20px;
    border-radius: var(--noq-radius-small);
    font-size: 14px;
    font-weight: 700;
}

.appointment-message.success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.appointment-message.error {
    background: var(--noq-orange);
    color: var(--noq-cream);
}


/* APPOINTMENT CARD COMPONENT */

.appointments-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    align-items: stretch;
}

.appointments-list .noq-card-wrapper {
    width: 100%;
    min-width: 0;
    --card-height: 100% !important;
}

.appointments-list .noq-card-content {
    position: relative;
    inset: auto;

    width: 100%;
    height: 100%;
    min-height: 260px;

    padding: 22px;

    display: flex;
    align-items: stretch;
    justify-content: center;

    text-align: left;
    overflow: visible;
}


/* CARD CONTENT */

.appointment-card {
    display: flex;
    flex-direction: column;
    width: 100%;
    gap: 18px;
}

.appointment-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 12px;
}

.appointment-card-top h2 {
    color: var(--noq-cream);
    font-size: 20px;
    margin-bottom: 4px;
    overflow-wrap: anywhere;
}

.appointment-business {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: .85;
}


/* STATUS */

.appointment-status {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.appointment-status.confirmed {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.appointment-status.booked {
    background: var(--noq-cream);
    color: var(--noq-navy);
}

.appointment-status.completed {
    background: var(--noq-white);
    color: var(--noq-navy);
}

.appointment-status.cancelled {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.appointment-status.expired {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.appointment-status.neutral {
    background: var(--noq-white);
    color: var(--noq-navy);
}


/* DETAILS */

.appointment-details {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.appointment-detail {
    background: rgba(250, 237, 219, .10);
    border: 1px solid rgba(250, 237, 219, .18);
    border-radius: 8px;
    padding: 12px;
    min-width: 0;
}

.appointment-detail span {
    display: block;
    color: var(--noq-cream);
    font-size: 11px;
    opacity: .8;
    margin-bottom: 5px;
}

.appointment-detail strong {
    display: block;
    color: var(--noq-cream);
    font-size: 14px;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}


/* ACTIONS */

.appointment-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;

    margin-top: auto;
    padding-top: 14px;

    border-top: 1px solid rgba(250, 237, 219, .25);
}

.appointment-reference {
    color: var(--noq-cream);
    font-size: 12px;
    opacity: .85;
}

.appointment-action-buttons {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.cancel-form {
    margin: 0;
}

.appointment-action-buttons .noq-button {
    margin: 0;
}


/* EMPTY STATE */

.appointments-empty {
    background: var(--noq-white);
    border: 1px solid var(--noq-sage);
    border-radius: var(--noq-radius);
    padding: 40px 25px;
    text-align: center;
}

.appointments-empty h2 {
    color: var(--noq-navy);
    font-size: 23px;
    margin-bottom: 8px;
}

.appointments-empty p {
    color: var(--noq-navy);
    font-size: 14px;
    margin-bottom: 20px;
}


/* RESPONSIVE */

@media (max-width: 900px) {

    .appointments-list {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 600px) {

    .appointments-page {
        padding: 16px;
    }

    .appointments-header {
        padding: 20px;
        align-items: flex-start;
    }

    .appointments-header h1 {
        font-size: 23px;
    }

    .appointment-details {
        grid-template-columns: 1fr 1fr;
    }

    .appointment-actions {
        align-items: flex-start;
        flex-direction: column;
    }

    .appointment-action-buttons {
        width: 100%;
    }

}

@media (max-width: 420px) {

    .appointment-details {
        grid-template-columns: 1fr;
    }

    .appointment-action-buttons {
        flex-direction: column;
        align-items: stretch;
    }

    .appointment-action-buttons .noq-button {
        width: 100%;
    }

}

</style>


<main class="appointments-page">

    <div class="appointments-container">

        <!-- HEADER -->

        <section class="appointments-header">

            <div>
                <h1>My Appointments</h1>
                <p>Manage your bookings, payments and queue details.</p>
            </div>

            <a
                href="dashboard.php"
                class="noq-button noq-button-sage noq-button-medium"
            >
                Back to Dashboard
            </a>

        </section>


        <!-- MESSAGES -->

        <?php if ($message !== ''): ?>

            <div class="appointment-message <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- APPOINTMENTS -->

        <?php if (!$appointments): ?>

            <section class="appointments-empty">

                <h2>No Appointments Yet</h2>

                <p>
                    Your booked appointments will appear here.
                    Find a business and book your first service.
                </p>

                <a
                    href="dashboard.php"
                    class="noq-button noq-button-sage noq-button-medium"
                >
                    Find a Service
                </a>

            </section>

        <?php else: ?>

            <section class="appointments-list">

                <?php foreach ($appointments as $appointment): ?>

                    <?= $renderAppointmentCard($appointment) ?>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

    </div>

</main>

</body>
</html>

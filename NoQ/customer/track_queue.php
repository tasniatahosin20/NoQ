
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();

$customerId = (int) $_SESSION['customer_id'];
$entryId = (int) ($_GET['entry_id'] ?? 0);

if ($entryId <= 0) {
    header("Location: my_queue.php");
    exit;
}

// ==========================================
// 1. CSRF TOKEN
// ==========================================

if (empty($_SESSION['track_queue_csrf'])) {
    $_SESSION['track_queue_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$successMessage = '';


// ==========================================
// 2. HELPER FUNCTIONS
// ==========================================

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function getEffectiveQueueDate($entry): string
{
    if (!empty($entry['slot_date'])) {
        return date('Y-m-d', strtotime($entry['slot_date']));
    }

    if (!empty($entry['queue_date'])) {
        return date('Y-m-d', strtotime($entry['queue_date']));
    }

    return date('Y-m-d', strtotime($entry['joined_at']));
}

function isQueueExpired($entry): bool
{
    $activeStatuses = ['WAITING', 'CALLED', 'SERVING'];

    $effectiveDate = getEffectiveQueueDate($entry);

    return (
        $effectiveDate < date('Y-m-d')
        && in_array($entry['entry_status'], $activeStatuses, true)
    );
}


// ==========================================
// 3. HANDLE CUSTOMER ACTIONS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['track_queue_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    try {

        $conn->beginTransaction();

        $sql = "SELECT
                    qe.entry_id,
                    qe.appointment_id,
                    qe.entry_status,
                    qe.joined_at,
                    q.queue_date,
                    ts.slot_date,
                    a.appointment_status

                FROM queue_entry qe

                LEFT JOIN appointment a
                    ON a.appointment_id = qe.appointment_id

                LEFT JOIN time_slot ts
                    ON ts.slot_id = a.slot_id

                LEFT JOIN queue q
                    ON q.queue_id = qe.queue_id

                WHERE qe.entry_id = ?
                AND qe.customer_id = ?

                FOR UPDATE";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$entryId, $customerId]);

        $entry = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$entry) {
            throw new Exception("Queue entry not found.");
        }

        if (isQueueExpired($entry)) {
            throw new Exception(
                "This queue has expired. Live tracking and cancellation are no longer available."
            );
        }


        // CANCEL QUEUE

        if ($action === 'cancel') {

            if ($entry['entry_status'] !== 'WAITING') {
                throw new Exception(
                    "You can only cancel a queue while it is waiting."
                );
            }

            if ($entry['appointment_id'] !== null) {

                if (!in_array(
                    $entry['appointment_status'],
                    ['BOOKED', 'CONFIRMED'],
                    true
                )) {
                    throw new Exception(
                        "This appointment cannot be cancelled."
                    );
                }

                $sql = "UPDATE appointment
                        SET appointment_status = 'CANCELLED'
                        WHERE appointment_id = ?
                        AND customer_id = ?
                        AND appointment_status IN ('BOOKED', 'CONFIRMED')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $entry['appointment_id'],
                    $customerId
                ]);
            }

            $sql = "UPDATE queue_entry
                    SET entry_status = 'CANCELLED',
                        cancelled_at = NOW()
                    WHERE entry_id = ?
                    AND customer_id = ?
                    AND entry_status = 'WAITING'";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $entryId,
                $customerId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    "Queue cancellation could not be completed."
                );
            }

            $successMessage = "Your queue has been cancelled.";
        }


        // REQUEST REFUND

        elseif ($action === 'request_refund') {

            if ($entry['entry_status'] !== 'CANCELLED') {
                throw new Exception(
                    "Only cancelled queues are eligible for a refund request."
                );
            }

            $sql = "SELECT
                        p.payment_id,
                        p.amount,
                        p.payment_status

                    FROM payment p

                    WHERE p.customer_id = ?
                    AND p.payment_status = 'PAID'

                    AND (
                        p.entry_id = ?
                        OR (
                            p.appointment_id = ?
                            AND p.entry_id IS NULL
                        )
                    )

                    ORDER BY p.payment_id DESC
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $customerId,
                $entryId,
                $entry['appointment_id']
            ]);

            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                throw new Exception(
                    "No eligible paid payment was found."
                );
            }

            $sql = "SELECT refund_id
                    FROM refund
                    WHERE payment_id = ?
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$payment['payment_id']]);

            if ($stmt->fetch()) {
                throw new Exception(
                    "A refund request already exists."
                );
            }

            $sql = "INSERT INTO refund (
                        payment_id,
                        refund_amount,
                        refund_reason,
                        refund_status,
                        requested_at,
                        processed_at
                    )
                    VALUES (
                        ?,
                        ?,
                        'Customer requested refund',
                        'REQUESTED',
                        NOW(),
                        NULL
                    )";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $payment['payment_id'],
                $payment['amount']
            ]);

            $successMessage =
                "Your refund request has been submitted.";
        }

        else {
            throw new Exception("Invalid action.");
        }

        $conn->commit();

        $_SESSION['track_queue_csrf'] =
            bin2hex(random_bytes(32));

        $_SESSION['track_queue_message'] = $successMessage;

        header(
            "Location: track_queue.php?entry_id=" . $entryId
        );

        exit;

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $errorMessage = $e->getMessage();
    }
}


// ==========================================
// 4. SESSION MESSAGES
// ==========================================

if (isset($_SESSION['track_queue_message'])) {

    $successMessage = $_SESSION['track_queue_message'];

    unset($_SESSION['track_queue_message']);
}


// ==========================================
// 5. GET QUEUE AND PAYMENT INFORMATION
// ==========================================

$sql = "SELECT

            qe.entry_id,
            qe.serial_number,
            qe.entry_status,
            qe.queue_id,
            qe.appointment_id,
            qe.joined_at,

            q.queue_date,

            COALESCE(
                c.name,
                qe.guest_name,
                'Guest'
            ) AS customer_name,

            s.service_name,
            b.business_name,

            ts.slot_date,
            ts.start_time,
            ts.end_time,

            a.appointment_status,

            (
                SELECT p.payment_id
                FROM payment p
                WHERE p.customer_id = qe.customer_id
                AND (
                    p.entry_id = qe.entry_id
                    OR (
                        qe.appointment_id IS NOT NULL
                        AND p.appointment_id = qe.appointment_id
                        AND p.entry_id IS NULL
                    )
                )
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_id,

            (
                SELECT p.payment_status
                FROM payment p
                WHERE p.customer_id = qe.customer_id
                AND (
                    p.entry_id = qe.entry_id
                    OR (
                        qe.appointment_id IS NOT NULL
                        AND p.appointment_id = qe.appointment_id
                        AND p.entry_id IS NULL
                    )
                )
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_status,

            (
                SELECT r.refund_status
                FROM refund r
                INNER JOIN payment p
                    ON p.payment_id = r.payment_id
                WHERE p.customer_id = qe.customer_id
                AND (
                    p.entry_id = qe.entry_id
                    OR (
                        qe.appointment_id IS NOT NULL
                        AND p.appointment_id = qe.appointment_id
                        AND p.entry_id IS NULL
                    )
                )
                ORDER BY r.refund_id DESC
                LIMIT 1
            ) AS refund_status

        FROM queue_entry qe

        LEFT JOIN customer c
            ON qe.customer_id = c.customer_id

        LEFT JOIN service s
            ON qe.service_id = s.service_id

        LEFT JOIN business b
            ON s.business_id = b.business_id

        LEFT JOIN appointment a
            ON qe.appointment_id = a.appointment_id

        LEFT JOIN time_slot ts
            ON a.slot_id = ts.slot_id

        LEFT JOIN queue q
            ON qe.queue_id = q.queue_id

        WHERE qe.entry_id = ?
        AND qe.customer_id = ?

        LIMIT 1";

$stmt = $conn->prepare($sql);

$stmt->execute([
    $entryId,
    $customerId
]);

$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header("Location: my_queue.php");
    exit;
}


// ==========================================
// 6. QUEUE EXPIRY
// ==========================================

$isExpired = isQueueExpired($customer);

$effectiveDate = getEffectiveQueueDate($customer);


// ==========================================
// 7. CUSTOMERS AHEAD
// ==========================================

$ahead = 0;

if (
    !$isExpired &&
    $customer['entry_status'] === 'WAITING'
) {

    $sql = "SELECT COUNT(*)
            FROM queue_entry
            WHERE queue_id = ?
            AND entry_status = 'WAITING'
            AND (
                queue_position < ?
                OR (
                    queue_position = ?
                    AND entry_id < ?
                )
            )";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $customer['queue_id'],
        $customer['serial_number'],
        $customer['serial_number'],
        $customer['entry_id']
    ]);

    $ahead = (int)$stmt->fetchColumn();
}


// ==========================================
// 8. LOAD DESIGN SYSTEM
// ==========================================

$pageTitle = 'Track Your Queue - NoQ';

require_once __DIR__ . '/../includes/header.php';


// ==========================================
// 9. STATUS PRESENTATION
// ==========================================

$status = $customer['entry_status'];

$statusTitle = 'Queue Status';
$statusDescription = '';
$statusClass = 'active';

if ($isExpired) {

    $statusTitle = 'Queue Expired';
    $statusDescription = 'This queue has expired. Live tracking and cancellation are no longer available.';
    $statusClass = 'warning';

} elseif ($status === 'WAITING') {

    $statusTitle = 'Please wait for your turn';
    $statusDescription = 'Your queue entry is active.';
    $statusClass = 'active';

} elseif ($status === 'CALLED') {

    $statusTitle = 'Your turn has been called!';
    $statusDescription = 'Please proceed to the service counter.';
    $statusClass = 'warning';

} elseif ($status === 'SERVING') {

    $statusTitle = 'Your service is in progress';
    $statusDescription = 'The business is currently serving you.';
    $statusClass = 'active';

} elseif ($status === 'COMPLETED') {

    $statusTitle = 'Service Completed';
    $statusDescription = 'Thank you for using NoQ!';
    $statusClass = 'finished';

} elseif ($status === 'CANCELLED') {

    $statusTitle = 'Queue Cancelled';
    $statusDescription = 'Your queue entry has been cancelled.';
    $statusClass = 'warning';

} elseif ($status === 'MISSED') {

    $statusTitle = 'Your turn was missed';
    $statusDescription = 'Please contact the business if you need assistance.';
    $statusClass = 'warning';

} elseif ($status === 'NO_SHOW') {

    $statusTitle = 'You were marked as a no-show';
    $statusDescription = 'Contact the business for further assistance.';
    $statusClass = 'warning';
}

?>

<style>

/* =========================================
   NOQ - QUEUE TRACKING
   ========================================= */

.track-page {
    min-height: calc(100vh - 20px);
    background: var(--noq-cream);
    padding: 20px 28px 28px;
}

.track-container {
    width: 100%;
    max-width: 1250px;
    margin: 0 auto;
}

/* HEADING */

.track-heading {
    text-align: center;
    margin-bottom: 18px;
}

.track-heading h1 {
    color: var(--noq-navy);
    font-size: 30px;
    margin-bottom: 4px;
}

.track-heading p {
    color: var(--noq-navy);
    opacity: .75;
    font-size: 14px;
}

/* MAIN CARD */

.track-main-card {
    background: var(--noq-navy);
    color: var(--noq-cream);
    padding: 23px;
    border-radius: var(--noq-radius);
    box-shadow: var(--noq-shadow);
}

.track-main-card h2,
.track-main-card h3,
.track-main-card p,
.track-main-card span,
.track-main-card strong {
    color: var(--noq-cream);
}

/* MESSAGES */

.track-message {
    padding: 11px 15px;
    border-radius: 8px;
    margin-bottom: 14px;
    font-size: 13px;
    animation: trackFade .3s ease;
}

.track-message.success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.track-message.error {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

/* STATUS - TOP */

.track-status-area {
    padding: 15px 20px;
    background: rgba(250, 237, 219, .10);
    border-radius: 10px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.track-status-content h2 {
    font-size: 21px;
    margin-bottom: 3px;
}

.track-status-content p {
    font-size: 13px;
    opacity: .9;
}

.track-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 17px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}

.track-status.active {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.track-status.warning {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.track-status.finished {
    background: var(--noq-cream);
    color: var(--noq-navy);
}

/* BOOKING INFORMATION */

.track-identity {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 15px;
}

.track-info {
    min-width: 0;
    background: rgba(250, 237, 219, .10);
    padding: 13px 16px;
    border-radius: 9px;
}

.track-info span {
    display: block;
    font-size: 12px;
    opacity: .8;
    margin-bottom: 4px;
}

.track-info strong {
    display: block;
    font-size: 15px;
    overflow-wrap: anywhere;
}

/* APPOINTMENT */

.track-appointment {
    padding: 14px 18px;
    background: rgba(250, 237, 219, .10);
    border-radius: 10px;
    margin-bottom: 15px;
}

.track-appointment h3 {
    font-size: 16px;
    margin-bottom: 10px;
}

.track-appointment-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.track-appointment-item {
    background: rgba(250, 237, 219, .07);
    padding: 10px 13px;
    border-radius: 8px;
}

.track-appointment-item span {
    display: block;
    font-size: 11px;
    opacity: .8;
    margin-bottom: 3px;
}

.track-appointment-item strong {
    font-size: 14px;
}

/* QUEUE METRICS */

.track-metrics {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 14px;
    margin-bottom: 15px;
}

.track-metric {
    background: rgba(250, 237, 219, .13);
    border: 1px solid rgba(250, 237, 219, .2);
    border-radius: 11px;
    min-height: 145px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 16px;
}

.track-metric span {
    font-size: 13px;
    opacity: .9;
    margin-bottom: 5px;
}

.track-metric strong {
    font-size: 55px;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.track-metric.ahead strong {
    font-size: 48px;
}

/* REFUND */

.track-refund {
    padding: 15px 17px;
    background: rgba(250, 237, 219, .10);
    border-radius: 10px;
    margin-bottom: 15px;
}

.track-refund h3 {
    font-size: 16px;
    margin-bottom: 7px;
}

.track-refund p {
    font-size: 13px;
    margin-bottom: 9px;
}

/* ACTIONS */

.track-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 15px;
    border-top: 1px solid rgba(250, 237, 219, .22);
    margin-top: 15px;
}

.track-actions form {
    margin: 0;
}

.track-actions .noq-btn {
    margin: 0;
    min-width: 155px;
    min-height: 43px;
    font-size: 13px;
    color: var(--noq-cream);
}

.track-actions .noq-btn-primary {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.track-actions .noq-btn-secondary {
    background: transparent;
    border: 2px solid var(--noq-sage);
    color: var(--noq-cream);
}

.track-actions .noq-btn-danger {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

/* LOADING */

.track-loading {
    opacity: .65;
    pointer-events: none;
}

.track-actions button:disabled {
    cursor: wait;
}

/* ANIMATION */

@keyframes trackFade {
    from {
        opacity: 0;
        transform: translateY(5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media (max-width: 850px) {

    .track-container {
        max-width: 100%;
    }

    .track-metric {
        min-height: 125px;
    }

}

@media (max-width: 600px) {

    .track-page {
        padding: 16px 12px;
    }

    .track-main-card {
        padding: 15px;
    }

    .track-heading h1 {
        font-size: 25px;
    }

    .track-status-area {
        align-items: flex-start;
        flex-direction: column-reverse;
        gap: 10px;
    }

    .track-identity {
        grid-template-columns: 1fr;
        gap: 9px;
    }

    .track-metrics {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .track-metric {
        min-height: 115px;
        padding: 10px;
    }

    .track-metric strong {
        font-size: 39px;
    }

    .track-metric.ahead strong {
        font-size: 37px;
    }

    .track-appointment-details {
        grid-template-columns: 1fr;
    }

    .track-actions {
        display: grid;
        grid-template-columns: 1fr;
    }

    .track-actions .noq-btn,
    .track-actions form,
    .track-actions form button {
        width: 100%;
    }

}

</style>


<main class="track-page">

<div class="track-container">

    <!-- PAGE HEADING -->

    <header class="track-heading">
        <h1>Track Your Queue</h1>
        <p>View your queue status and manage your service.</p>
    </header>


    <!-- MAIN CARD -->

    <section class="track-main-card">

        <!-- MESSAGES -->

        <?php if ($errorMessage !== ''): ?>
            <div class="track-message error">
                <?= h($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="track-message success">
                <?= h($successMessage) ?>
            </div>
        <?php endif; ?>


        <!-- 1. QUEUE STATUS AT TOP -->

        <div class="track-status-area">

            <div class="track-status-content">

                <h2><?= h($statusTitle) ?></h2>

                <p><?= h($statusDescription) ?></p>

            </div>

            <span class="track-status <?= h($statusClass) ?>">

                <?= $isExpired ? 'EXPIRED' : h($status) ?>

            </span>

        </div>


        <!-- 2. BOOKING INFORMATION -->

        <div class="track-identity">

            <div class="track-info">

                <span>Booking Name</span>

                <strong>
                    <?= h($customer['customer_name']) ?>
                </strong>

            </div>

            <div class="track-info">

                <span>Business</span>

                <strong>
                    <?= h($customer['business_name'] ?? 'N/A') ?>
                </strong>

            </div>

            <div class="track-info">

                <span>Service</span>

                <strong>
                    <?= h($customer['service_name'] ?? 'N/A') ?>
                </strong>

            </div>

        </div>


        <!-- 3. APPOINTMENT DETAILS -->

        <?php if (
            $customer['appointment_id'] !== null &&
            $customer['slot_date'] !== null
        ): ?>

            <div class="track-appointment">

                <h3>Appointment Details</h3>

                <div class="track-appointment-details">

                    <div class="track-appointment-item">

                        <span>Appointment Date</span>

                        <strong>
                            <?= h(date(
                                'd M Y',
                                strtotime($customer['slot_date'])
                            )) ?>
                        </strong>

                    </div>

                    <div class="track-appointment-item">

                        <span>Appointment Time</span>

                        <strong>
                            <?= h(date(
                                'h:i A',
                                strtotime($customer['start_time'])
                            )) ?>

                            –

                            <?= h(date(
                                'h:i A',
                                strtotime($customer['end_time'])
                            )) ?>
                        </strong>

                    </div>

                </div>

            </div>

        <?php endif; ?>


        <!-- 4. QUEUE SERIAL AND CUSTOMERS AHEAD -->

        <div class="track-metrics">

            <div class="track-metric">

                <span>Your Queue Serial Number</span>

                <strong>
                    #<?= h($customer['serial_number']) ?>
                </strong>

            </div>


            <?php if (
                !$isExpired &&
                $customer['entry_status'] === 'WAITING'
            ): ?>

                <div class="track-metric ahead">

                    <span>Customers Ahead of You</span>

                    <strong><?= h($ahead) ?></strong>

                </div>

            <?php else: ?>

                <div class="track-metric ahead">

                    <span>Queue Information</span>

                    <strong style="font-size:22px;">
                        <?= $isExpired ? 'Expired' : h($status) ?>
                    </strong>

                </div>

            <?php endif; ?>

        </div>


        <!-- 5. REFUND INFORMATION -->

        <?php if ($customer['entry_status'] === 'CANCELLED'): ?>

            <div class="track-refund">

                <h3>Payment and Refund Information</h3>

                <?php if (
                    $customer['payment_status'] === 'PAID' &&
                    empty($customer['refund_status'])
                ): ?>

                    <p>
                        Your payment was completed.
                        You may submit a refund request.
                    </p>

                    <form method="POST" class="track-action-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['track_queue_csrf']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="request_refund"
                        >

                        <button
                            type="submit"
                            class="noq-btn noq-btn-danger"
                            data-loading-text="Submitting..."
                            onclick="return confirm('Submit a refund request?');"
                        >
                            Request Refund
                        </button>

                    </form>

                <?php elseif (
                    $customer['refund_status'] === 'REQUESTED'
                ): ?>

                    <p>
                        Your refund request is awaiting admin review.
                    </p>

                <?php elseif (
                    $customer['refund_status'] === 'APPROVED'
                ): ?>

                    <p>
                        Your refund request has been approved
                        and is awaiting processing.
                    </p>

                <?php elseif (
                    $customer['refund_status'] === 'PROCESSED'
                ): ?>

                    <p>Your refund has been processed.</p>

                <?php elseif (
                    $customer['refund_status'] === 'REJECTED'
                ): ?>

                    <p>
                        Your refund request was rejected.
                        Please contact the business or administrator.
                    </p>

                <?php elseif (
                    $customer['payment_status'] === 'REFUNDED'
                ): ?>

                    <p>Your payment has been refunded.</p>

                <?php elseif (
                    $customer['payment_status'] === 'PENDING'
                ): ?>

                    <p>Your payment is still pending.</p>

                <?php else: ?>

                    <p>
                        No eligible refund is currently available.
                    </p>

                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- 6. ACTION BUTTONS -->

        <div class="track-actions">

            <?php if (
                !$isExpired &&
                $customer['entry_status'] === 'WAITING'
            ): ?>

                <form method="POST" class="track-action-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['track_queue_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="cancel"
                    >

                    <button
                        type="submit"
                        class="noq-btn noq-btn-danger"
                        data-loading-text="Cancelling..."
                        onclick="return confirm('Are you sure you want to cancel your queue?');"
                    >
                        Cancel Queue
                    </button>

                </form>

            <?php endif; ?>


            <a
                href="my_queue.php"
                class="noq-btn noq-btn-primary"
            >
                My Queue History
            </a>


            <a
                href="my_appointments.php"
                class="noq-btn noq-btn-secondary"
            >
                My Appointments
            </a>


            <a
                href="dashboard.php"
                class="noq-btn noq-btn-secondary"
            >
                Dashboard
            </a>

        </div>

    </section>

</div>

</main>


<script>

// Loading feedback for form submissions

document.querySelectorAll('.track-action-form').forEach(function(form) {

    form.addEventListener('submit', function() {

        const button = form.querySelector('button[type="submit"]');

        if (!button) return;

        button.disabled = true;
        button.classList.add('track-loading');

        button.textContent =
            button.dataset.loadingText || 'Processing...';

    });

});

</script>

</body>
</html>

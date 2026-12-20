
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
$paymentId = (int) ($_GET['id'] ?? $_POST['payment_id'] ?? 0);

if ($paymentId <= 0) {
    http_response_code(400);
    exit('Invalid payment.');
}

if (empty($_SESSION['customer_payment_csrf'])) {
    $_SESSION['customer_payment_csrf'] = bin2hex(random_bytes(32));
}

$message = '';


// ======================================
// 1. PROCESS PAYMENT
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $gatewayId = (int) ($_POST['gateway_id'] ?? 0);
    $result = $_POST['simulated_result'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['customer_payment_csrf'], $token)
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } elseif (!in_array($result, ['success', 'failure'], true)) {

        $message = 'Please select a payment result using one of the payment buttons.';

    } elseif ($gatewayId <= 0) {

        $message = 'Please select an available payment method.';

    } else {

        try {

            $conn->beginTransaction();

            // Lock payment.

            $stmt = $conn->prepare("
                SELECT payment_id, customer_id, business_id,
                       appointment_id, entry_id, payment_status
                FROM payment
                WHERE payment_id = ?
                AND customer_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$paymentId, $customerId]);

            $paymentRecord = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$paymentRecord) {
                throw new Exception('Payment not found.');
            }

            if (!in_array(
                $paymentRecord['payment_status'],
                ['PENDING', 'FAILED'],
                true
            )) {
                throw new Exception(
                    'This payment has already been processed.'
                );
            }

            $appointmentId = (int) (
                $paymentRecord['appointment_id'] ?? 0
            );

            $entryId = (int) (
                $paymentRecord['entry_id'] ?? 0
            );

            if (
                ($appointmentId > 0 && $entryId > 0) ||
                ($appointmentId <= 0 && $entryId <= 0)
            ) {
                throw new Exception(
                    'The payment is not linked to a valid booking or queue entry.'
                );
            }

            // Validate gateway.

            $stmt = $conn->prepare("
                SELECT gateway_id
                FROM payment_gateway
                WHERE gateway_id = ?
                AND gateway_status = 'ACTIVE'
            ");

            $stmt->execute([$gatewayId]);

            if (!$stmt->fetchColumn()) {
                throw new Exception(
                    'Please select an available payment method.'
                );
            }


            // ======================================
            // SIMULATED PAYMENT FAILURE
            // ======================================

            if ($result === 'failure') {

                $reference = 'DEMO-' .
                    strtoupper(bin2hex(random_bytes(5)));

                $stmt = $conn->prepare("
                    UPDATE payment
                    SET gateway_id = ?,
                        payment_method = 'ONLINE',
                        payment_status = 'FAILED',
                        transaction_reference = ?,
                        paid_at = NULL
                    WHERE payment_id = ?
                    AND customer_id = ?
                ");

                $stmt->execute([
                    $gatewayId,
                    $reference,
                    $paymentId,
                    $customerId
                ]);

                $conn->commit();

                $_SESSION['customer_payment_csrf'] =
                    bin2hex(random_bytes(32));

                header(
                    'Location: payment.php?id=' .
                    $paymentId . '&failed=1'
                );

                exit;
            }


            // ======================================
            // APPOINTMENT PAYMENT
            // ======================================

            if ($appointmentId > 0) {

                $stmt = $conn->prepare("
                    SELECT
                        a.appointment_id,
                        a.customer_id,
                        a.service_id,
                        a.slot_id,
                        a.appointment_status,
                        s.business_id,
                        ts.slot_date

                    FROM appointment a

                    INNER JOIN service s
                        ON s.service_id = a.service_id

                    INNER JOIN time_slot ts
                        ON ts.slot_id = a.slot_id

                    WHERE a.appointment_id = ?
                    AND a.customer_id = ?
                    AND s.business_id = ?

                    FOR UPDATE
                ");

                $stmt->execute([
                    $appointmentId,
                    $customerId,
                    $paymentRecord['business_id']
                ]);

                $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$appointment) {
                    throw new Exception(
                        'Associated appointment not found.'
                    );
                }

                if (!in_array(
                    $appointment['appointment_status'],
                    ['BOOKED', 'CONFIRMED'],
                    true
                )) {
                    throw new Exception(
                        'This appointment cannot be confirmed.'
                    );
                }


                // Find daily queue.

                $stmt = $conn->prepare("
                    SELECT queue_id, queue_status
                    FROM queue
                    WHERE business_id = ?
                    AND service_id = ?
                    AND queue_date = ?
                    AND queue_type = 'SEPARATE'
                    ORDER BY queue_id DESC
                    LIMIT 1
                    FOR UPDATE
                ");

                $stmt->execute([
                    $appointment['business_id'],
                    $appointment['service_id'],
                    $appointment['slot_date']
                ]);

                $queue = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$queue) {
                    throw new Exception(
                        'Daily service queue not found. Please contact the business.'
                    );
                }

                if ($queue['queue_status'] !== 'OPEN') {
                    throw new Exception(
                        'The queue for this appointment is not open yet. Please contact the business.'
                    );
                }


                // Prevent duplicate queue entry.

                $stmt = $conn->prepare("
                    SELECT entry_id
                    FROM queue_entry
                    WHERE appointment_id = ?
                    LIMIT 1
                    FOR UPDATE
                ");

                $stmt->execute([$appointmentId]);

                $existingEntryId = (int) (
                    $stmt->fetchColumn() ?: 0
                );

                if ($existingEntryId <= 0) {

                    $stmt = $conn->prepare("
                        SELECT COALESCE(MAX(serial_number), 0) + 1
                        FROM queue_entry
                        WHERE queue_id = ?
                    ");

                    $stmt->execute([
                        (int) $queue['queue_id']
                    ]);

                    $serialNumber = (int) $stmt->fetchColumn();

                    $stmt = $conn->prepare("
                        SELECT COUNT(*)
                        FROM queue_entry
                        WHERE queue_id = ?
                        AND entry_status IN (
                            'WAITING',
                            'CALLED',
                            'SERVING'
                        )
                    ");

                    $stmt->execute([
                        (int) $queue['queue_id']
                    ]);

                    $queuePosition =
                        (int) $stmt->fetchColumn() + 1;

                    $stmt = $conn->prepare("
                        INSERT INTO queue_entry
                        (
                            queue_id,
                            customer_id,
                            service_id,
                            appointment_id,
                            slot_id,
                            serial_number,
                            queue_position,
                            entry_type,
                            entry_status
                        )
                        VALUES (
                            ?, ?, ?, ?, ?, ?, ?,
                            'APPOINTMENT',
                            'WAITING'
                        )
                    ");

                    $stmt->execute([
                        (int) $queue['queue_id'],
                        $customerId,
                        (int) $appointment['service_id'],
                        $appointmentId,
                        (int) $appointment['slot_id'],
                        $serialNumber,
                        $queuePosition
                    ]);
                }


                // Confirm appointment.

                $stmt = $conn->prepare("
                    UPDATE appointment
                    SET appointment_status = 'CONFIRMED'
                    WHERE appointment_id = ?
                    AND customer_id = ?
                ");

                $stmt->execute([
                    $appointmentId,
                    $customerId
                ]);

            } else {


                // ======================================
                // TODAY'S QUEUE PAYMENT
                // ======================================

                $stmt = $conn->prepare("
                    SELECT
                        qe.entry_id,
                        qe.entry_status,
                        qe.service_id,
                        s.business_id

                    FROM queue_entry qe

                    INNER JOIN service s
                        ON s.service_id = qe.service_id

                    WHERE qe.entry_id = ?
                    AND qe.customer_id = ?
                    AND s.business_id = ?

                    FOR UPDATE
                ");

                $stmt->execute([
                    $entryId,
                    $customerId,
                    $paymentRecord['business_id']
                ]);

                $queueEntry = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$queueEntry) {
                    throw new Exception(
                        'Associated queue entry not found.'
                    );
                }

                if (!in_array(
                    $queueEntry['entry_status'],
                    ['WAITING', 'CALLED', 'SERVING'],
                    true
                )) {
                    throw new Exception(
                        'This queue entry can no longer be paid.'
                    );
                }
            }


            // ======================================
            // COMPLETE PAYMENT
            // ======================================

            $reference = 'DEMO-' .
                strtoupper(bin2hex(random_bytes(5)));

            $stmt = $conn->prepare("
                UPDATE payment
                SET gateway_id = ?,
                    payment_method = 'ONLINE',
                    payment_status = 'PAID',
                    transaction_reference = ?,
                    paid_at = NOW()
                WHERE payment_id = ?
                AND customer_id = ?
            ");

            $stmt->execute([
                $gatewayId,
                $reference,
                $paymentId,
                $customerId
            ]);

            $conn->commit();

            $_SESSION['customer_payment_csrf'] =
                bin2hex(random_bytes(32));

            header(
                'Location: payment_success.php?id=' .
                $paymentId
            );

            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e->getMessage();
        }
    }
}


// ======================================
// 2. GET PAYMENT DETAILS
// ======================================

$sql = "
    SELECT
        p.payment_id,
        p.amount,
        p.payment_status,
        p.payment_method,
        p.appointment_id,
        p.entry_id,
        s.service_name,
        b.business_name

    FROM payment p

    INNER JOIN business b
        ON b.business_id = p.business_id

    LEFT JOIN appointment a
        ON a.appointment_id = p.appointment_id

    LEFT JOIN queue_entry qe
        ON qe.entry_id = p.entry_id

    LEFT JOIN service s
        ON s.service_id = COALESCE(
            a.service_id,
            qe.service_id
        )

    WHERE p.payment_id = ?
    AND p.customer_id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->execute([$paymentId, $customerId]);

$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    http_response_code(404);
    exit('Payment not found.');
}


// ======================================
// 3. GET ACTIVE PAYMENT GATEWAYS
// ======================================

$gateways = $conn->query("
    SELECT gateway_id, gateway_name, gateway_type
    FROM payment_gateway
    WHERE gateway_status = 'ACTIVE'
    ORDER BY gateway_name
")->fetchAll(PDO::FETCH_ASSOC);


// ======================================
// HELPER
// ======================================

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Payment Checkout - NoQ</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
      rel="stylesheet">

<style>

/* ======================================
   NOQ DESIGN SYSTEM
====================================== */

:root {
    --noq-navy: #0C4461;
    --noq-sage: #7D9F81;
    --noq-cream: #FAEDDB;
    --noq-orange: #FC8118;
    --noq-white: #FFFFFF;

    --noq-radius: 13px;
    --noq-shadow: 0 5px 18px rgba(12, 68, 97, .10);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Poppins', Arial, sans-serif;
    background: var(--noq-cream);
    color: var(--noq-navy);
}

.payment-page {
    min-height: 100vh;
    padding: 35px 20px;
}

.payment-container {
    width: 100%;
    max-width: 850px;
    margin: 0 auto;
}

/* HEADER */

.payment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.payment-header h1 {
    font-size: 29px;
    font-weight: 700;
    margin: 0 0 5px;
    color: var(--noq-navy);
}

.payment-header p {
    font-size: 14px;
    color: var(--noq-navy);
    opacity: .75;
    margin: 0;
}

/* BUTTONS */

.payment-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 45px;
    padding: 11px 20px;
    border-radius: 8px;
    border: 2px solid var(--noq-sage);
    background: var(--noq-navy);
    color: var(--noq-cream);
    text-decoration: none;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.payment-button:hover {
    background: var(--noq-sage);
    border-color: var(--noq-sage);
    color: var(--noq-cream);
}

.payment-button:disabled {
    opacity: .65;
    cursor: wait;
}

.payment-button-primary {
    width: 100%;
    background: var(--noq-sage);
    border-color: var(--noq-sage);
    color: var(--noq-cream);
}

.payment-button-primary:hover {
    background: var(--noq-navy);
    border-color: var(--noq-navy);
}

.payment-button-danger {
    width: 100%;
    background: transparent;
    border-color: var(--noq-orange);
    color: var(--noq-cream);
}

.payment-button-danger:hover {
    background: var(--noq-orange);
    border-color: var(--noq-orange);
    color: var(--noq-navy);
}

/* MAIN CARD */

.payment-card {
    background: var(--noq-navy);
    color: var(--noq-cream);
    border-radius: var(--noq-radius);
    padding: 30px;
    box-shadow: var(--noq-shadow);
}

.payment-card h2 {
    color: var(--noq-cream);
    font-size: 20px;
    margin: 0 0 20px;
}

/* PAYMENT SUMMARY */

.payment-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
}

.payment-summary-row {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    gap: 10px;
    min-width: 0;
    min-height: 85px;
    padding: 14px;
    background: rgba(250, 237, 219, .09);
    border: 1px solid rgba(250, 237, 219, .16);
    border-radius: 9px;
}

.payment-summary-row > span {
    color: var(--noq-cream);
    font-size: 12px;
    opacity: .85;
}

.payment-summary-row strong {
    color: var(--noq-cream);
    font-size: 14px;
    text-align: left;
    overflow-wrap: anywhere;
}

/* AMOUNT */

.payment-amount {
    margin: 20px 0;
    padding: 22px;
    background: var(--noq-sage);
    border-radius: 10px;
    text-align: center;
}

.payment-amount span {
    display: block;
    color: var(--noq-cream);
    font-size: 13px;
    margin-bottom: 5px;
}

.payment-amount strong {
    display: block;
    color: var(--noq-cream);
    font-size: 36px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}

/* STATUS */

.payment-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 7px 15px;
    border-radius: 30px;
    background: var(--noq-sage);
    color: var(--noq-cream);
    font-size: 12px;
    font-weight: 700;
}

.payment-status.paid {
    background: var(--noq-sage);
}

.payment-status.failed {
    background: var(--noq-orange);
    color: var(--noq-navy);
}

/* PAYMENT METHOD */

.payment-method-section {
    margin-top: 25px;
}

.payment-method-section h3 {
    color: var(--noq-cream);
    font-size: 17px;
    margin: 0 0 7px;
}

.payment-method-section > p {
    color: var(--noq-cream);
    opacity: .8;
    font-size: 12px;
    margin: 0 0 15px;
}

.payment-select {
    width: 100%;
    min-height: 49px;
    padding: 12px 15px;
    border: 2px solid var(--noq-orange);
    border-radius: 8px;
    background: var(--noq-cream);
    color: var(--noq-navy);
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    outline: none;
}

.payment-select:focus {
    border-color: var(--noq-sage);
}

/* DEMO NOTICE */

.payment-notice {
    padding: 15px 17px;
    margin: 20px 0;
    border-left: 4px solid var(--noq-orange);
    border-radius: 7px;
    background: rgba(250, 237, 219, .09);
    color: var(--noq-cream);
    font-size: 12px;
    line-height: 1.7;
}

/* ALERTS */

.payment-alert {
    padding: 14px 16px;
    border-radius: 8px;
    margin: 15px 0;
    font-size: 13px;
    font-weight: 500;
}

.payment-error {
    background: var(--noq-orange);
    color: var(--noq-navy);
}

.payment-success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

/* ACTIONS */

.payment-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 16px;
}

.payment-footer {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.payment-footer a {
    color: var(--noq-navy);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.payment-footer a:hover {
    color: var(--noq-sage);
    text-decoration: underline;
}

/* COMPLETED PAYMENT */

.payment-completed {
    text-align: center;
    padding: 25px 15px;
}

.payment-completed h3 {
    font-size: 23px;
    color: var(--noq-cream);
    margin: 15px 0 7px;
}

.payment-completed p {
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .85;
}

.payment-check {
    width: 65px;
    height: 65px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--noq-sage);
    color: var(--noq-cream);
    border-radius: 50%;
    font-size: 34px;
    font-weight: 700;
    animation: paymentReveal .3s ease;
}

/* ANIMATION */

@keyframes paymentReveal {
    from {
        opacity: 0;
        transform: scale(.85);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* RESPONSIVE */

@media(max-width: 650px) {
    .payment-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {
    .payment-page {
        padding: 20px 13px;
    }

    .payment-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .payment-header h1 {
        font-size: 24px;
    }

    .payment-card {
        padding: 20px 15px;
    }

    .payment-amount strong {
        font-size: 30px;
    }

    .payment-actions {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 380px) {
    .payment-summary {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

<main class="payment-page">

<div class="payment-container">

    <!-- HEADER -->

    <header class="payment-header">

        <div>
            <h1>Complete Your Payment</h1>

            <p>
                Review your booking details and complete your transaction.
            </p>
        </div>

        <a href="payment_history.php"
           class="payment-button">
            Payment History
        </a>

    </header>


    <!-- MAIN PAYMENT CARD -->

    <section class="payment-card">

        <h2>Payment Summary</h2>

        <div class="payment-summary">

            <div class="payment-summary-row">
                <span>Business</span>
                <strong><?= h($payment['business_name']) ?></strong>
            </div>

            <div class="payment-summary-row">
                <span>Service</span>
                <strong>
                    <?= h($payment['service_name'] ?: 'Booking payment') ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Payment ID</span>
                <strong>#<?= (int) $payment['payment_id'] ?></strong>
            </div>

            <div class="payment-summary-row">
                <span>Payment Status</span>
                <strong>
                    <span class="payment-status <?= strtolower(h($payment['payment_status'])) ?>">
                        <?= h($payment['payment_status']) ?>
                    </span>
                </strong>
            </div>

        </div>


        <!-- AMOUNT -->

        <div class="payment-amount">

            <span>Total Amount Due</span>

            <strong>
                ৳<?= number_format((float) $payment['amount'], 2) ?>
            </strong>

        </div>


        <!-- ERROR MESSAGES -->

        <?php if ($message !== ''): ?>

            <div class="payment-alert payment-error">
                <?= h($message) ?>
            </div>

        <?php endif; ?>

        <?php if (($_GET['failed'] ?? '') === '1'): ?>

            <div class="payment-alert payment-error">
                Your simulated payment failed. Please try again.
            </div>

        <?php endif; ?>


        <!-- PENDING OR FAILED PAYMENT -->

        <?php if (in_array(
            $payment['payment_status'],
            ['PENDING', 'FAILED'],
            true
        )): ?>

            <?php if (!$gateways): ?>

                <div class="payment-alert payment-error">
                    No active payment methods are currently available.
                    Please contact the administrator.
                </div>

            <?php else: ?>

                <form method="POST"
                      id="paymentForm"
                      novalidate>

                    <input
                        type="hidden"
                        name="payment_id"
                        value="<?= (int) $paymentId ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['customer_payment_csrf']) ?>"
                    >

                    <!-- IMPORTANT: Hidden result field -->

                    <input
                        type="hidden"
                        name="simulated_result"
                        id="simulated_result"
                        value=""
                    >

                    <div class="payment-method-section">

                        <h3>Select Payment Method</h3>

                        <p>
                            Choose one of the available payment gateways
                            (Simulated transaction).
                        </p>

                        <select
                            class="payment-select"
                            id="gateway_id"
                            name="gateway_id"
                            required
                        >

                            <option value="">
                                Select a payment method
                            </option>

                            <?php foreach ($gateways as $gateway): ?>

                                <option value="<?= (int) $gateway['gateway_id'] ?>">
                                    <?= h($gateway['gateway_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- PAYMENT ACTIONS -->

                    <div class="payment-actions">

                        <button
                            type="submit"
                            data-result="success"
                            class="payment-button payment-button-primary"
                            id="successButton"
                        >
                            Confirm Successful Payment
                        </button>

                        <button
                            type="submit"
                            data-result="failure"
                            class="payment-button payment-button-danger"
                            id="failureButton"
                        >
                            Simulate Failed Payment
                        </button>

                    </div>

                </form>

            <?php endif; ?>


        <!-- PAID PAYMENT -->

        <?php elseif ($payment['payment_status'] === 'PAID'): ?>

            <div class="payment-completed">

                <div class="payment-check">✓</div>

                <h3>Payment Completed!</h3>

                <p>
                    Your payment has been successfully processed.
                </p>

                <a
                    href="payment_success.php?id=<?= (int) $paymentId ?>"
                    class="payment-button payment-button-primary"
                    style="margin-top:15px;"
                >
                    View Payment Result
                </a>

            </div>


        <!-- OTHER PAYMENT STATUS -->

        <?php else: ?>

            <div class="payment-alert payment-error">
                This payment has already been processed.
                Current status:
                <strong><?= h($payment['payment_status']) ?></strong>
            </div>

        <?php endif; ?>

    </section>


    <!-- FOOTER LINKS -->

    <div class="payment-footer">

        <a href="dashboard.php">Back to Dashboard</a>

        <a href="my_appointments.php">My Appointments</a>

    </div>

</div>

</main>


<script>

/* ======================================
   PAYMENT SUBMISSION
====================================== */

const paymentForm = document.getElementById('paymentForm');

if (paymentForm) {

    const resultInput =
        document.getElementById('simulated_result');

    const gateway =
        document.getElementById('gateway_id');

    const successButton =
        document.getElementById('successButton');

    const failureButton =
        document.getElementById('failureButton');

    let isProcessing = false;


    // Capture which payment button was clicked.

    paymentForm.querySelectorAll('[data-result]').forEach(button => {

        button.addEventListener('click', function() {

            resultInput.value = this.dataset.result;

        });

    });


    // Validate and prevent duplicate submissions.

    paymentForm.addEventListener('submit', function(event) {

        if (isProcessing) {
            event.preventDefault();
            return;
        }

        // Also capture the submitter directly.
        if (
            event.submitter &&
            event.submitter.dataset.result
        ) {
            resultInput.value = event.submitter.dataset.result;
        }

        if (!gateway.value) {

            event.preventDefault();
            gateway.focus();

            return;
        }

        if (
            !['success', 'failure'].includes(resultInput.value)
        ) {

            event.preventDefault();
            resultInput.value = '';

            alert('Please choose one of the payment buttons.');

            return;
        }

        isProcessing = true;

        if (successButton) {
            successButton.disabled = true;
        }

        if (failureButton) {
            failureButton.disabled = true;
        }

        if (resultInput.value === 'success') {

            successButton.textContent = 'Processing Payment...';

        } else {

            failureButton.textContent = 'Processing Failed Payment...';

        }

    });

}

</script>

</body>
</html>

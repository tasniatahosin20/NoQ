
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
$paymentId = (int) ($_GET['id'] ?? 0);

if ($paymentId <= 0) {
    http_response_code(400);
    exit('Invalid payment.');
}

$sql = "SELECT p.payment_id, p.amount, p.payment_status, p.payment_method,
               p.transaction_reference, p.paid_at, p.appointment_id, p.entry_id,
               b.business_name, pg.gateway_name,
               a.appointment_status,
               s.service_name,
               COALESCE(qe.entry_id, qea.entry_id) AS queue_entry_id,
               COALESCE(qe.serial_number, qea.serial_number) AS serial_number,
               COALESCE(qe.entry_status, qea.entry_status) AS entry_status
        FROM payment p
        INNER JOIN business b ON b.business_id = p.business_id
        LEFT JOIN payment_gateway pg ON pg.gateway_id = p.gateway_id
        LEFT JOIN appointment a ON a.appointment_id = p.appointment_id
        LEFT JOIN queue_entry qe ON qe.entry_id = p.entry_id
        LEFT JOIN queue_entry qea ON qea.appointment_id = a.appointment_id
        LEFT JOIN service s ON s.service_id = COALESCE(a.service_id, qe.service_id, qea.service_id)
        WHERE p.payment_id = ? AND p.customer_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute([$paymentId, $customerId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    http_response_code(404);
    exit('Payment not found.');
}

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$status = strtoupper($payment['payment_status']);

$statusClass = match ($status) {
    'PAID' => 'paid',
    'FAILED' => 'failed',
    default => 'pending'
};

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Result - NoQ</title>

<style>

/* =====================================
   NOQ DESIGN SYSTEM
===================================== */

:root {
    --noq-navy: #0C4461;
    --noq-sage: #7D9F81;
    --noq-cream: #FAEDDB;
    --noq-orange: #FC8118;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    min-height: 100vh;

    background: var(--noq-cream);
    color: var(--noq-cream);

    font-family: 'Poppins', Arial, sans-serif;
}

/* =====================================
   MAIN PAYMENT CARD
===================================== */

.payment-result-card {
    width: 100%;
    max-width: 850px;

    margin: 20px auto;
    padding: 25px 30px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 13px;

    box-shadow: 0 5px 18px rgba(12, 68, 97, .12);
}

/* =====================================
   HEADING
===================================== */

.payment-result-card h1 {
    margin: 0 0 17px;

    color: var(--noq-cream);

    font-size: 27px;
    font-weight: 800;
}

/* =====================================
   PAYMENT STATUS
===================================== */

.payment-result-status {
    display: inline-block;

    padding: 7px 15px;
    margin-bottom: 12px;

    border-radius: 25px;

    font-size: 12px;
    font-weight: 800;
}

.payment-result-status.paid {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.payment-result-status.pending {
    background: var(--noq-cream);
    color: var(--noq-navy);
}

.payment-result-status.failed {
    background: var(--noq-orange);
    color: var(--noq-navy);
}

/* =====================================
   PAYMENT INFORMATION
===================================== */

.payment-result-row {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 15px;

    padding: 10px 0;

    border-bottom: 1px solid rgba(250, 237, 219, .20);

    font-size: 14px;
}

.payment-result-row span {
    color: var(--noq-cream);
    opacity: .85;
}

.payment-result-row strong {
    color: var(--noq-cream);
    text-align: right;
    font-weight: 700;
    overflow-wrap: anywhere;
    font-variant-numeric: tabular-nums;
}

/* =====================================
   BUTTONS
===================================== */

.payment-result-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;

    margin-top: 15px;
}

.payment-result-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;

    min-height: 43px;

    padding: 10px 17px;

    border: 2px solid var(--noq-sage);
    border-radius: 7px;

    background: var(--noq-sage);
    color: var(--noq-cream);

    text-decoration: none;

    font-family: inherit;
    font-size: 13px;
    font-weight: 700;

    transition: background .2s ease, color .2s ease;
}

.payment-result-button:hover {
    background: var(--noq-orange);
    border-color: var(--noq-orange);
    color: var(--noq-navy);
}

/* =====================================
   RESPONSIVE
===================================== */

@media(max-width: 600px) {

    body {
        padding: 12px;
    }

    .payment-result-card {
        margin: 8px auto;
        padding: 20px 16px;
    }

    .payment-result-card h1 {
        font-size: 23px;
    }

    .payment-result-row {
        font-size: 12px;
        gap: 10px;
    }

    .payment-result-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .payment-result-button {
        width: 100%;
        padding: 10px 8px;
        font-size: 11px;
    }
}

</style>
</head>

<body>

<main class="payment-result-card">

    <h1>Payment Result</h1>

    <span class="payment-result-status <?= $statusClass ?>">
        <?= h($status) ?>
    </span>

    <div class="payment-result-row">
        <span>Business</span>
        <strong><?= h($payment['business_name']) ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Service</span>
        <strong><?= h($payment['service_name'] ?: 'Service payment') ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Payment ID</span>
        <strong>#<?= (int)$payment['payment_id'] ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Amount</span>
        <strong>৳<?= number_format((float)$payment['amount'], 2) ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Payment method</span>
        <strong><?= h($payment['payment_method']) ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Gateway</span>
        <strong><?= h($payment['gateway_name'] ?: 'Not selected') ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Transaction reference</span>
        <strong><?= h($payment['transaction_reference'] ?: 'Not available') ?></strong>
    </div>

    <div class="payment-result-row">
        <span>Paid at</span>
        <strong><?= h($payment['paid_at'] ?: 'Not paid') ?></strong>
    </div>

    <?php if (!empty($payment['appointment_id'])): ?>

        <div class="payment-result-row">
            <span>Appointment status</span>
            <strong><?= h($payment['appointment_status'] ?: 'BOOKED') ?></strong>
        </div>

    <?php endif; ?>

    <?php if (!empty($payment['serial_number'])): ?>

        <div class="payment-result-row">
            <span>Queue serial</span>
            <strong><?= h($payment['serial_number']) ?></strong>
        </div>

        <div class="payment-result-row">
            <span>Queue status</span>
            <strong><?= h($payment['entry_status']) ?></strong>
        </div>

    <?php endif; ?>

    <div class="payment-result-actions">

        <?php if (
            $status === 'PAID' &&
            !empty($payment['queue_entry_id'])
        ): ?>

            <a
                class="payment-result-button"
                href="track_queue.php?entry_id=<?= (int)$payment['queue_entry_id'] ?>"
            >
                Track Queue
            </a>

        <?php elseif (in_array($status, ['FAILED', 'PENDING'], true)): ?>

            <a
                class="payment-result-button"
                href="payment.php?id=<?= (int)$payment['payment_id'] ?>"
            >
                Try Payment Again
            </a>

        <?php endif; ?>

        <a class="payment-result-button" href="payment_history.php">
            Payment History
        </a>

        <a class="payment-result-button" href="my_appointments.php">
            My Appointments
        </a>

        <a class="payment-result-button" href="dashboard.php">
            Dashboard
        </a>

    </div>

</main>

</body>
</html>

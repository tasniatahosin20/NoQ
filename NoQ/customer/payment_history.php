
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


// 1. CSRF TOKEN

if (empty($_SESSION['refund_request_csrf'])) {
    $_SESSION['refund_request_csrf'] = bin2hex(random_bytes(32));
}

$message = '';


// 2. HANDLE REFUND REQUEST

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $paymentId = (int)($_POST['payment_id'] ?? 0);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['refund_request_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    try {

        if ($paymentId <= 0) {
            throw new Exception("Invalid payment.");
        }

        $conn->beginTransaction();

        // Get and lock customer's payment.

        $sql = "SELECT
                    p.payment_id,
                    p.amount,
                    p.payment_status,
                    p.appointment_id,
                    p.entry_id,

                    a.appointment_status,

                    (
                        SELECT qe.entry_status
                        FROM queue_entry qe
                        WHERE qe.entry_id = p.entry_id
                           OR (
                                p.appointment_id IS NOT NULL
                                AND qe.appointment_id = p.appointment_id
                           )
                        ORDER BY qe.entry_id DESC
                        LIMIT 1
                    ) AS queue_status

                FROM payment p

                LEFT JOIN appointment a
                    ON a.appointment_id = p.appointment_id

                WHERE p.payment_id = ?
                AND p.customer_id = ?

                FOR UPDATE";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $paymentId,
            $customerId
        ]);

        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            throw new Exception("Payment not found.");
        }

        if ($payment['payment_status'] !== 'PAID') {
            throw new Exception(
                "Only paid payments can be refunded."
            );
        }

        // Verify cancellation.

        if ($payment['appointment_id'] !== null) {

            $cancelled = (
                $payment['appointment_status'] === 'CANCELLED'
            );

        } else {

            $cancelled = (
                $payment['queue_status'] === 'CANCELLED'
            );

        }

        if (!$cancelled) {
            throw new Exception(
                "Cancel your queue or appointment before requesting a refund."
            );
        }

        // Prevent duplicate refund requests.

        $stmt = $conn->prepare("
            SELECT refund_id
            FROM refund
            WHERE payment_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([$paymentId]);

        if ($stmt->fetch()) {
            throw new Exception(
                "A refund request already exists."
            );
        }

        // Create refund request.

        $sql = "INSERT INTO refund (
                    payment_id,
                    refund_amount,
                    refund_reason,
                    refund_status,
                    requested_at,
                    processed_at
                )
                VALUES (
                    ?, ?, 'Customer requested refund',
                    'REQUESTED', NOW(), NULL
                )";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $paymentId,
            $payment['amount']
        ]);

        $conn->commit();

        $_SESSION['payment_history_message'] =
            "Refund request submitted successfully.";

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $_SESSION['payment_history_message'] =
            $e->getMessage();
    }

    $_SESSION['refund_request_csrf'] =
        bin2hex(random_bytes(32));

    header("Location: payment_history.php");
    exit;
}


// 3. GET MESSAGE

if (isset($_SESSION['payment_history_message'])) {

    $message = $_SESSION['payment_history_message'];

    unset($_SESSION['payment_history_message']);
}


// 4. GET PAYMENT HISTORY

$sql = "SELECT

            p.payment_id,
            p.amount,
            p.payment_method,
            p.payment_status,
            p.transaction_reference,
            p.paid_at,
            p.appointment_id,
            p.entry_id,

            b.business_name,

            pg.gateway_name,

            COALESCE(
                s.service_name,
                'Service payment'
            ) AS service_name,

            a.appointment_status,

            (
                SELECT qe.entry_id
                FROM queue_entry qe
                WHERE qe.entry_id = p.entry_id
                   OR (
                        p.appointment_id IS NOT NULL
                        AND qe.appointment_id = p.appointment_id
                   )
                ORDER BY qe.entry_id DESC
                LIMIT 1
            ) AS queue_entry_id,

            (
                SELECT qe.serial_number
                FROM queue_entry qe
                WHERE qe.entry_id = p.entry_id
                   OR (
                        p.appointment_id IS NOT NULL
                        AND qe.appointment_id = p.appointment_id
                   )
                ORDER BY qe.entry_id DESC
                LIMIT 1
            ) AS serial_number,

            (
                SELECT qe.entry_status
                FROM queue_entry qe
                WHERE qe.entry_id = p.entry_id
                   OR (
                        p.appointment_id IS NOT NULL
                        AND qe.appointment_id = p.appointment_id
                   )
                ORDER BY qe.entry_id DESC
                LIMIT 1
            ) AS queue_status,

            (
                SELECT qe.joined_at
                FROM queue_entry qe
                WHERE qe.entry_id = p.entry_id
                   OR (
                        p.appointment_id IS NOT NULL
                        AND qe.appointment_id = p.appointment_id
                   )
                ORDER BY qe.entry_id DESC
                LIMIT 1
            ) AS queue_joined_at,

            r.refund_id,
            r.refund_amount,
            r.refund_status,
            r.requested_at,
            r.processed_at

        FROM payment p

        INNER JOIN business b
            ON b.business_id = p.business_id

        LEFT JOIN payment_gateway pg
            ON pg.gateway_id = p.gateway_id

        LEFT JOIN appointment a
            ON a.appointment_id = p.appointment_id

        LEFT JOIN queue_entry qe
            ON qe.entry_id = p.entry_id

        LEFT JOIN service s
            ON s.service_id = COALESCE(
                a.service_id,
                qe.service_id
            )

        LEFT JOIN refund r
            ON r.payment_id = p.payment_id

        WHERE p.customer_id = ?

        ORDER BY p.payment_id DESC";

$stmt = $conn->prepare($sql);

$stmt->execute([$customerId]);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 5. HELPER FUNCTIONS

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function paymentStatusClass($status): string
{
    return match ($status) {
        'PAID' => 'status-paid',
        'PENDING' => 'status-pending',
        'FAILED' => 'status-failed',
        'REFUNDED' => 'status-refunded',
        default => 'status-neutral'
    };
}

function refundStatusClass($status): string
{
    return match ($status) {
        'PROCESSED' => 'status-paid',
        'REQUESTED' => 'status-pending',
        'REJECTED' => 'status-failed',
        default => 'status-neutral'
    };
}


// 6. PAGE HEADER

$pageTitle = 'My Payment History - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>


<style>

/* =========================================
   PAYMENT HISTORY - NOQ DESIGN SYSTEM
   ========================================= */

.payment-page {
    min-height: 100vh;
    padding: 28px;
    background: var(--noq-cream);
}

.payment-container {
    max-width: 1450px;
    width: 100%;
    margin: 0 auto;
}


/* =========================================
   PAGE HEADER
   ========================================= */

.payment-header {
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

.payment-header h1 {
    color: var(--noq-cream);
    font-size: 27px;
    margin-bottom: 5px;
}

.payment-header p {
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .9;
}

.payment-header .noq-button {
    margin: 0;
}


/* =========================================
   MESSAGE
   ========================================= */

.payment-message {
    padding: 14px 18px;
    margin-bottom: 20px;
    border-radius: var(--noq-radius-small);
    font-size: 13px;
    font-weight: 700;
    animation: paymentMessageIn .25s ease;
}

.payment-message.success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.payment-message.error {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

@keyframes paymentMessageIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/* =========================================
   PAYMENT TABLE PANEL
   ========================================= */

.payment-panel {
    background: var(--noq-white);
    border: 1px solid var(--noq-sage);
    border-radius: var(--noq-radius);
    padding: 22px;
    box-shadow: var(--noq-shadow);
}

.payment-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}

.payment-panel-header h2 {
    color: var(--noq-navy);
    font-size: 20px;
}

.payment-panel-header p {
    color: var(--noq-navy);
    font-size: 12px;
    opacity: .7;
}


/* =========================================
   TABLE
   ========================================= */

.payment-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-radius: var(--noq-radius-small);
}

.payment-table {
    width: 100%;
    border-collapse: collapse;
    background: var(--noq-white);
    min-width: 1150px;
}

.payment-table th {
    background: var(--noq-navy);
    color: var(--noq-cream);
    padding: 14px 13px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-table td {
    padding: 15px 13px;
    border-bottom: 1px solid #eee5d9;
    color: var(--noq-navy);
    font-size: 12px;
    vertical-align: middle;
}

.payment-table tbody tr {
    transition: background .2s ease;
}

.payment-table tbody tr:hover {
    background: #faf6ef;
}

.payment-table tbody tr:last-child td {
    border-bottom: none;
}

.payment-id {
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.payment-amount {
    font-weight: 700;
    font-size: 13px !important;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.payment-business {
    font-weight: 700;
}

.payment-secondary {
    font-size: 11px;
    opacity: .7;
    margin-top: 4px;
}


/* =========================================
   STATUS BADGES
   ========================================= */

.payment-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.status-paid {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.status-pending {
    background: #f9e6c7;
    color: var(--noq-navy);
}

.status-failed {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.status-refunded {
    background: var(--noq-navy);
    color: var(--noq-cream);
}

.status-neutral {
    background: #eaeaea;
    color: var(--noq-navy);
}


/* =========================================
   ACTION BUTTONS
   ========================================= */

.payment-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 7px;
    min-width: 145px;
}

.payment-actions .noq-button {
    margin: 0;
    padding: 8px 12px;
    font-size: 11px;
    white-space: nowrap;
}

.payment-actions form {
    margin: 0;
}

.payment-actions button {
    margin: 0;
}

.payment-actions .noq-button-orange {
    color: var(--noq-cream);
}

.payment-actions .noq-button-sage {
    color: var(--noq-cream);
}

.payment-action-note {
    font-size: 10px;
    color: var(--noq-navy);
    opacity: .7;
    max-width: 155px;
    line-height: 1.5;
}


/* =========================================
   EMPTY STATE
   ========================================= */

.payment-empty {
    padding: 50px 25px;
    text-align: center;
    background: var(--noq-white);
    border: 1px solid var(--noq-sage);
    border-radius: var(--noq-radius);
}

.payment-empty h2 {
    font-size: 22px;
    margin-bottom: 8px;
}

.payment-empty p {
    font-size: 13px;
    margin-bottom: 20px;
    color: var(--noq-navy);
}

.payment-empty .noq-button {
    margin: 0;
}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 768px) {

    .payment-page {
        padding: 16px;
    }

    .payment-header {
        padding: 20px;
        align-items: flex-start;
    }

    .payment-header h1 {
        font-size: 23px;
    }

    .payment-panel {
        padding: 14px;
    }

    .payment-panel-header h2 {
        font-size: 18px;
    }

}

@media (max-width: 480px) {

    .payment-header {
        flex-direction: column;
        align-items: stretch;
    }

    .payment-header .noq-button {
        width: 100%;
    }

    .payment-empty {
        padding: 35px 18px;
    }

}

</style>


<main class="payment-page">

    <div class="payment-container">


        <!-- PAGE HEADER -->

        <section class="payment-header">

            <div>
                <h1>My Payment History</h1>

                <p>
                    View your payments, transactions and refund requests.
                </p>
            </div>

            <a
                href="dashboard.php"
                class="noq-button noq-button-sage noq-button-medium"
            >
                Back to Dashboard
            </a>

        </section>


        <!-- MESSAGE -->

        <?php if ($message !== ''): ?>

            <div class="payment-message <?= (
                str_contains(strtolower($message), 'success')
                ? 'success'
                : 'error'
            ) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- PAYMENT RECORDS -->

        <?php if (!$payments): ?>

            <section class="payment-empty">

                <h2>No Payment Records Yet</h2>

                <p>
                    Your payment transactions will appear here
                    after you make a booking or join a queue.
                </p>

                <a
                    href="dashboard.php"
                    class="noq-button noq-button-sage noq-button-medium"
                >
                    Explore Businesses
                </a>

            </section>

        <?php else: ?>


            <section class="payment-panel">

                <div class="payment-panel-header">

                    <div>
                        <h2>Transaction Records</h2>

                        <p>
                            <?= count($payments) ?> payment record(s)
                        </p>
                    </div>

                </div>


                <div class="payment-table-wrap">

                    <table class="payment-table">

                        <thead>

                            <tr>
                                <th>Payment ID</th>
                                <th>Business</th>
                                <th>Service</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Payment Status</th>
                                <th>Appointment</th>
                                <th>Serial</th>
                                <th>Paid At</th>
                                <th>Refund Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                        <?php foreach ($payments as $p): ?>

                            <?php

                            $isCancelled = (
                                $p['appointment_id'] !== null
                                    ? $p['appointment_status'] === 'CANCELLED'
                                    : $p['queue_status'] === 'CANCELLED'
                            );

                            $canRequestRefund = (
                                $p['payment_status'] === 'PAID'
                                && $isCancelled
                                && empty($p['refund_id'])
                            );

                            // Only today's active queue entries can be tracked.

                            $queueDate = !empty($p['queue_joined_at'])
                                ? date(
                                    'Y-m-d',
                                    strtotime($p['queue_joined_at'])
                                )
                                : null;

                            $isToday = ($queueDate === date('Y-m-d'));

                            $isActiveQueue = in_array(
                                $p['queue_status'],
                                ['WAITING', 'CALLED', 'SERVING'],
                                true
                            );

                            $canTrackQueue = (
                                $p['payment_status'] === 'PAID'
                                && !empty($p['queue_entry_id'])
                                && $isToday
                                && $isActiveQueue
                                && $p['appointment_status'] !== 'CANCELLED'
                            );

                            ?>


                            <tr>

                                <!-- PAYMENT ID -->

                                <td>
                                    <span class="payment-id">
                                        #<?= (int)$p['payment_id'] ?>
                                    </span>
                                </td>


                                <!-- BUSINESS -->

                                <td>
                                    <span class="payment-business">
                                        <?= h($p['business_name']) ?>
                                    </span>
                                </td>


                                <!-- SERVICE -->

                                <td>
                                    <?= h($p['service_name']) ?>
                                </td>


                                <!-- AMOUNT -->

                                <td class="payment-amount">
                                    ৳<?= number_format(
                                        (float)$p['amount'],
                                        2
                                    ) ?>
                                </td>


                                <!-- METHOD -->

                                <td>
                                    <?= h($p['payment_method']) ?>
                                </td>


                                <!-- PAYMENT STATUS -->

                                <td>
                                    <span class="payment-status <?= h(
                                        paymentStatusClass($p['payment_status'])
                                    ) ?>">
                                        <?= h($p['payment_status']) ?>
                                    </span>
                                </td>


                                <!-- APPOINTMENT STATUS -->

                                <td>
                                    <?= h(
                                        $p['appointment_status'] ?: '—'
                                    ) ?>
                                </td>


                                <!-- SERIAL NUMBER -->

                                <td>
                                    <?= $p['serial_number'] !== null
                                        ? h($p['serial_number'])
                                        : '—' ?>
                                </td>


                                <!-- PAID AT -->

                                <td>
                                    <?= !empty($p['paid_at'])
                                        ? h(date(
                                            'd M Y, h:i A',
                                            strtotime($p['paid_at'])
                                        ))
                                        : '—' ?>
                                </td>


                                <!-- REFUND STATUS -->

                                <td>

                                    <?php if ($p['refund_status']): ?>

                                        <span class="payment-status <?= h(
                                            refundStatusClass($p['refund_status'])
                                        ) ?>">
                                            <?= h($p['refund_status']) ?>
                                        </span>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div class="payment-actions">


                                        <!-- PAY / RETRY -->

                                        <?php if (in_array(
                                            $p['payment_status'],
                                            ['PENDING', 'FAILED'],
                                            true
                                        )): ?>

                                            <a
                                                class="noq-button noq-button-orange noq-button-small"
                                                href="payment.php?id=<?= (int)$p['payment_id'] ?>"
                                            >
                                                Pay / Retry
                                            </a>

                                        <?php else: ?>

                                            <a
                                                class="noq-button noq-button-sage noq-button-small"
                                                href="payment_success.php?id=<?= (int)$p['payment_id'] ?>"
                                            >
                                                Payment Details
                                            </a>

                                        <?php endif; ?>


                                        <!-- TRACK QUEUE -->

                                        <?php if ($canTrackQueue): ?>

                                            <a
                                                class="noq-button noq-button-sage noq-button-small"
                                                href="track_queue.php?entry_id=<?= (int)$p['queue_entry_id'] ?>"
                                            >
                                                Track Queue
                                            </a>

                                        <?php endif; ?>


                                        <!-- REFUND REQUEST -->

                                        <?php if ($canRequestRefund): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Do you want to request a refund?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h(
                                                        $_SESSION['refund_request_csrf']
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="payment_id"
                                                    value="<?= (int)$p['payment_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="noq-button noq-button-orange noq-button-small"
                                                >
                                                    Request Refund
                                                </button>

                                            </form>


                                        <?php elseif (
                                            $p['refund_status'] === 'REQUESTED'
                                        ): ?>

                                            <span class="payment-action-note">
                                                Awaiting refund processing
                                            </span>


                                        <?php elseif (
                                            $p['refund_status'] === 'PROCESSED'
                                        ): ?>

                                            <span class="payment-action-note">
                                                Refund completed
                                            </span>


                                        <?php endif; ?>


                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>


        <?php endif; ?>


    </div>

</main>

</body>
</html>

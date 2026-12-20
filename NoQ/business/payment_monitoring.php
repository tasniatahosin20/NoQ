
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../patterns/proxy/LoginAccessProxy.php';

$conn = Database::getInstance()->getConnection();

// Preserve Proxy Design Pattern
$accessProxy = new LoginAccessProxy($conn);
$accessProxy->protect('business');

$businessId = (int) $_SESSION['business_id'];


// 1. FILTERS

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$method = $_GET['method'] ?? '';

$allowedStatuses = ['PENDING', 'PAID', 'FAILED', 'REFUNDED'];
$allowedMethods = ['ONLINE', 'ONSITE'];


// 2. CSRF TOKEN

if (empty($_SESSION['payment_monitoring_csrf'])) {
    $_SESSION['payment_monitoring_csrf'] = bin2hex(random_bytes(32));
}


// 3. NOTIFICATIONS

$refundMessage = $_SESSION['payment_monitoring_message'] ?? '';
$refundMessageType = $_SESSION['payment_monitoring_message_type'] ?? 'success';

unset(
    $_SESSION['payment_monitoring_message'],
    $_SESSION['payment_monitoring_message_type']
);


// 4. PROCESS REFUND

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['payment_monitoring_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $paymentId = (int) ($_POST['payment_id'] ?? 0);

    try {

        if ($paymentId <= 0) {
            throw new Exception("Invalid payment ID.");
        }

        $conn->beginTransaction();

        $sql = "SELECT
                    p.payment_id,
                    p.business_id,
                    p.appointment_id,
                    p.entry_id,
                    p.amount,
                    p.payment_status,
                    a.appointment_status,
                    qe.entry_status AS queue_status

                FROM payment p

                LEFT JOIN appointment a
                    ON a.appointment_id = p.appointment_id

                LEFT JOIN queue_entry qe
                    ON qe.entry_id = p.entry_id

                WHERE p.payment_id = ?
                AND p.business_id = ?

                FOR UPDATE";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$paymentId, $businessId]);

        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        if ($payment['payment_status'] !== 'PAID') {
            throw new Exception("Only paid payments can be refunded.");
        }

        $isCancelled = (
            $payment['appointment_status'] === 'CANCELLED' ||
            $payment['queue_status'] === 'CANCELLED'
        );

        if (!$isCancelled) {
            throw new Exception(
                "Refund is available only after cancellation."
            );
        }

        $sql = "SELECT refund_id, refund_status
                FROM refund
                WHERE payment_id = ?
                ORDER BY refund_id DESC
                LIMIT 1
                FOR UPDATE";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$paymentId]);

        $existingRefund = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingRefund) {

            if ($existingRefund['refund_status'] === 'PROCESSED') {
                throw new Exception(
                    "This refund has already been processed."
                );
            }

            $sql = "UPDATE refund
                    SET refund_status = 'PROCESSED',
                        processed_at = NOW()
                    WHERE refund_id = ?
                    AND payment_id = ?";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $existingRefund['refund_id'],
                $paymentId
            ]);

        } else {

            $sql = "INSERT INTO refund (
                        payment_id,
                        refund_amount,
                        refund_reason,
                        refund_status,
                        requested_at,
                        processed_at
                    )
                    VALUES (?, ?, ?, 'PROCESSED', NOW(), NOW())";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $paymentId,
                $payment['amount'],
                'Refund processed by business'
            ]);
        }

        $sql = "UPDATE payment
                SET payment_status = 'REFUNDED'
                WHERE payment_id = ?
                AND business_id = ?
                AND payment_status = 'PAID'";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$paymentId, $businessId]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception("Could not update payment status.");
        }

        $conn->commit();

        $_SESSION['payment_monitoring_message'] =
            "Refund processed successfully for Payment #" . $paymentId . ".";

        $_SESSION['payment_monitoring_message_type'] = 'success';

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $_SESSION['payment_monitoring_message'] = $e->getMessage();
        $_SESSION['payment_monitoring_message_type'] = 'error';
    }

    $redirectParams = [];

    foreach (['search', 'status', 'method'] as $key) {
        if (isset($_POST[$key]) && $_POST[$key] !== '') {
            $redirectParams[$key] = $_POST[$key];
        }
    }

    $redirectUrl = 'payment_monitoring.php';

    if (!empty($redirectParams)) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    header("Location: " . $redirectUrl);
    exit;
}


// 5. PAYMENT RECORDS

$sql = "SELECT
            p.payment_id,
            p.amount,
            p.payment_method,
            p.payment_status,
            p.transaction_reference,
            p.paid_at,
            p.appointment_id,
            p.entry_id,

            c.name AS customer_name,
            c.phone AS customer_phone,

            pg.gateway_name,

            a.appointment_status,
            qe.entry_status AS queue_status,

            (
                SELECT r.refund_status
                FROM refund r
                WHERE r.payment_id = p.payment_id
                ORDER BY r.refund_id DESC
                LIMIT 1
            ) AS refund_status

        FROM payment p

        LEFT JOIN customer c
            ON c.customer_id = p.customer_id

        LEFT JOIN payment_gateway pg
            ON pg.gateway_id = p.gateway_id

        LEFT JOIN appointment a
            ON a.appointment_id = p.appointment_id

        LEFT JOIN queue_entry qe
            ON qe.entry_id = p.entry_id

        WHERE p.business_id = ?";

$params = [$businessId];

if ($search !== '') {

    $sql .= " AND (
        CAST(p.payment_id AS CHAR) LIKE ?
        OR p.transaction_reference LIKE ?
        OR c.name LIKE ?
        OR c.phone LIKE ?
    )";

    $term = '%' . $search . '%';

    array_push($params, $term, $term, $term, $term);
}

if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND p.payment_status = ?";
    $params[] = $status;
}

if (in_array($method, $allowedMethods, true)) {
    $sql .= " AND p.payment_method = ?";
    $params[] = $method;
}

$sql .= " ORDER BY p.payment_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 6. PAYMENT STATISTICS

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_count,

        COALESCE(
            SUM(
                CASE
                    WHEN payment_status = 'PAID'
                    THEN amount
                    ELSE 0
                END
            ), 0
        ) AS paid_total,

        SUM(payment_status = 'PENDING') AS pending_count,
        SUM(payment_status = 'FAILED') AS failed_count,
        SUM(payment_status = 'REFUNDED') AS refunded_count

    FROM payment
    WHERE business_id = ?
");

$statsStmt->execute([$businessId]);

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);


// 7. HELPER

function h($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// 8. PAGE HEADER

$pageTitle = 'Payment Monitoring - NoQ';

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
   LEFT SIDEBAR - DASHBOARD DESIGN */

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
    max-width: 1250px;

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

.payment-message {

    padding: 14px 18px;
    margin-bottom: 20px;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 600;
    line-height: 1.6;
}

.payment-message.success {

    background: #d9eadb;
    color: #205b31;
}

.payment-message.error {

    background: #f8d7da;
    color: #721c24;
}


/*
   PAYMENT STATISTICS */

.payment-stats {

    display: grid;

    grid-template-columns: repeat(5, minmax(0, 1fr));

    gap: 15px;
    margin-bottom: 23px;
}

.payment-stat-card {

    min-width: 0;

    padding: 20px 17px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 12px;

    box-shadow: 0 4px 14px rgba(12,68,97,.10);

    transition: transform .2s ease;
}

.payment-stat-card:hover {
    transform: translateY(-3px);
}

.payment-stat-card span {

    display: block;

    color: var(--business-cream);

    font-size: 11px;
    font-weight: 500;

    opacity: .85;
}

.payment-stat-card strong {

    display: block;

    margin-top: 11px;

    color: var(--business-cream);

    font-size: 23px;
    font-weight: 700;

    overflow-wrap: anywhere;
}

.payment-stat-card.total-paid {
    background: var(--business-sage);
}

.payment-stat-card.total-paid strong {
    font-size: 20px;
}


/*
   CONTENT CARDS */

.payment-panel {

    padding: 25px;
    margin-bottom: 23px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.payment-panel h2 {

    color: var(--business-cream);

    font-size: 20px;
    font-weight: 700;

    margin: 0 0 18px;
}


/*
   FILTERS */

.payment-filters {

    display: grid;

    grid-template-columns: minmax(180px, 2fr) repeat(2, minmax(130px, 1fr)) auto auto;

    align-items: end;
    gap: 12px;
}

.payment-filter-field {
    min-width: 0;
}

.payment-filter-field label {

    display: block;

    color: var(--business-cream);

    font-size: 11px;
    font-weight: 700;

    margin-bottom: 8px;
}

.payment-filter-field input,
.payment-filter-field select {

    width: 100%;
    height: 43px;

    padding: 10px 12px;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 2px solid transparent;
    border-radius: 7px;

    font-family: inherit;
    font-size: 12px;

    box-sizing: border-box;
    outline: none;
}

.payment-filter-field input:focus,
.payment-filter-field select:focus {
    border-color: var(--business-sage);
}


/*
   NOQ ANIMATED BUTTONS */

.payment-actions .noq-button,
.payment-filters .noq-button {

    white-space: nowrap;
}

.payment-submit {

    min-height: 43px;
    padding: 10px 17px;

    border: none;
    cursor: pointer;

    font-family: inherit;
}

.payment-submit:hover {
    filter: brightness(.95);
}


/*
   TABLE */

.payment-table-wrapper {

    width: 100%;

    overflow-x: auto;

    border-radius: 8px;
}

.payment-table {

    width: 100%;
    min-width: 1050px;

    border-collapse: collapse;

    font-size: 12px;
}

.payment-table th {

    padding: 14px 12px;

    background: #285B72;
    color: var(--business-cream);

    font-size: 11px;
    font-weight: 700;

    text-align: left;
    white-space: nowrap;
}

.payment-table td {

    padding: 13px 12px;

    color: var(--business-cream);

    border-bottom: 1px solid rgba(250,237,219,.16);

    vertical-align: middle;
}

.payment-table tbody tr:hover {
    background: rgba(250,237,219,.06);
}

.payment-table small {

    display: inline-block;

    margin-top: 4px;

    color: var(--business-cream);
    opacity: .75;
}


/*
   PAYMENT STATUS */

.payment-status {

    display: inline-block;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 700;

    white-space: nowrap;
}

.status-paid {
    background: #d9eadb;
    color: #205b31;
}

.status-pending {
    background: #ffe1b8;
    color: #754400;
}

.status-failed {
    background: #f8d7da;
    color: #721c24;
}

.status-refunded {
    background: #dce8f1;
    color: #0C4461;
}


/*
   REFUND ACTION */

.payment-actions {

    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: flex-start;
}

.refund-processed {

    color: #b9dfbd;
    font-size: 11px;
    font-weight: 700;
}

.refund-ineligible {

    color: var(--business-cream);
    font-size: 11px;
    opacity: .7;
}

.payment-refund-button {

    min-height: 36px;

    padding: 8px 12px;

    border: none;
    border-radius: 6px;

    background: var(--business-sage);
    color: white;

    font-family: inherit;
    font-size: 11px;
    font-weight: 700;

    cursor: pointer;

    transition: all .2s ease;
}

.payment-refund-button:hover {

    background: #6B8E70;

    transform: translateY(-2px);
}


/*
   EMPTY STATE */

.payment-empty {

    padding: 35px 15px;

    text-align: center;

    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    opacity: .8;
}


/*
   RESPONSIVE */

@media(max-width: 1150px) {

    .payment-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .payment-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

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

    .payment-panel {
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

    .payment-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .payment-stat-card {
        padding: 16px 12px;
    }

    .payment-stat-card strong {
        font-size: 20px;
    }

    .payment-stat-card.total-paid strong {
        font-size: 17px;
    }

    .payment-filters {
        grid-template-columns: 1fr;
    }

    .payment-filters .noq-button {
        width: 100%;
        justify-content: center;
    }

}

</style>


<main class="business-layout">


    <!--          REUSABLE LEFT SIDEBAR
     -->

    <?php

    $activePage = 'payments';

    include __DIR__ . '/../includes/components/business-sidebar.php';

    ?>


    <!--          MAIN WORKSPACE
 -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- PAGE HEADER -->

            <section class="business-welcome">

                <h1>Payment Monitoring</h1>

                <p>
                    Monitor customer payments, transaction records
                    and refund requests for your business.
                </p>

            </section>


            <!-- NOTIFICATIONS -->

            <?php if ($refundMessage !== ''): ?>

                <div class="payment-message <?= h($refundMessageType) ?>">

                    <?= h($refundMessage) ?>

                </div>

            <?php endif; ?>


            <!-- =================================
                 PAYMENT STATISTICS
            ================================== -->

            <section class="payment-stats">


                <div class="payment-stat-card">

                    <span>Total Payments</span>

                    <strong>
                        <?= (int)$stats['total_count'] ?>
                    </strong>

                </div>


                <div class="payment-stat-card total-paid">

                    <span>Total Paid Amount</span>

                    <strong>
                        ৳<?= number_format((float)$stats['paid_total'], 2) ?>
                    </strong>

                </div>


                <div class="payment-stat-card">

                    <span>Pending Payments</span>

                    <strong>
                        <?= (int)$stats['pending_count'] ?>
                    </strong>

                </div>


                <div class="payment-stat-card">

                    <span>Failed Payments</span>

                    <strong>
                        <?= (int)$stats['failed_count'] ?>
                    </strong>

                </div>


                <div class="payment-stat-card">

                    <span>Refunded Payments</span>

                    <strong>
                        <?= (int)$stats['refunded_count'] ?>
                    </strong>

                </div>


            </section>


            <!-- =================================
                 SEARCH AND FILTERS
            ================================== -->

            <section class="payment-panel">

                <h2>Search and Filter Payments</h2>


                <form
                    method="GET"
                    class="payment-filters"
                >


                    <div class="payment-filter-field">

                        <label>Search Payments</label>

                        <input
                            type="text"
                            name="search"
                            placeholder="Payment ID, customer or transaction..."
                            value="<?= h($search) ?>"
                        >

                    </div>


                    <div class="payment-filter-field">

                        <label>Payment Status</label>

                        <select name="status">

                            <option value="">All Statuses</option>

                            <?php foreach ($allowedStatuses as $s): ?>

                                <option
                                    value="<?= h($s) ?>"
                                    <?= $status === $s ? 'selected' : '' ?>
                                >
                                    <?= h($s) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="payment-filter-field">

                        <label>Payment Method</label>

                        <select name="method">

                            <option value="">All Methods</option>

                            <?php foreach ($allowedMethods as $m): ?>

                                <option
                                    value="<?= h($m) ?>"
                                    <?= $method === $m ? 'selected' : '' ?>
                                >
                                    <?= h($m) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <button
                        type="submit"
                        class="noq-button noq-button-sage noq-button-medium payment-submit"
                    >
                        Apply Filters
                    </button>


                    <a
                        href="payment_monitoring.php"
                        class="noq-button noq-button-orange noq-button-medium"
                    >
                        Clear Filters
                    </a>


                </form>

            </section>


            <!-- =================================
                 PAYMENT RECORDS
            ================================== -->

            <section class="payment-panel">

                <h2>Payment Records</h2>


                <div class="payment-table-wrapper">

                    <table class="payment-table">

                        <thead>

                            <tr>

                                <th>Payment ID</th>

                                <th>Customer</th>

                                <th>Amount</th>

                                <th>Method</th>

                                <th>Gateway</th>

                                <th>Payment Status</th>

                                <th>Booking Status</th>

                                <th>Paid At</th>

                                <th>Refund Action</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (!$payments): ?>

                            <tr>

                                <td colspan="9" class="payment-empty">

                                    No payment records found.

                                </td>

                            </tr>

                        <?php else: ?>


                            <?php foreach ($payments as $p): ?>


                                <?php

                                $isCancelled = (
                                    $p['appointment_status'] === 'CANCELLED' ||
                                    $p['queue_status'] === 'CANCELLED'
                                );

                                $canRefund = (
                                    $p['payment_status'] === 'PAID' &&
                                    $isCancelled &&
                                    $p['refund_status'] !== 'PROCESSED'
                                );

                                $statusClass = 'status-pending';

                                if ($p['payment_status'] === 'PAID') {
                                    $statusClass = 'status-paid';
                                } elseif ($p['payment_status'] === 'FAILED') {
                                    $statusClass = 'status-failed';
                                } elseif ($p['payment_status'] === 'REFUNDED') {
                                    $statusClass = 'status-refunded';
                                }

                                ?>


                                <tr>


                                    <td>
                                        #<?= (int)$p['payment_id'] ?>
                                    </td>


                                    <td>

                                        <?= h($p['customer_name'] ?: 'Customer') ?>

                                        <br>

                                        <small>
                                            <?= h($p['customer_phone']) ?>
                                        </small>

                                    </td>


                                    <td>

                                        <strong>
                                            ৳<?= number_format((float)$p['amount'], 2) ?>
                                        </strong>

                                    </td>


                                    <td>
                                        <?= h($p['payment_method']) ?>
                                    </td>


                                    <td>
                                        <?= h($p['gateway_name'] ?: '—') ?>
                                    </td>


                                    <td>

                                        <span class="payment-status <?= $statusClass ?>">

                                            <?= h($p['payment_status']) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= h(
                                            $p['appointment_status']
                                            ?: $p['queue_status']
                                            ?: '—'
                                        ) ?>

                                    </td>


                                    <td>
                                        <?= h($p['paid_at'] ?: '—') ?>
                                    </td>


                                    <!-- REFUND ACTION -->

                                    <td>

                                        <div class="payment-actions">


                                            <?php if ($canRefund): ?>


                                                <form method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= h($_SESSION['payment_monitoring_csrf']) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="payment_id"
                                                        value="<?= (int)$p['payment_id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="search"
                                                        value="<?= h($search) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="status"
                                                        value="<?= h($status) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="method"
                                                        value="<?= h($method) ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="payment-refund-button"
                                                        onclick="return confirm('Process full refund of ৳<?= number_format((float)$p['amount'], 2) ?>?');"
                                                    >

                                                        Process Refund

                                                    </button>

                                                </form>


                                            <?php elseif ($p['payment_status'] === 'REFUNDED'): ?>


                                                <span class="refund-processed">
                                                    Refund Processed
                                                </span>


                                            <?php else: ?>


                                                <span class="refund-ineligible">
                                                    Not Eligible
                                                </span>


                                            <?php endif; ?>


                                        </div>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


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

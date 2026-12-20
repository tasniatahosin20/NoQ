
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../classes/QueueManager.php';

$conn = Database::getInstance()->getConnection();

// 1. BUSINESS ACCESS VERIFICATION

if (
    !isset($_SESSION['business_id']) ||
    !isset($_SESSION['business_account_id'])
) {
    header("Location: login.php");
    exit;
}

$businessId = (int) $_SESSION['business_id'];
$accountId = (int) $_SESSION['business_account_id'];

$sql = "SELECT ba.account_status, b.business_status, b.approval_status
        FROM business_account ba
        INNER JOIN business b ON ba.business_id = b.business_id
        WHERE ba.account_id = ? AND ba.business_id = ?";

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

// 2. INITIALIZE QUEUE MANAGER

$manager = new QueueManager();
$message = '';

if (empty($_SESSION['queue_csrf'])) {
    $_SESSION['queue_csrf'] = bin2hex(random_bytes(32));
}

// 3. GET TODAY'S QUEUES

$sql = "SELECT q.queue_id, q.queue_name, q.queue_status,
               q.service_id, s.service_name
        FROM queue q
        INNER JOIN service s ON q.service_id = s.service_id
        WHERE q.business_id = ?
          AND q.queue_date = CURDATE()
          AND q.queue_type = 'SEPARATE'
        ORDER BY s.service_name ASC, q.queue_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);
$allTodayQueues = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Keep the latest queue for each service.
$queues = [];

foreach ($allTodayQueues as $queue) {
    $serviceId = (int) $queue['service_id'];

    if (!isset($queues[$serviceId])) {
        $queues[$serviceId] = $queue;
    }
}

// 4. SELECT QUEUE

$requestedQueueId = isset($_POST['queue_id'])
    ? (int) $_POST['queue_id']
    : (int) ($_GET['queue_id'] ?? 0);

$selectedQueue = null;

foreach ($queues as $queue) {
    if ((int) $queue['queue_id'] === $requestedQueueId) {
        $selectedQueue = $queue;
        break;
    }
}

if (!$selectedQueue && !empty($queues)) {
    $selectedQueue = reset($queues);
}

$validQueue = ($selectedQueue !== null);
$queueId = $validQueue ? (int) $selectedQueue['queue_id'] : 0;

// 5. HANDLE QUEUE ACTIONS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['queue_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    if (!$validQueue) {
        $message = "No valid queue is available.";
    } else {

        $action = $_POST['action'] ?? '';
        $entryId = (int) ($_POST['entry_id'] ?? 0);

        try {

            if ($action === 'add_walk_in') {

                $guestName = trim($_POST['guest_name'] ?? '');
                $guestPhone = trim($_POST['guest_phone'] ?? '');

                $serviceId = (int) $selectedQueue['service_id'];

                if ($guestName === '' || $guestPhone === '') {
                    throw new Exception(
                        "Please enter customer name and phone number."
                    );
                }

                $manager->addWalkInCustomer(
                    $queueId,
                    $businessId,
                    $serviceId,
                    $guestName,
                    $guestPhone
                );

                $message = "Walk-in customer added successfully!";

            } elseif ($action === 'call_next') {

                $customer = $manager->callNextCustomer(
                    $queueId,
                    $businessId
                );

                $message = $customer
                    ? "Next customer called successfully!"
                    : "No waiting customers available.";

            } elseif ($action === 'start') {

                $message = $manager->startServing(
                    $entryId,
                    $businessId
                )
                    ? "Service started successfully!"
                    : "Could not start service.";

            } elseif ($action === 'complete') {

                $message = $manager->completeService(
                    $entryId,
                    $businessId
                )
                    ? "Service completed successfully!"
                    : "Could not complete service.";

            } elseif ($action === 'missed') {

                $message = $manager->markAsMissed(
                    $entryId,
                    $businessId
                )
                    ? "Customer marked as missed!"
                    : "Could not update customer status.";

            } elseif ($action === 'pause') {

                $message = $manager->pauseQueue(
                    $queueId,
                    $businessId
                )
                    ? "Queue paused successfully!"
                    : "Could not pause queue.";

            } elseif ($action === 'resume') {

                $message = $manager->resumeQueue(
                    $queueId,
                    $businessId
                )
                    ? "Queue resumed successfully!"
                    : "Could not resume queue.";

            } elseif ($action === 'close') {

                $message = $manager->closeQueue(
                    $queueId,
                    $businessId
                )
                    ? "Queue closed successfully!"
                    : "Could not close queue.";

            } else {

                $message = "Invalid action.";

            }

        } catch (Throwable $e) {
            $message = $e->getMessage();
        }
    }

    $_SESSION['queue_message'] = $message;

    header("Location: manage_queue.php?queue_id=" . $queueId);
    exit;
}

// 6. FLASH MESSAGE

if (isset($_SESSION['queue_message'])) {
    $message = $_SESSION['queue_message'];
    unset($_SESSION['queue_message']);
}

// 7. GET CUSTOMER DATA

$customers = [];
$summary = [];

if ($validQueue) {

    $customers = $manager->getQueueEntries(
        $queueId,
        $businessId
    );

    $summary = $manager->getQueueSummary(
        $queueId,
        $businessId
    );
}

// 8. HELPERS

function h($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' .
        h($_SESSION['queue_csrf']) . '">';
}

$totalCustomers = (int) ($summary['total_customers'] ?? 0);
$waitingCustomers = (int) ($summary['waiting_customers'] ?? 0);
$calledCustomers = (int) ($summary['called_customers'] ?? 0);
$servingCustomers = (int) ($summary['serving_customers'] ?? 0);

$pageTitle = 'Manage Queue - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ THEME */

:root {
    --queue-navy: #0C4461;
    --queue-cream: #FAEDDB;
    --queue-sage: #7D9F81;
    --queue-orange: #FC8118;
    --queue-panel: #285B72;
}

/*
   PAGE LAYOUT */

html,
body {
    margin: 0;
    min-height: 100%;
}

body {
    background: var(--queue-cream);
}

.queue-page {
    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    display: flex;
    min-height: 100vh;
    height: 100vh;
    overflow: hidden;

    background: var(--business-cream);
}

/*
   SIDEBAR - EXACT DASHBOARD STYLING */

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

    box-sizing: border-box;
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
   QUEUE WORKSPACE OFFSET */

.queue-workspace {
    flex: 1;
    min-width: 0;
    margin-left: 0 !important;
    margin-right: 390px !important;
}

/* Dashboard-matched sidebar responsive behaviour */

@media(max-width: 1000px) {
    .business-sidebar {
        width: 225px;
        min-width: 225px;
    }
}

@media(max-width: 900px) {
    .queue-page {
        height: auto;
        min-height: 100vh;
        overflow: visible;
    }

    .queue-workspace {
        margin: 0 !important;
        height: auto;
        overflow: visible;
    }
}

@media(max-width: 700px) {
    .queue-page {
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

    .queue-workspace {
        margin: 0 !important;
    }
}

/*
   MAIN WORKSPACE */

.queue-workspace {
    position: relative;

    flex: 1;
    margin-left: 0;
    margin-right: 390px;

    height: 100vh;
    min-width: 0;

    padding: 25px;

    overflow-y: auto;
    overflow-x: hidden;

    display: flex;
    flex-direction: column;
    gap: 19px;
}

/*
   MIDDLE COLUMN */

.queue-middle {
    width: 100%;
    min-width: 0;

    display: flex;
    flex-direction: column;
    gap: 19px;
}

/*
   RIGHT SIDEBAR
   Fixed independently of the customer list. */

.queue-right {
    position: fixed;

    top: 22px;
    right: 22px;
    bottom: 22px;

    width: 345px;

    display: flex;
    flex-direction: column;
    gap: 20px;

    overflow-y: auto;
    overflow-x: hidden;

    padding-right: 3px;

    z-index: 20;

    scrollbar-width: thin;
}

/* Extra space for controls */

.queue-controls-panel {
    min-height: 275px;
    flex-shrink: 0;
}

/* Walk-in panel */

.walk-in-panel {
    min-height: 390px;
    flex-shrink: 0;
}

/*
   SHARED PANELS */

.queue-panel {
    background: var(--queue-navy);
    color: var(--queue-cream);

    padding: 22px;

    border-radius: 11px;

    box-shadow: 0 4px 12px rgba(12,68,97,.10);
}

.queue-panel h2 {
    color: var(--queue-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 18px;
}

.queue-panel p {
    color: var(--queue-cream);
    font-size: 13px;
    line-height: 1.5;
    opacity: .9;
}

/*
   FLASH MESSAGE */

.queue-message {
    padding: 13px 17px;

    background: var(--queue-sage);
    color: white;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 600;
}

/*
   TODAY'S QUEUES */

.today-queue-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
}

.today-queue-item {
    min-width: 0;
    min-height: 90px;

    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;

    padding: 15px;

    background: rgba(255,255,255,.09);

    border: 1px solid rgba(255,255,255,.15);
    border-radius: 8px;

    color: var(--queue-cream);
    text-decoration: none;

    transition: .25s ease;
}

.today-queue-item:hover {
    transform: translateY(-2px);
    border-color: var(--queue-sage);
}

.today-queue-item.active {
    background: var(--queue-sage);
    border-color: var(--queue-sage);
    color: white;
}

.today-queue-item strong {
    font-size: 14px;
    overflow-wrap: anywhere;
}

.today-queue-status {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}

/*
   CUSTOMER STATISTICS */

.customer-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 18px;
}

.customer-stat {
    min-width: 0;

    padding: 13px 11px;

    background: rgba(255,255,255,.09);
    border: 1px solid rgba(255,255,255,.13);

    border-radius: 8px;
}

.customer-stat span {
    display: block;

    color: var(--queue-cream);
    opacity: .85;

    font-size: 11px;
    margin-bottom: 7px;
}

.customer-stat strong {
    display: block;

    color: var(--queue-cream);

    font-size: 24px;
    font-weight: 800;
}

/*
   FILTERS */

.customer-filters {
    display: flex;
    gap: 9px;
    margin-bottom: 16px;
}

.customer-filters input,
.customer-filters select {
    height: 41px;
    padding: 9px 12px;

    background: var(--queue-cream);
    color: var(--queue-navy);

    border: 1px solid transparent;
    border-radius: 6px;

    font-family: inherit;
    font-size: 12px;
    outline: none;
}

.customer-filters input {
    flex: 1;
    min-width: 100px;
}

.customer-filters select {
    width: 135px;
}

.customer-filters input:focus,
.customer-filters select:focus {
    border-color: var(--queue-sage);
}

/*
   CUSTOMER LIST
   Only this area scrolls when the list gets longer. */

.customer-table-wrapper {
    width: 100%;
    max-height: 450px;

    overflow-y: auto;
    overflow-x: auto;

    border-radius: 7px;
    scrollbar-width: thin;
}

.customer-table {
    width: 100%;
    min-width: 540px;
    border-collapse: collapse;
}

.customer-table thead {
    position: sticky;
    top: 0;
    z-index: 5;
}

.customer-table th {
    padding: 13px 11px;

    background: var(--queue-panel);
    color: var(--queue-cream);

    text-align: left;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.customer-table td {
    padding: 14px 11px;

    color: var(--queue-cream);

    font-size: 12px;

    border-bottom: 1px solid rgba(255,255,255,.13);
    vertical-align: middle;
}

.customer-table tbody tr:hover {
    background: rgba(255,255,255,.06);
}

.customer-status {
    font-weight: 700;
    white-space: nowrap;
}

.customer-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

/*
   NOQ REUSABLE BUTTON STYLES
   Uses the existing theme button classes and animation. */

.queue-page .noq-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 42px;
    padding: 10px 16px;

    font-family: inherit;
    font-weight: 700;
    font-size: 12px;

    text-align: center;
    text-decoration: none;
    white-space: nowrap;

    cursor: pointer;
    transition: .25s ease;
}

.queue-page .noq-button:hover {
    transform: translateY(-2px);
}

.queue-page .noq-button-small {
    min-height: 32px;
    padding: 7px 11px;
    font-size: 10px;
}

/* Small action buttons */

.customer-actions .noq-button {
    min-height: 32px;
    padding: 7px 10px;
    font-size: 10px;
}

/*
   QUEUE CONTROLS */

.control-buttons {
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.control-buttons form {
    width: 100%;
    margin: 0;
}

.control-buttons .noq-button {
    width: 100%;
    min-height: 46px;
}

/*
   WALK-IN CUSTOMER FORM */

.walk-in-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.walk-in-form label {
    display: block;

    color: var(--queue-cream);

    font-size: 12px;
    font-weight: 700;
}

.walk-in-form input:not([type="hidden"]):not([type="checkbox"]) {
    width: 100%;
    height: 43px;

    padding: 10px 12px;

    background: var(--queue-cream);
    color: var(--queue-navy);

    border: 1px solid transparent;
    border-radius: 6px;

    font-family: inherit;
    font-size: 12px;
    outline: none;
}

.walk-in-form input:focus {
    border-color: var(--queue-sage);
}

/* Payment checkbox */

.payment-option {
    display: flex !important;
    align-items: center;
    gap: 11px;

    padding: 13px;

    background: rgba(255,255,255,.09);
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 7px;

    cursor: pointer;
}

.payment-option input {
    width: 17px;
    height: 17px;
    margin: 0;

    accent-color: var(--queue-sage);
    cursor: pointer;
}

.payment-option span {
    color: var(--queue-cream);
    font-size: 12px;
}

/* Add Walk-in uses the existing NoQ animated Sage button */

.walk-in-submit {
    width: 100%;
    min-height: 46px;
    margin-top: 4px;
}

/*
   EMPTY STATES */

.queue-empty {
    padding: 28px 12px;

    text-align: center;

    color: var(--queue-cream);
    opacity: .85;

    font-size: 13px;
}

/*
   RESPONSIVE */

@media (max-width: 1150px) {

    .queue-workspace {
        margin-right: 355px !important;
        padding: 18px;
    }

    .queue-right {
        width: 315px;
        right: 16px;
    }

    .customer-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {

    .queue-page {
        height: auto;
        min-height: 100vh;
        overflow: visible;
    }

    .queue-workspace {
        margin: 0 !important;
        height: auto;
        overflow: visible;
        padding: 18px;
    }

    .queue-right {
        position: static;
        width: 100%;
        height: auto;
        overflow: visible;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .queue-controls-panel,
    .walk-in-panel {
        min-height: 0;
    }
}

@media (max-width: 580px) {

    .queue-workspace {
        padding: 12px;
    }

    .queue-right {
        display: flex;
        flex-direction: column;
    }

    .today-queue-list {
        grid-template-columns: 1fr 1fr;
    }

    .customer-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .customer-filters {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .customer-filters input {
        grid-column: 1 / -1;
    }

    .customer-filters select {
        width: 100%;
    }

    .queue-panel {
        padding: 16px;
    }

    .customer-table-wrapper {
        max-height: 380px;
    }
}

</style>


<!--
     PAGE LAYOUT -->

<main class="queue-page">

    <!-- LEFT SIDEBAR: ORIGINAL REUSABLE COMPONENT -->

    <?php

    $activePage = 'queue';

    include __DIR__ . '/../includes/components/business-sidebar.php';

    ?>


    <!-- MIDDLE WORKSPACE -->

    <div class="queue-workspace">

        <section class="queue-middle">

            <?php if ($message !== ''): ?>

                <div class="queue-message">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <!-- TODAY'S QUEUES -->

            <section class="queue-panel">

                <h2>Today's Queues</h2>

                <?php if (!empty($queues)): ?>

                    <div class="today-queue-list">

                        <?php foreach ($queues as $queue): ?>

                            <a
                                href="manage_queue.php?queue_id=<?= (int)$queue['queue_id'] ?>"
                                class="today-queue-item <?= (
                                    (int)$queue['queue_id'] === $queueId
                                ) ? 'active' : '' ?>"
                            >

                                <strong>
                                    <?= h($queue['service_name']) ?>
                                </strong>

                                <span class="today-queue-status">
                                    <?= h($queue['queue_status']) ?>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="queue-empty">
                        No queues have been generated for today.
                    </div>

                <?php endif; ?>

            </section>


            <?php if ($validQueue): ?>


                <!-- CUSTOMER QUEUE -->

                <section class="queue-panel">

                    <h2>Customer Queue</h2>

                    <!-- SUMMARY -->

                    <div class="customer-stats">

                        <div class="customer-stat">
                            <span>Total Customers</span>
                            <strong><?= $totalCustomers ?></strong>
                        </div>

                        <div class="customer-stat">
                            <span>Waiting</span>
                            <strong><?= $waitingCustomers ?></strong>
                        </div>

                        <div class="customer-stat">
                            <span>Called</span>
                            <strong><?= $calledCustomers ?></strong>
                        </div>

                        <div class="customer-stat">
                            <span>Serving</span>
                            <strong><?= $servingCustomers ?></strong>
                        </div>

                    </div>


                    <!-- FILTERS -->

                    <div class="customer-filters">

                        <input
                            type="search"
                            id="customerSearch"
                            placeholder="Search customer..."
                        >

                        <select id="statusFilter">
                            <option value="">All Statuses</option>
                            <option value="WAITING">Waiting</option>
                            <option value="CALLED">Called</option>
                            <option value="SERVING">Serving</option>
                            <option value="COMPLETED">Completed</option>
                            <option value="MISSED">Missed</option>
                            <option value="NO_SHOW">No-show</option>
                            <option value="CANCELLED">Cancelled</option>
                        </select>

                        <select id="typeFilter">
                            <option value="">All Types</option>
                            <option value="ONLINE">Online</option>
                            <option value="WALK_IN">Walk-in</option>
                        </select>

                    </div>


                    <!-- CUSTOMER TABLE -->

                    <div class="customer-table-wrapper">

                        <table class="customer-table" id="customerTable">

                            <thead>
                                <tr>
                                    <th>Serial</th>
                                    <th>Customer</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($customers)): ?>

                                    <?php foreach ($customers as $customer): ?>

                                        <?php

                                        $status = strtoupper(
                                            (string)$customer['entry_status']
                                        );

                                        $entryType = strtoupper(
                                            (string)$customer['entry_type']
                                        );

                                        ?>

                                        <tr
                                            class="customer-row"
                                            data-status="<?= h($status) ?>"
                                            data-type="<?= h($entryType) ?>"
                                        >

                                            <td>
                                                <strong>
                                                    #<?= h($customer['serial_number']) ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?= h($customer['customer_name']) ?>
                                            </td>

                                            <td>
                                                <?= h($customer['entry_type']) ?>
                                            </td>

                                            <td class="customer-status">
                                                <?= h(str_replace('_', ' ', $status)) ?>
                                            </td>

                                            <td>

                                                <div class="customer-actions">

                                                    <?php if (
                                                        $status === 'CALLED' &&
                                                        $selectedQueue['queue_status'] === 'OPEN'
                                                    ): ?>

                                                        <!-- START SERVING -->

                                                        <form method="POST">

                                                            <?= csrfField() ?>

                                                            <input type="hidden"
                                                                   name="queue_id"
                                                                   value="<?= $queueId ?>">

                                                            <input type="hidden"
                                                                   name="entry_id"
                                                                   value="<?= (int)$customer['entry_id'] ?>">

                                                            <input type="hidden"
                                                                   name="action"
                                                                   value="start">

                                                            <button
                                                                type="submit"
                                                                class="noq-button noq-button-sage noq-button-small"
                                                            >
                                                                Start
                                                            </button>

                                                        </form>


                                                        <!-- MARK MISSED -->

                                                        <form
                                                            method="POST"
                                                            onsubmit="return confirm('Mark customer as missed?');"
                                                        >

                                                            <?= csrfField() ?>

                                                            <input type="hidden"
                                                                   name="queue_id"
                                                                   value="<?= $queueId ?>">

                                                            <input type="hidden"
                                                                   name="entry_id"
                                                                   value="<?= (int)$customer['entry_id'] ?>">

                                                            <input type="hidden"
                                                                   name="action"
                                                                   value="missed">

                                                            <button
                                                                type="submit"
                                                                class="noq-button noq-button-orange noq-button-small"
                                                            >
                                                                Missed
                                                            </button>

                                                        </form>

                                                    <?php elseif ($status === 'SERVING'): ?>

                                                        <!-- COMPLETE SERVICE -->

                                                        <form method="POST">

                                                            <?= csrfField() ?>

                                                            <input type="hidden"
                                                                   name="queue_id"
                                                                   value="<?= $queueId ?>">

                                                            <input type="hidden"
                                                                   name="entry_id"
                                                                   value="<?= (int)$customer['entry_id'] ?>">

                                                            <input type="hidden"
                                                                   name="action"
                                                                   value="complete">

                                                            <button
                                                                type="submit"
                                                                class="noq-button noq-button-sage noq-button-small"
                                                            >
                                                                Complete
                                                            </button>

                                                        </form>

                                                    <?php else: ?>

                                                        —

                                                    <?php endif; ?>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                    <tr id="noResults" style="display:none;">
                                        <td colspan="5" style="text-align:center;">
                                            No matching customers found.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" style="text-align:center;padding:25px;">
                                            No customers in this queue yet.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>


            <?php else: ?>

                <section class="queue-panel">
                    <div class="queue-empty">
                        No queue is available for today.
                        Please generate a queue first.
                    </div>
                </section>

            <?php endif; ?>

        </section>

    </div>


    <!-- RIGHT FIXED PANEL -->

    <aside class="queue-right">

        <?php if ($validQueue): ?>


            <!-- QUEUE CONTROLS -->

            <section class="queue-panel queue-controls-panel">

                <h2>Queue Controls</h2>

                <div class="control-buttons">

                    <?php if ($selectedQueue['queue_status'] === 'OPEN'): ?>

                        <!-- CALL NEXT -->

                        <form method="POST">

                            <?= csrfField() ?>

                            <input type="hidden"
                                   name="queue_id"
                                   value="<?= $queueId ?>">

                            <input type="hidden"
                                   name="action"
                                   value="call_next">

                            <button
                                type="submit"
                                class="noq-button noq-button-sage noq-button-medium"
                            >
                                Call Next
                            </button>

                        </form>


                        <!-- PAUSE QUEUE -->

                        <form method="POST">

                            <?= csrfField() ?>

                            <input type="hidden"
                                   name="queue_id"
                                   value="<?= $queueId ?>">

                            <input type="hidden"
                                   name="action"
                                   value="pause">

                            <button
                                type="submit"
                                class="noq-button noq-button-outline noq-button-medium"
                            >
                                Pause Queue
                            </button>

                        </form>


                        <!-- CLOSE QUEUE -->

                        <form
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to close this queue?');"
                        >

                            <?= csrfField() ?>

                            <input type="hidden"
                                   name="queue_id"
                                   value="<?= $queueId ?>">

                            <input type="hidden"
                                   name="action"
                                   value="close">

                            <button
                                type="submit"
                                class="noq-button noq-button-orange noq-button-medium"
                            >
                                Close Queue
                            </button>

                        </form>


                    <?php elseif ($selectedQueue['queue_status'] === 'PAUSED'): ?>

                        <!-- RESUME QUEUE -->

                        <form method="POST">

                            <?= csrfField() ?>

                            <input type="hidden"
                                   name="queue_id"
                                   value="<?= $queueId ?>">

                            <input type="hidden"
                                   name="action"
                                   value="resume">

                            <button
                                type="submit"
                                class="noq-button noq-button-sage noq-button-medium"
                            >
                                Resume Queue
                            </button>

                        </form>

                    <?php else: ?>

                        <p>This queue is closed.</p>

                    <?php endif; ?>

                </div>

            </section>


            <!-- ADD WALK-IN CUSTOMER -->

            <?php if ($selectedQueue['queue_status'] === 'OPEN'): ?>

                <section class="queue-panel walk-in-panel">

                    <h2>Add Walk-in Customer</h2>

                    <p>
                        Service:
                        <strong>
                            <?= h($selectedQueue['service_name']) ?>
                        </strong>
                    </p>

                    <form
                        method="POST"
                        id="walkInForm"
                        class="walk-in-form"
                    >

                        <?= csrfField() ?>

                        <input type="hidden"
                               name="queue_id"
                               value="<?= $queueId ?>">

                        <input type="hidden"
                               name="action"
                               value="add_walk_in">


                        <label for="guestName">
                            Customer Name
                        </label>

                        <input
                            type="text"
                            id="guestName"
                            name="guest_name"
                            maxlength="100"
                            placeholder="Enter customer name"
                            required
                        >


                        <label for="guestPhone">
                            Phone Number
                        </label>

                        <input
                            type="text"
                            id="guestPhone"
                            name="guest_phone"
                            maxlength="20"
                            placeholder="Enter phone number"
                            required
                        >


                        <!-- PAYMENT OPTION -->

                        <label class="payment-option">

                            <input
                                type="checkbox"
                                name="payment_required"
                                value="1"
                            >

                            <span>Payment Required</span>

                        </label>


                        <!-- EXISTING NOQ SAGE BUTTON STYLE -->

                        <button
                            type="submit"
                            class="noq-button noq-button-sage noq-button-medium walk-in-submit"
                        >
                            Add Walk-in Customer
                        </button>

                    </form>

                </section>

            <?php else: ?>

                <section class="queue-panel walk-in-panel">

                    <h2>Add Walk-in Customer</h2>

                    <p>
                        Walk-in registration is unavailable
                        because this queue is not open.
                    </p>

                </section>

            <?php endif; ?>

        <?php endif; ?>

    </aside>

</main>


<script>

/*
   CUSTOMER SEARCH AND FILTER */

const searchInput = document.getElementById('customerSearch');
const statusFilter = document.getElementById('statusFilter');
const typeFilter = document.getElementById('typeFilter');

function filterCustomers() {

    const search = searchInput.value.toLowerCase().trim();
    const status = statusFilter.value.toUpperCase();
    const type = typeFilter.value.toUpperCase();

    const rows = document.querySelectorAll('.customer-row');

    let visibleCount = 0;

    rows.forEach(function(row) {

        const text = row.textContent.toLowerCase();

        const matchesSearch = text.includes(search);
        const matchesStatus = !status || row.dataset.status === status;
        const matchesType = !type || row.dataset.type === type;

        const visible =
            matchesSearch && matchesStatus && matchesType;

        row.style.display = visible ? '' : 'none';

        if (visible) {
            visibleCount++;
        }

    });

    const noResults = document.getElementById('noResults');

    if (noResults) {
        noResults.style.display =
            visibleCount === 0 ? '' : 'none';
    }
}

if (searchInput) {
    searchInput.addEventListener('input', filterCustomers);
}

if (statusFilter) {
    statusFilter.addEventListener('change', filterCustomers);
}

if (typeFilter) {
    typeFilter.addEventListener('change', filterCustomers);
}


/*
   AUTO REFRESH */

let isTyping = false;

const walkInForm = document.getElementById('walkInForm');

if (walkInForm) {

    walkInForm.addEventListener('input', function() {
        isTyping = true;
    });

    walkInForm.addEventListener('change', function() {
        isTyping = true;
    });

    walkInForm.addEventListener('submit', function() {
        isTyping = false;
    });
}

setInterval(function() {

    if (!isTyping) {
        window.location.reload();
    }

}, 5000);

</script>

</body>
</html>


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


// ======================================
// 1. GET CUSTOMER QUEUE HISTORY
// ======================================

$sql = "SELECT
            qe.entry_id,
            qe.serial_number,
            qe.entry_status,
            qe.entry_type,
            qe.joined_at,
            qe.queue_position,
            s.service_name,
            b.business_name

        FROM queue_entry qe

        JOIN service s
            ON qe.service_id = s.service_id

        JOIN business b
            ON s.business_id = b.business_id

        WHERE qe.customer_id = ?

        ORDER BY qe.joined_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$customerId]);

$queueHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ======================================
// 2. HELPER FUNCTIONS
// ======================================

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function queueStatusClass($status): string
{
    return match ($status) {
        'WAITING' => 'waiting',
        'CALLED' => 'called',
        'SERVING' => 'serving',
        'COMPLETED' => 'completed',
        'MISSED', 'NO_SHOW' => 'missed',
        'CANCELLED' => 'cancelled',
        default => 'neutral'
    };
}

function queueStatusDescription($status): string
{
    return match ($status) {
        'WAITING' => 'You are waiting for your turn.',
        'CALLED' => 'Your turn has been called.',
        'SERVING' => 'Your service is currently in progress.',
        'COMPLETED' => 'Your service has been completed.',
        'MISSED' => 'This queue entry was marked as missed.',
        'NO_SHOW' => 'You did not attend your turn.',
        'CANCELLED' => 'This queue entry was cancelled.',
        default => 'Queue status information.'
    };
}


// ======================================
// 3. CALCULATE QUEUE SUMMARY
// ======================================

$totalEntries = count($queueHistory);
$activeEntries = 0;
$completedEntries = 0;

foreach ($queueHistory as $entry) {

    if (in_array(
        $entry['entry_status'],
        ['WAITING', 'CALLED', 'SERVING'],
        true
    )) {
        $activeEntries++;
    }

    if ($entry['entry_status'] === 'COMPLETED') {
        $completedEntries++;
    }
}


// ======================================
// 4. PAGE HEADER
// ======================================

$pageTitle = 'My Queue History - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* =========================================
   MY QUEUE HISTORY
   ========================================= */

.my-queue-page {
    min-height: 100vh;
    padding: 26px;
    background: var(--noq-cream);
}

.my-queue-container {
    max-width: 1250px;
    width: 100%;
    margin: 0 auto;
}


/* =========================================
   PAGE HEADER
   ========================================= */

.my-queue-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding: 22px 26px;
    margin-bottom: 20px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: var(--noq-radius);
    box-shadow: var(--noq-shadow);
}

.my-queue-header h1 {
    color: var(--noq-cream);
    font-size: 27px;
    margin-bottom: 5px;
}

.my-queue-header p {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: .9;
}


/* =========================================
   SUMMARY
   ========================================= */

.queue-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.queue-summary-card {
    background: var(--noq-navy);
    color: var(--noq-cream);
    border-radius: var(--noq-radius);
    padding: 16px 20px;
    box-shadow: var(--noq-shadow);
}

.queue-summary-card span {
    display: block;
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .85;
    margin-bottom: 5px;
}

.queue-summary-card strong {
    display: block;
    color: var(--noq-cream);
    font-size: 28px;
    font-variant-numeric: tabular-nums;
}


/* =========================================
   QUEUE HISTORY - LIST VIEW
   ========================================= */

.queue-history-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
}


/* Preserve reusable card component */

.queue-history-list .noq-card-wrapper {
    width: 100%;
    min-width: 0;
    height: auto !important;
    --card-height: auto !important;
}

.queue-history-list .noq-card-content {
    position: relative;
    inset: auto;

    width: 100%;
    height: auto;
    min-height: 0;

    padding: 17px 21px;

    display: block;
    text-align: left;

    overflow: visible;
}


/* =========================================
   LIST ITEM LAYOUT
   ========================================= */

.queue-history-item {
    width: 100%;

    display: grid;

    grid-template-columns:
        minmax(190px, 1.3fr)
        minmax(110px, .7fr)
        minmax(170px, 1fr)
        minmax(150px, .9fr)
        auto;

    align-items: center;
    gap: 18px;
}


/* =========================================
   SERVICE AND BUSINESS
   ========================================= */

.queue-item-service h2 {
    color: var(--noq-cream);
    font-size: 17px;
    margin-bottom: 4px;
    overflow-wrap: anywhere;
}

.queue-item-service p {
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .85;
}


/* =========================================
   SERIAL NUMBER
   ========================================= */

.queue-item-serial span,
.queue-item-details span {
    display: block;
    color: var(--noq-cream);
    font-size: 11px;
    opacity: .8;
    margin-bottom: 5px;
}

.queue-item-serial strong {
    display: block;
    color: var(--noq-cream);
    font-size: 24px;
    font-variant-numeric: tabular-nums;
}


/* =========================================
   ENTRY DETAILS
   ========================================= */

.queue-item-details strong {
    display: block;
    color: var(--noq-cream);
    font-size: 12px;
    overflow-wrap: anywhere;
}

.queue-item-details > div + div {
    margin-top: 7px;
}


/* =========================================
   STATUS
   ========================================= */

.queue-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 6px 12px;
    border-radius: 20px;

    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.queue-status.waiting {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.queue-status.called {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.queue-status.serving {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.queue-status.completed {
    background: var(--noq-cream);
    color: var(--noq-navy);
}

.queue-status.missed {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.queue-status.cancelled,
.queue-status.neutral {
    background: var(--noq-white);
    color: var(--noq-navy);
}


/* =========================================
   ACTIONS
   ========================================= */

.queue-item-action {
    display: flex;
    justify-content: flex-end;
    align-items: center;
}

.queue-item-action .noq-button {
    margin: 0;
    white-space: nowrap;
}

.queue-item-action .queue-description {
    color: var(--noq-cream);
    font-size: 12px;
    white-space: nowrap;
}


/* =========================================
   EMPTY STATE
   ========================================= */

.queue-empty {
    background: var(--noq-white);
    border: 1px solid var(--noq-sage);
    border-radius: var(--noq-radius);
    padding: 40px 25px;
    text-align: center;
}

.queue-empty h2 {
    color: var(--noq-navy);
    font-size: 23px;
    margin-bottom: 8px;
}

.queue-empty p {
    color: var(--noq-navy);
    font-size: 14px;
    margin-bottom: 20px;
}


/* =========================================
   RESPONSIVE DESIGN
   ========================================= */

@media (max-width: 1050px) {

    .queue-item-action {
        grid-column: 1 / -1;
        justify-content: flex-end;
        border-top: 1px solid rgba(250, 237, 219, .2);
        padding-top: 12px;
    }

}

@media (max-width: 768px) {

    .my-queue-page {
        padding: 18px;
    }

    .queue-summary {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .queue-history-item {
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .queue-item-service {
        grid-column: 1 / -1;
    }

    .queue-item-action {
        grid-column: 1 / -1;
    }

}

@media (max-width: 480px) {

    .my-queue-header {
        padding: 18px;
    }

    .my-queue-header h1 {
        font-size: 23px;
    }

    .my-queue-header > a {
        width: 100%;
        text-align: center;
    }

    .queue-summary {
        grid-template-columns: 1fr;
    }

    .queue-summary-card {
        padding: 13px 17px;
    }

    .queue-summary-card strong {
        font-size: 24px;
    }

    .queue-history-list .noq-card-content {
        padding: 16px;
    }

    .queue-history-item {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .queue-item-service,
    .queue-item-action {
        grid-column: auto;
    }

    .queue-item-action {
        justify-content: flex-start;
    }

    .queue-item-action .noq-button {
        width: 100%;
    }

}


/* =========================================
   QUEUE HISTORY - FINAL COMPACT DESIGN
   ========================================= */

/* Keep the list centered and prevent excessive width */

.my-queue-container {
    max-width: 1120px;
    width: 100%;
    margin: 0 auto;
}

.queue-history-list {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    width: 100%;
}

/* Compact reusable cards */

.queue-history-list .noq-card-wrapper {
    width: 100% !important;
    max-width: 1050px;
    height: auto !important;
    min-height: 0 !important;
    aspect-ratio: auto !important;
    --card-height: auto !important;
    overflow: hidden;
}

/* Remove the original absolute card positioning */

.queue-history-list .noq-card-content {
    position: relative !important;
    inset: auto !important;
    width: 100% !important;
    height: auto !important;
    min-height: 0 !important;
    padding: 16px 22px !important;
    display: block !important;
    overflow: visible !important;
}

/* Balanced column arrangement */

.queue-history-item {
    display: grid;

    grid-template-columns:
        minmax(150px, 1.3fr)
        minmax(95px, .65fr)
        minmax(165px, 1.15fr)
        minmax(105px, .7fr)
        minmax(130px, .9fr);

    align-items: center;
    gap: 12px;

    width: 100%;
    min-height: 76px;
}

/* Service */

.queue-item-service {
    min-width: 0;
}

.queue-item-service h2 {
    font-size: 16px;
    line-height: 1.35;
    margin-bottom: 4px;
}

.queue-item-service p {
    font-size: 12px;
    line-height: 1.4;
}

/* Queue number */

.queue-item-serial span,
.queue-item-details span {
    font-size: 11px;
    margin-bottom: 4px;
}

.queue-item-serial strong {
    font-size: 23px;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}

/* Entry information */

.queue-item-details {
    min-width: 0;
}

.queue-item-details > div + div {
    margin-top: 5px;
}

.queue-item-details strong {
    font-size: 11px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

/* Status alignment */

.queue-item-status {
    display: flex;
    justify-content: center;
    align-items: center;
}

.queue-status {
    white-space: nowrap;
}

/* Action alignment */

.queue-item-action {
    display: flex;
    justify-content: flex-end;
    align-items: center;
}

.queue-item-action .noq-button {
    margin: 0 !important;
    padding: 9px 12px;
    min-width: 115px;
    font-size: 12px;
    white-space: nowrap;
}

.queue-item-action .queue-description {
    font-size: 11px;
    white-space: nowrap;
}

/* Tablet */

@media (max-width: 850px) {

    .queue-history-list .noq-card-wrapper {
        max-width: 100%;
    }

    .queue-history-item {
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        padding: 3px;
    }

    .queue-item-service {
        grid-column: 1 / -1;
    }

    .queue-item-status {
        justify-content: flex-start;
    }

    .queue-item-action {
        grid-column: 1 / -1;
        justify-content: flex-start;
        padding-top: 10px;
        border-top: 1px solid rgba(250,237,219,.2);
    }
}

/* Mobile */

@media (max-width: 480px) {

    .queue-history-list .noq-card-content {
        padding: 15px !important;
    }

    .queue-history-item {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .queue-item-service,
    .queue-item-action {
        grid-column: auto;
    }

    .queue-item-action .noq-button {
        width: 100%;
    }
}

</style>


<main class="my-queue-page">

    <div class="my-queue-container">

        <!-- PAGE HEADER -->

        <section class="my-queue-header">

            <div>
                <h1>My Queue History</h1>

                <p>
                    View your queue entries, current status and previous visits.
                </p>
            </div>

            <a
                href="dashboard.php"
                class="noq-button noq-button-sage noq-button-medium"
            >
                Back to Dashboard
            </a>

        </section>


        <?php if ($totalEntries > 0): ?>

            <!-- QUEUE SUMMARY -->

            <section class="queue-summary">

                <div class="queue-summary-card">
                    <span>Total Queue Entries</span>
                    <strong><?= $totalEntries ?></strong>
                </div>

                <div class="queue-summary-card">
                    <span>Active Entries</span>
                    <strong><?= $activeEntries ?></strong>
                </div>

                <div class="queue-summary-card">
                    <span>Completed Visits</span>
                    <strong><?= $completedEntries ?></strong>
                </div>

            </section>


            <!-- QUEUE HISTORY LIST -->

            <section class="queue-history-list">

                <?php foreach ($queueHistory as $entry): ?>

                    <?php

                    $cardWidth = '100%';
                    $cardHeight = 'auto';

                    ob_start();

                    ?>

                    <div class="queue-history-item">

                        <!-- SERVICE AND BUSINESS -->

                        <div class="queue-item-service">

                            <h2>
                                <?= h($entry['service_name']) ?>
                            </h2>

                            <p>
                                <?= h($entry['business_name']) ?>
                            </p>

                        </div>


                        <!-- QUEUE NUMBER -->

                        <div class="queue-item-serial">

                            <span>Queue Number</span>

                            <strong>
                                #<?= h($entry['serial_number']) ?>
                            </strong>

                        </div>


                        <!-- ENTRY DETAILS -->

                        <div class="queue-item-details">

                            <div>
                                <span>Entry Type</span>

                                <strong>
                                    <?= h($entry['entry_type']) ?>
                                </strong>
                            </div>

                            <div>
                                <span>Joined At</span>

                                <strong>
                                    <?= h(date(
                                        'd M Y, h:i A',
                                        strtotime($entry['joined_at'])
                                    )) ?>
                                </strong>
                            </div>

                        </div>


                        <!-- STATUS -->

                        <div class="queue-item-status">

                            <span class="queue-status <?= h(
                                queueStatusClass($entry['entry_status'])
                            ) ?>">

                                <?= h(str_replace(
                                    '_',
                                    ' ',
                                    $entry['entry_status']
                                )) ?>

                            </span>

                        </div>


                        <!-- TRACK QUEUE RESTRICTION -->

                        <?php

                        // Only today's active queue entries can be tracked.
                        // Past queue entries must never show Track Queue.

                        $joinedDate = date(
                            'Y-m-d',
                            strtotime($entry['joined_at'])
                        );

                        $isToday = ($joinedDate === date('Y-m-d'));

                        $isActive = in_array(
                            $entry['entry_status'],
                            ['WAITING', 'CALLED', 'SERVING'],
                            true
                        );

                        ?>

                        <!-- ACTION -->

                        <div class="queue-item-action">

                            <?php if ($isToday && $isActive): ?>

                                <a
                                    href="track_queue.php?entry_id=<?= (int)$entry['entry_id'] ?>"
                                    class="noq-button noq-button-sage noq-button-medium"
                                >
                                    Track Queue
                                </a>

                            <?php elseif (!$isToday): ?>

                                <span class="queue-description">
                                    Queue Expired
                                </span>

                            <?php else: ?>

                                <span class="queue-description">
                                    <?= h($entry['entry_status']) ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <?php

                    $cardContent = ob_get_clean();

                    // Preserve reusable NoQ card component.
                    include __DIR__ . '/../includes/components/card.php';

                    ?>

                <?php endforeach; ?>

            </section>


        <?php else: ?>

            <!-- EMPTY STATE -->

            <section class="queue-empty">

                <h2>No Queue History Yet</h2>

                <p>
                    You haven't joined any queues yet.
                    Explore available businesses and join a queue
                    when you're ready.
                </p>

                <a
                    href="dashboard.php"
                    class="noq-button noq-button-sage noq-button-medium"
                >
                    Explore Businesses
                </a>

            </section>

        <?php endif; ?>

    </div>

</main>

</body>
</html>

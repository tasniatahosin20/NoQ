
<?php

session_start();
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$customerId = (int) $_SESSION['customer_id'];

$timezone = new DateTimeZone('Asia/Dhaka');
$now = new DateTimeImmutable('now', $timezone);

$today = $now->format('Y-m-d');
$currentDay = strtoupper($now->format('D'));
$currentTime = $now->format('H:i:s');


// ======================================
// 1. CSRF TOKEN
// ======================================

if (empty($_SESSION['join_queue_csrf'])) {
    $_SESSION['join_queue_csrf'] = bin2hex(random_bytes(32));
}

$message = "";


// ======================================
// 2. GET SERVICE ID
// ======================================

$serviceId = isset($_POST['service_id'])
    ? (int) $_POST['service_id']
    : (int) ($_GET['service_id'] ?? 0);

if ($serviceId <= 0) {
    header("Location: dashboard.php");
    exit;
}


// ======================================
// 3. GET SERVICE INFORMATION
// ======================================

$sql = "SELECT
            s.service_id,
            s.business_id,
            s.service_name,
            s.fee,
            b.business_name

        FROM service s

        JOIN business b
            ON s.business_id = b.business_id

        WHERE s.service_id = ?
        AND s.service_status = 'ACTIVE'
        AND b.approval_status = 'APPROVED'
        AND b.business_status = 'ACTIVE'

        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute([$serviceId]);

$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header("Location: dashboard.php");
    exit;
}


// ======================================
// 4. CHECK BUSINESS OPERATING HOURS
// ======================================

$sql = "SELECT
            opening_time,
            closing_time,
            is_closed

        FROM business_hours

        WHERE business_id = ?
        AND day_of_week = ?";

$stmt = $conn->prepare($sql);

$stmt->execute([
    $service['business_id'],
    $currentDay
]);

$hours = $stmt->fetch(PDO::FETCH_ASSOC);

$canJoin = false;

if (!$hours) {

    $message = "Business operating hours have not been configured.";

} elseif ((int) $hours['is_closed'] === 1) {

    $message = "The business is closed today.";

} elseif (
    empty($hours['opening_time']) ||
    empty($hours['closing_time'])
) {

    $message = "Business operating hours are incomplete.";

} elseif ($currentTime < $hours['opening_time']) {

    $message = "The business has not opened yet.";

} elseif ($currentTime >= $hours['closing_time']) {

    $message = "The business is closed for today.";

} else {

    $canJoin = true;

}


// ======================================
// 5. CHECK TODAY'S QUEUE
// ======================================

$queue = null;

if ($canJoin) {

    $sql = "SELECT
                queue_id,
                queue_status

            FROM queue

            WHERE business_id = ?
            AND service_id = ?
            AND queue_date = ?

            ORDER BY queue_id DESC
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $service['business_id'],
        $serviceId,
        $today
    ]);

    $queue = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$queue) {

        $canJoin = false;
        $message = "No queue is available for this service today.";

    } elseif ($queue['queue_status'] === 'PAUSED') {

        $canJoin = false;
        $message = "The queue is temporarily paused.";

    } elseif ($queue['queue_status'] === 'CLOSED') {

        $canJoin = false;
        $message = "The queue is closed.";

    } elseif ($queue['queue_status'] !== 'OPEN') {

        $canJoin = false;
        $message = "The queue is currently unavailable.";

    }

}


// ======================================
// 6. HANDLE JOIN REQUEST
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canJoin) {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['join_queue_csrf'], $token)
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        try {

            $conn->beginTransaction();


            // LOCK AND VERIFY QUEUE

            $sql = "SELECT queue_id

                    FROM queue

                    WHERE queue_id = ?
                    AND business_id = ?
                    AND service_id = ?
                    AND queue_status = 'OPEN'
                    AND queue_date = ?

                    FOR UPDATE";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $queue['queue_id'],
                $service['business_id'],
                $serviceId,
                $today
            ]);

            $lockedQueue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$lockedQueue) {
                throw new Exception(
                    "The queue is no longer available."
                );
            }

            $queueId = (int) $lockedQueue['queue_id'];


            // PREVENT DUPLICATE ACTIVE ENTRIES

            $sql = "SELECT
                        qe.entry_id,
                        p.payment_id,
                        p.payment_status

                    FROM queue_entry qe

                    LEFT JOIN payment p
                        ON p.payment_id = (

                            SELECT p2.payment_id

                            FROM payment p2

                            WHERE p2.entry_id = qe.entry_id

                            ORDER BY p2.payment_id DESC
                            LIMIT 1
                        )

                    WHERE qe.queue_id = ?
                    AND qe.customer_id = ?

                    AND qe.entry_status IN (
                        'WAITING',
                        'CALLED',
                        'SERVING'
                    )

                    ORDER BY qe.entry_id DESC
                    LIMIT 1

                    FOR UPDATE";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $queueId,
                $customerId
            ]);

            $existingEntry = $stmt->fetch(PDO::FETCH_ASSOC);


            if ($existingEntry) {

                $conn->commit();

                if ($existingEntry['payment_status'] === 'PAID') {

                    header(
                        "Location: track_queue.php?entry_id=" .
                        (int) $existingEntry['entry_id']
                    );

                    exit;

                } elseif (
                    in_array(
                        $existingEntry['payment_status'],
                        ['PENDING', 'FAILED'],
                        true
                    ) &&
                    !empty($existingEntry['payment_id'])
                ) {

                    header(
                        "Location: payment.php?id=" .
                        (int) $existingEntry['payment_id']
                    );

                    exit;

                } else {

                    $message = "You already have an active queue entry. Please contact the business.";

                }

            } else {


                // GENERATE NEXT SERIAL NUMBER

                $sql = "SELECT COALESCE(MAX(serial_number), 0) + 1

                        FROM queue_entry

                        WHERE queue_id = ?";

                $stmt = $conn->prepare($sql);
                $stmt->execute([$queueId]);

                $serial = (int) $stmt->fetchColumn();


                // CREATE QUEUE ENTRY

                $sql = "INSERT INTO queue_entry

                        (
                            queue_id,
                            customer_id,
                            service_id,
                            serial_number,
                            queue_position,
                            entry_type,
                            entry_status
                        )

                        VALUES (?, ?, ?, ?, ?, 'REMOTE', 'WAITING')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $queueId,
                    $customerId,
                    $serviceId,
                    $serial,
                    $serial
                ]);

                $entryId = (int) $conn->lastInsertId();


                // CREATE PENDING PAYMENT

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

                        VALUES (?, ?, NULL, ?, ?, 'ONLINE', 'PENDING')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $customerId,
                    (int) $service['business_id'],
                    $entryId,
                    (float) $service['fee']
                ]);

                $paymentId = (int) $conn->lastInsertId();


                // COMMIT TRANSACTION

                $conn->commit();

                $_SESSION['join_queue_csrf'] =
                    bin2hex(random_bytes(32));

                header(
                    "Location: payment.php?id=" . $paymentId
                );

                exit;

            }

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log("Join queue error: " . $e->getMessage());

            $message = "We couldn't process your request. Please try again.";

        }

    }

}


// ======================================
// 7. REUSABLE HEADER
// ======================================

$pageTitle = 'Join Queue - NoQ';

require_once __DIR__ . '/../includes/header.php';


// ======================================
// 8. REUSABLE BACK BUTTON
// ======================================

$buttonText = 'Back to Services';
$buttonHref = 'services.php?business_id=' . (int) $service['business_id'];
$buttonSize = 'medium';

ob_start();

include __DIR__ . '/../includes/components/button-sage.php';

$backButton = ob_get_clean();

?>


<style>

/* =========================================
   JOIN QUEUE PAGE
   ========================================= */

.join-page {
    min-height: calc(100vh - 20px);
    width: 100%;

    background: var(--noq-cream);

    padding: 30px 20px;

    display: flex;
    align-items: center;
    justify-content: center;
}

.join-container {
    width: 100%;
    max-width: 760px;
    margin: 0 auto;
}


/* =========================================
   HEADING
   ========================================= */

.join-heading {
    text-align: center;
    margin-bottom: 25px;
}

.join-heading h1 {
    font-size: 30px;
    color: var(--noq-navy);
    margin-bottom: 7px;
}

.join-heading p {
    font-size: 15px;
    color: var(--noq-navy);
    opacity: 0.8;
}


/* =========================================
   FIX REUSABLE CARD DIMENSIONS
   ========================================= */

/*
   Important:
   Override the absolute positioning and overflow
   from the global reusable card stylesheet.
*/

.join-card .noq-card-wrapper {

    width: 100% !important;

    height: auto !important;
    min-height: 0 !important;

    overflow: hidden;

    display: block;

    background: var(--noq-navy);

}

.join-card .noq-card-content {

    position: relative !important;

    inset: auto !important;

    width: 100%;
    height: auto !important;

    min-height: 0 !important;

    overflow: visible !important;

    display: flex;
    flex-direction: column;

    align-items: stretch;
    justify-content: flex-start;

    gap: 18px;

    padding: 30px;

    border-radius: calc(var(--noq-radius) - 2px);

    background: var(--noq-navy);
    color: var(--noq-cream);

}


/* =========================================
   CARD CONTENT
   ========================================= */

.join-business-name {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: 0.8;
}

.join-service-name {
    color: var(--noq-cream);

    font-size: 26px;
    font-weight: 700;

    line-height: 1.35;

    overflow-wrap: anywhere;
}

.join-divider {
    width: 100%;
    height: 1px;

    background: rgba(250, 237, 219, 0.25);
}


/* =========================================
   SERVICE INFORMATION
   ========================================= */

.join-details {
    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 14px;
}

.join-detail {

    background: rgba(250, 237, 219, 0.09);

    border: 1px solid rgba(250, 237, 219, 0.2);

    border-radius: 10px;

    padding: 17px;

}

.join-detail-label {

    display: block;

    color: var(--noq-cream);

    opacity: 0.8;

    font-size: 13px;

    margin-bottom: 5px;

}

.join-detail-value {

    display: block;

    color: var(--noq-cream);

    font-size: 21px;

    font-weight: 700;

    font-variant-numeric: tabular-nums;

    overflow-wrap: anywhere;

}


/* =========================================
   QUEUE AVAILABILITY
   ========================================= */

.join-availability {

    padding: 16px 18px;

    border-radius: 10px;

    font-size: 14px;

    line-height: 1.6;

}

.join-availability.available {

    background: var(--noq-sage);

    color: var(--noq-cream);

}

.join-availability.unavailable {

    background: var(--noq-orange);

    color: var(--noq-cream);

}

.join-availability strong {

    display: block;

    font-size: 15px;

    margin-bottom: 3px;

    color: var(--noq-cream);

}


/* =========================================
   INFORMATION TEXT
   ========================================= */

.join-info {

    color: var(--noq-cream);

    font-size: 13px;

    line-height: 1.7;

}


/* =========================================
   CONFIRM BUTTON
   ========================================= */

.join-submit {

    display: flex;

    align-items: center;
    justify-content: center;

    width: 100%;

    min-height: 54px;

    padding: 14px 20px;

    border: 2px solid var(--noq-sage);

    border-radius: 8px;

    background: var(--noq-sage);

    color: var(--noq-cream);

    font-family: var(--noq-font);

    font-size: 15px;

    font-weight: 700;

    cursor: pointer;

    transition: all 0.25s ease;

}

.join-submit:hover {

    background: var(--noq-orange);

    border-color: var(--noq-orange);

    color: var(--noq-cream);

    transform: translateY(-2px);

    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);

}

.join-submit:disabled {

    opacity: 0.65;

    cursor: wait;

    transform: none;

}


/* =========================================
   ERROR MESSAGE
   ========================================= */

.join-error {

    padding: 13px 16px;

    background: rgba(252, 129, 24, 0.15);

    border-left: 4px solid var(--noq-orange);

    border-radius: 8px;

    color: var(--noq-cream);

    font-size: 13px;

    line-height: 1.6;

}


/* =========================================
   ACTIONS
   ========================================= */

.join-actions {

    display: flex;

    flex-direction: column;

    gap: 14px;

}

.join-back {

    display: flex;

    justify-content: center;

    margin-top: 3px;

}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 600px) {

    .join-page {

        padding: 22px 14px;

        align-items: flex-start;

    }

    .join-heading h1 {

        font-size: 25px;

    }

    .join-heading p {

        font-size: 13px;

    }

    .join-card .noq-card-content {

        padding: 21px;

        gap: 15px;

    }

    .join-service-name {

        font-size: 22px;

    }

    .join-details {

        grid-template-columns: 1fr;

    }

    .join-detail {

        padding: 14px;

    }

}


/* =========================================
   ACCESSIBILITY
   ========================================= */

@media (prefers-reduced-motion: reduce) {

    .join-submit {
        transition: none;
    }

}

</style>


<main class="join-page">

    <div class="join-container">


        <!-- PAGE HEADING -->

        <div class="join-heading">

            <h1>Join Today's Queue</h1>

            <p>
                Confirm your service and secure your place in line.
            </p>

        </div>


        <!-- REUSABLE CARD -->

        <div class="join-card">

            <?php

            ob_start();

            ?>


            <p class="join-business-name">

                <?= htmlspecialchars(
                    $service['business_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </p>


            <h2 class="join-service-name">

                <?= htmlspecialchars(
                    $service['service_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </h2>


            <div class="join-divider"></div>


            <!-- SERVICE DETAILS -->

            <div class="join-details">

                <div class="join-detail">

                    <span class="join-detail-label">
                        Service Fee
                    </span>

                    <span class="join-detail-value">
                        ৳<?= number_format((float) $service['fee'], 2) ?>
                    </span>

                </div>


                <div class="join-detail">

                    <span class="join-detail-label">
                        Queue Date
                    </span>

                    <span class="join-detail-value">
                        <?= $now->format('d M Y') ?>
                    </span>

                </div>

            </div>


            <div class="join-divider"></div>


            <!-- QUEUE STATUS -->

            <?php if ($canJoin): ?>

                <div class="join-availability available">

                    <strong>Queue Available</strong>

                    You can join this service's queue now.

                </div>

            <?php else: ?>

                <div class="join-availability unavailable">

                    <strong>Queue Unavailable</strong>

                    <?= htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>


            <!-- CONFIRMATION -->

            <?php if ($canJoin): ?>

                <p class="join-info">

                    By confirming, a queue entry will be created
                    and a pending online payment will be generated.

                </p>


                <?php if ($message !== ''): ?>

                    <div class="join-error">
                        <?= htmlspecialchars(
                            $message,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                <?php endif; ?>


                <form
                    action="join_queue.php"
                    method="POST"
                    id="joinQueueForm"
                    class="join-actions"
                >

                    <input
                        type="hidden"
                        name="service_id"
                        value="<?= $serviceId ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['join_queue_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <button
                        type="submit"
                        class="join-submit"
                        id="joinSubmitButton"
                    >
                        Confirm and Join Queue
                    </button>

                </form>

            <?php endif; ?>


            <!-- BACK BUTTON -->

            <div class="join-back">

                <?= $backButton ?>

            </div>


            <?php

            $cardContent = ob_get_clean();

            $cardWidth = '100%';
            $cardHeight = 'auto';

            include __DIR__ . '/../includes/components/card.php';

            ?>

        </div>

    </div>

</main>


<script>

/* =========================================
   FORM LOADING FEEDBACK
   ========================================= */

const joinForm = document.getElementById('joinQueueForm');

if (joinForm) {

    joinForm.addEventListener('submit', function () {

        const submitButton = document.getElementById(
            'joinSubmitButton'
        );

        if (submitButton) {

            submitButton.disabled = true;

            submitButton.textContent =
                'Processing your request...';

        }

    });

}

</script>

</body>
</html>

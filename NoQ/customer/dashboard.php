
<?php

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/../patterns/proxy/LoginAccessProxy.php";

$conn = Database::getInstance()->getConnection();

// ======================================
// 1. CUSTOMER ACCESS PROTECTION
// ======================================

$accessProxy = new LoginAccessProxy($conn);
$accessProxy->protect('customer');

$customerId = (int) $_SESSION['customer_id'];


// ======================================
// 2. GET UNREAD NOTIFICATION COUNT
// ======================================

$sql = "SELECT COUNT(*)
        FROM notification
        WHERE customer_id = ?
        AND is_read = 0";

$stmt = $conn->prepare($sql);
$stmt->execute([$customerId]);

$unreadCount = (int) $stmt->fetchColumn();


// ======================================
// 3. GET CURRENT DAY AND TIME
// ======================================

date_default_timezone_set('Asia/Dhaka');

$timezone = new DateTimeZone('Asia/Dhaka');
$now = new DateTimeImmutable('now', $timezone);

$currentDay = strtoupper($now->format('D'));
$currentTime = $now->format('H:i:s');


// ======================================
// 4. GET APPROVED AND ACTIVE BUSINESSES
// ======================================

$sql = "SELECT
            b.business_id,
            b.business_name,
            bh.opening_time,
            bh.closing_time,
            bh.is_closed

        FROM business b

        LEFT JOIN business_hours bh
            ON bh.business_id = b.business_id
            AND bh.day_of_week = ?

        WHERE b.business_status = 'ACTIVE'
        AND b.approval_status = 'APPROVED'

        ORDER BY b.business_name";

$stmt = $conn->prepare($sql);
$stmt->execute([$currentDay]);

$allBusinesses = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ======================================
// 5. CHECK BUSINESS OPEN/CLOSED STATUS
// ======================================

$businesses = [];

foreach ($allBusinesses as $business) {

    $isOpen = false;

    if (
        $business['opening_time'] !== null &&
        $business['closing_time'] !== null &&
        (int)$business['is_closed'] !== 1
    ) {

        if (
            $currentTime >= $business['opening_time'] &&
            $currentTime < $business['closing_time']
        ) {
            $isOpen = true;
        }
    }

    $business['is_open_now'] = $isOpen;

    $businesses[] = $business;
}


// ======================================
// 6. HELPER
// ======================================

function h($value) {

    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}


// ======================================
// 7. REUSABLE BUTTON RENDERER
// ======================================

$renderButton = function (
    $text,
    $href,
    $color = 'sage',
    $size = 'medium'
) {

    $buttonText = $text;
    $buttonHref = $href;
    $buttonSize = $size;

    ob_start();

    if ($color === 'orange') {

        require __DIR__ .
            '/../includes/components/button-orange.php';

    } else {

        require __DIR__ .
            '/../includes/components/button-sage.php';

    }

    return ob_get_clean();

};


// ======================================
// 8. REUSABLE CARD RENDERER
// ======================================

$renderCard = function ($content, $height = '250px') {

    $cardWidth = '100%';
    $cardHeight = $height;
    $cardContent = $content;

    ob_start();

    require __DIR__ .
        '/../includes/components/card.php';

    return ob_get_clean();

};


// ======================================
// 9. PAGE HEADER
// ======================================

$pageTitle = 'Customer Dashboard - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>


<style>

/* =========================================
   CUSTOMER DASHBOARD
   ========================================= */

.customer-dashboard {
    min-height: 100vh;
    background: var(--noq-cream);
    padding: 25px 30px;
}

.customer-dashboard-inner {
    width: 100%;
    max-width: 1500px;
    margin: 0 auto;
}


/* =========================================
   WELCOME SECTION
   ========================================= */

.customer-welcome {
    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 16px;
    padding: 25px 30px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;

    margin-bottom: 22px;

    box-shadow: var(--noq-shadow);
}

.customer-welcome h1 {
    color: var(--noq-cream);
    font-size: 28px;
    margin-bottom: 5px;
}

.customer-welcome p {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: 0.9;
}

.customer-welcome-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    flex-wrap: wrap;
}


/* =========================================
   QUICK NAVIGATION
   ALL BUTTONS SAGE GREEN
   ========================================= */

.customer-quick-links {
    display: grid;

    grid-template-columns: repeat(
        5,
        minmax(0, 1fr)
    );

    gap: 14px;

    margin-bottom: 28px;
}

.customer-quick-link {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    min-height: 65px;
    padding: 12px;

    background: var(--noq-sage);
    color: var(--noq-cream);

    border: 1px solid var(--noq-sage);
    border-radius: 10px;

    font-size: 14px;
    font-weight: 700;

    text-align: center;

    transition: 0.25s ease;
}

.customer-quick-link:hover {
    background: var(--noq-navy);
    border-color: var(--noq-navy);
    color: var(--noq-cream);

    transform: translateY(-2px);
}

.customer-quick-link:focus-visible {
    outline: 3px solid var(--noq-orange);
    outline-offset: 3px;
}


/* =========================================
   NOTIFICATION COUNT
   ========================================= */

.customer-notification-count {
    background: var(--noq-orange);
    color: var(--noq-cream);

    min-width: 23px;
    height: 23px;

    padding: 0 6px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    border-radius: 50%;

    font-size: 12px;
    font-weight: 700;

    font-variant-numeric: tabular-nums;
}


/* =========================================
   SECTION HEADING
   ========================================= */

.customer-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 15px;

    margin-bottom: 18px;
}

.customer-section-heading h2 {
    color: var(--noq-navy);
    font-size: 25px;
    margin-bottom: 4px;
}

.customer-section-heading p {
    color: var(--noq-navy);
    font-size: 14px;
    opacity: 0.8;
}


/* =========================================
   BUSINESS GRID
   ========================================= */

.customer-business-grid {
    display: grid;

    grid-template-columns: repeat(
        auto-fit,
        minmax(260px, 1fr)
    );

    gap: 20px;
}

.customer-business-card {
    min-width: 0;
}

.customer-business-card .noq-card-content {
    justify-content: center;
    align-items: flex-start;
    text-align: left;

    gap: 9px;
    padding: 24px;
}

.customer-business-card h3 {
    color: var(--noq-cream);
    font-size: 21px;
    font-weight: 700;
}

.customer-business-card p {
    color: var(--noq-cream);
    font-size: 13px;
    line-height: 1.6;
}


/* =========================================
   BUSINESS AVAILABILITY
   ========================================= */

.customer-business-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;

    padding: 6px 12px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 700;
}

.customer-business-status.open {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.customer-business-status.closed {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.customer-business-hours {
    margin-top: 3px;
}

.customer-business-hours strong {
    color: var(--noq-cream);
}

.customer-business-action {
    margin-top: 8px;
}


/* =========================================
   EMPTY STATE
   ========================================= */

.customer-empty-state {
    background: var(--noq-white);
    border: 1px solid var(--noq-sage);

    border-radius: 12px;

    padding: 35px 20px;

    text-align: center;
}

.customer-empty-state h3 {
    color: var(--noq-navy);
    font-size: 20px;
    margin-bottom: 8px;
}

.customer-empty-state p {
    color: var(--noq-navy);
    font-size: 14px;
}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 1100px) {

    .customer-quick-links {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

}

@media (max-width: 900px) {

    .customer-quick-links {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 768px) {

    .customer-dashboard {
        padding: 18px;
    }

    .customer-welcome {
        flex-direction: column;
        align-items: flex-start;
        padding: 22px;
    }

    .customer-welcome h1 {
        font-size: 24px;
    }

    .customer-welcome-actions {
        justify-content: flex-start;
        width: 100%;
    }

    .customer-section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .customer-business-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 550px) {

    .customer-dashboard {
        padding: 13px;
    }

    .customer-quick-links {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .customer-quick-link {
        font-size: 12px;
        min-height: 58px;
    }

    .customer-business-grid {
        grid-template-columns: 1fr;
    }

    .customer-welcome-actions {
        align-items: flex-start;
    }

}

</style>


<main class="customer-dashboard">

    <div class="customer-dashboard-inner">


        <!-- =================================
             WELCOME SECTION
        ================================== -->

        <section class="customer-welcome">

            <div>

                <h1>
                    Welcome,
                    <?= h($_SESSION['customer_name'] ?? 'Customer') ?>!
                </h1>

                <p>
                    Find a business, book a service and manage your queue.
                </p>

            </div>

            <div class="customer-welcome-actions">

                <?= $renderButton(
                    'Logout',
                    'logout.php',
                    'orange',
                    'medium'
                ) ?>

            </div>

        </section>


        <!-- =================================
             QUICK NAVIGATION
        ================================== -->

        <nav class="customer-quick-links">

            <a
                href="notifications.php"
                class="customer-quick-link"
            >
                My Notifications

                <?php if ($unreadCount > 0): ?>

                    <span class="customer-notification-count">
                        <?= $unreadCount ?>
                    </span>

                <?php endif; ?>

            </a>


            <a
                href="my_appointments.php"
                class="customer-quick-link"
            >
                My Appointments
            </a>


            <a
                href="my_queue.php"
                class="customer-quick-link"
            >
                My Queue History
            </a>


            <a
                href="payment_history.php"
                class="customer-quick-link"
            >
                Payment History
            </a>


            <a
                href="reports.php"
                class="customer-quick-link"
            >
                Submit a Complaint
            </a>

        </nav>


        <!-- =================================
             AVAILABLE BUSINESSES
        ================================== -->

        <section>

            <div class="customer-section-heading">

                <div>

                    <h2>Find a Business</h2>

                    <p>
                        Explore approved businesses and their available services.
                    </p>

                </div>

            </div>


            <?php if (count($businesses) > 0): ?>

                <div class="customer-business-grid">

                    <?php foreach ($businesses as $business): ?>

                        <?php

                        $businessContent = '

                            <h3>' .
                                h($business['business_name']) .
                            '</h3>

                        ';

                        if (
                            $business['opening_time'] !== null &&
                            $business['closing_time'] !== null &&
                            (int)$business['is_closed'] !== 1
                        ) {

                            $openingTime = date(
                                'h:i A',
                                strtotime($business['opening_time'])
                            );

                            $closingTime = date(
                                'h:i A',
                                strtotime($business['closing_time'])
                            );

                            $businessContent .= '

                                <div class="customer-business-hours">

                                    <p>
                                        <strong>Opens:</strong>
                                        ' . h($openingTime) . '
                                    </p>

                                    <p>
                                        <strong>Closes:</strong>
                                        ' . h($closingTime) . '
                                    </p>

                                </div>

                            ';

                        } else {

                            $businessContent .= '

                                <p>
                                    Operating hours unavailable for today.
                                </p>

                            ';

                        }


                        if ($business['is_open_now']) {

                            $businessContent .= '

                                <span class="customer-business-status open">
                                    Open Now
                                </span>

                            ';

                        } else {

                            $businessContent .= '

                                <span class="customer-business-status closed">
                                    Closed Now
                                </span>

                            ';

                        }


                        $businessContent .= '

                            <div class="customer-business-action">

                                ' . $renderButton(
                                    'View Services',
                                    'services.php?business_id=' .
                                    (int)$business['business_id'],
                                    'sage',
                                    'medium'
                                ) . '

                            </div>

                        ';

                        ?>

                        <div class="customer-business-card">

                            <?= $renderCard(
                                $businessContent,
                                '260px'
                            ) ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="customer-empty-state">

                    <h3>No Businesses Available</h3>

                    <p>
                        There are currently no active and approved businesses.
                        Please check again later.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>


<!-- =================================
     AUTOMATIC NOTIFICATION POPUP
================================== -->

<?php include __DIR__ . '/notification_popup.php'; ?>


</body>
</html>

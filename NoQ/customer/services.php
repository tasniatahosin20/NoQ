
<?php

session_start();

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../patterns/proxy/LoginAccessProxy.php';

$conn = Database::getInstance()->getConnection();



// 1. CUSTOMER ACCESS PROTECTION


$accessProxy = new LoginAccessProxy($conn);
$accessProxy->protect('customer');

date_default_timezone_set('Asia/Dhaka');



// 2. HELPER


function h($value): string {

    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}



// 3. GET BUSINESS ID


$businessId = isset($_GET['business_id'])
    ? (int)$_GET['business_id']
    : 0;

if ($businessId <= 0) {
    header("Location: dashboard.php");
    exit;
}



// 4. GET BUSINESS DETAILS


$sql = "SELECT
            business_id,
            business_name

        FROM business

        WHERE business_id = ?
          AND business_status = 'ACTIVE'
          AND approval_status = 'APPROVED'

        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);

$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$business) {
    header("Location: dashboard.php");
    exit;
}



// 5. CHECK ADVANCE BOOKING COLUMN


$columnCheck = $conn->query(
    "SHOW COLUMNS FROM service LIKE 'advance_booking_days'"
);

$hasAdvanceBookingDays = $columnCheck->fetch(PDO::FETCH_ASSOC);



// 6. GET ACTIVE SERVICES


$sql = "SELECT
            s.*,

            (
                SELECT q.queue_status

                FROM queue q

                WHERE q.business_id = s.business_id
                  AND q.queue_date = CURDATE()
                  AND (
                        q.service_id = s.service_id
                        OR q.service_id IS NULL
                  )

                ORDER BY
                    CASE
                        WHEN q.service_id = s.service_id THEN 0
                        ELSE 1
                    END

                LIMIT 1

            ) AS today_queue_status

        FROM service s

        WHERE s.business_id = ?
          AND s.service_status = 'ACTIVE'

        ORDER BY s.service_name ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);

$services = $stmt->fetchAll(PDO::FETCH_ASSOC);



// 7. REUSABLE BUTTON RENDERER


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



// 8. REUSABLE CARD RENDERER


$renderCard = function ($content, $height = 'auto') {

    $cardWidth = '100%';
    $cardHeight = $height;
    $cardContent = $content;

    ob_start();

    require __DIR__ .
        '/../includes/components/card.php';

    return ob_get_clean();

};



// 9. PAGE HEADER


$pageTitle = h($business['business_name']) . ' - Services';

require_once __DIR__ . '/../includes/header.php';

?>


<style>

/* =========================================
   NOQ CUSTOMER SERVICES
   ========================================= */

.services-page {
    min-height: 100vh;
    background: var(--noq-cream);
    padding: 26px 30px;
}

.services-container {
    width: 100%;
    max-width: 1450px;
    margin: 0 auto;
}


/* =========================================
   BUSINESS HEADER
   ========================================= */

.services-header {
    background: var(--noq-navy);
    color: var(--noq-cream);

    padding: 25px 30px;

    border-radius: 15px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 20px;
    flex-wrap: wrap;

    margin-bottom: 25px;

    box-shadow: var(--noq-shadow);
}

.services-header h1 {
    color: var(--noq-cream);
    font-size: 28px;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.services-header p {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: 0.9;
}

.services-header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}


/* =========================================
   SECTION HEADING
   ========================================= */

.services-section-heading {
    margin-bottom: 20px;
}

.services-section-heading h2 {
    color: var(--noq-navy);
    font-size: 25px;
    margin-bottom: 5px;
}

.services-section-heading p {
    color: var(--noq-navy);
    font-size: 14px;
    opacity: 0.8;
}


/* =========================================
   SERVICE GRID
   ========================================= */

.services-grid {
    display: grid;

    grid-template-columns: repeat(
        auto-fit,
        minmax(280px, 1fr)
    );

    gap: 22px;

    align-items: stretch;
}


/* =========================================
   SERVICE CARD
   ========================================= */

.services-grid .noq-card-wrapper {
    --card-height: 100% !important;

    width: 100%;
    height: 100%;
    min-height: 310px;
}

.services-grid .noq-card-content {
    position: relative;
    inset: auto;

    width: 100%;
    height: 100%;
    min-height: 310px;

    padding: 24px;

    display: flex;
    flex-direction: column;

    align-items: flex-start;
    justify-content: space-between;

    text-align: left;

    gap: 12px;

    overflow: visible;
}

.service-card-info {
    width: 100%;
}

.service-card-info h3 {
    color: var(--noq-cream);
    font-size: 21px;
    margin-bottom: 10px;
    overflow-wrap: anywhere;
}

.service-description {
    color: var(--noq-cream);
    font-size: 13px;
    line-height: 1.7;
    opacity: 0.9;
    margin-bottom: 16px;
    overflow-wrap: anywhere;
}

.service-details {
    display: grid;
    gap: 9px;
}

.service-detail {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;

    color: var(--noq-cream);
    font-size: 13px;
}

.service-detail strong {
    color: var(--noq-cream);
    font-weight: 700;
}

.service-detail span {
    color: var(--noq-cream);
    text-align: right;
    font-variant-numeric: tabular-nums;
}


/* =========================================
   QUEUE STATUS
   ========================================= */

.service-queue-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;

    padding: 7px 12px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 700;

    margin-top: 17px;
}

.service-queue-status.open {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.service-queue-status.unavailable {
    background: var(--noq-orange);
    color: var(--noq-cream);
}


/* =========================================
   SERVICE ACTIONS
   ========================================= */

.service-actions {
    width: 100%;

    display: flex;
    flex-wrap: wrap;

    gap: 10px;

    margin-top: 15px;
}

.service-actions .noq-button {
    margin: 0;
}

.service-disabled-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 11px 16px;

    border: 1px solid rgba(250, 237, 219, 0.45);
    border-radius: 8px;

    color: var(--noq-cream);
    background: rgba(250, 237, 219, 0.12);

    font-size: 12px;
    font-weight: 700;

    cursor: not-allowed;
    opacity: 0.8;
}


/* =========================================
   EMPTY STATE
   ========================================= */

.services-empty {
    background: var(--noq-white);

    border: 1px solid var(--noq-sage);
    border-radius: 13px;

    padding: 40px 25px;

    text-align: center;
}

.services-empty h3 {
    color: var(--noq-navy);
    font-size: 21px;
    margin-bottom: 8px;
}

.services-empty p {
    color: var(--noq-navy);
    font-size: 14px;
}


/* =========================================
   BOTTOM NAVIGATION
   ========================================= */

.services-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 15px;

    margin-top: 28px;
    padding-top: 20px;

    border-top: 1px solid rgba(12, 68, 97, 0.2);
}

.services-bottom a {
    color: var(--noq-navy);
    font-size: 13px;
    font-weight: 700;
}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 768px) {

    .services-page {
        padding: 18px;
    }

    .services-header {
        padding: 22px;
    }

    .services-header h1 {
        font-size: 24px;
    }

    .services-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 550px) {

    .services-page {
        padding: 12px;
    }

    .services-grid {
        grid-template-columns: 1fr;
    }

    .services-grid .noq-card-content {
        padding: 20px;
    }

    .service-actions {
        flex-direction: column;
    }

    .service-actions .noq-button,
    .service-disabled-button {
        width: 100%;
    }

    .services-bottom {
        flex-direction: column;
        align-items: flex-start;
    }

}

</style>


<main class="services-page">

    <div class="services-container">


        <!-- =================================
             BUSINESS HEADER
        ================================== -->

        <section class="services-header">

            <div>

                <h1>
                    <?= h($business['business_name']) ?>
                </h1>

                <p>
                    Explore services and choose how you want to visit.
                </p>

            </div>

            <div class="services-header-actions">

                <?= $renderButton(
                    'Back to Businesses',
                    'dashboard.php',
                    'sage',
                    'medium'
                ) ?>

            </div>

        </section>


        <!-- =================================
             AVAILABLE SERVICES
        ================================== -->

        <section>

            <div class="services-section-heading">

                <h2>Available Services</h2>

                <p>
                    Select a service to join today's queue
                    or reserve an appointment.
                </p>

            </div>


            <?php if (count($services) > 0): ?>

                <div class="services-grid">

                    <?php foreach ($services as $service): ?>

                        <?php

                        // Advance booking days

                        $advanceDays = 7;

                        if ($hasAdvanceBookingDays) {

                            $advanceDays = max(
                                0,
                                (int)($service['advance_booking_days'] ?? 7)
                            );

                        }


                        // Queue status

                        $queueStatus = $service['today_queue_status'];

                        $queueOpen = ($queueStatus === 'OPEN');


                        // Service details

                        $serviceContent = '

                            <div class="service-card-info">

                                <h3>' .
                                    h($service['service_name']) .
                                '</h3>

                                <p class="service-description">' .
                                    h(
                                        $service['description']
                                        ?? 'Service details are not available.'
                                    ) .
                                '</p>

                                <div class="service-details">

                                    <div class="service-detail">

                                        <strong>Service Fee</strong>

                                        <span>' .
                                            number_format(
                                                (float)$service['fee'],
                                                2
                                            ) .
                                        '</span>

                                    </div>

                                    <div class="service-detail">

                                        <strong>Duration</strong>

                                        <span>' .
                                            (int)$service['estimated_duration'] .
                                            ' minutes' .
                                        '</span>

                                    </div>

                                    <div class="service-detail">

                                        <strong>Advance Booking</strong>

                                        <span>' .
                                            $advanceDays .
                                            ' days' .
                                        '</span>

                                    </div>

                                </div>

                            ';


                        // Queue availability indicator

                        if ($queueOpen) {

                            $serviceContent .= '

                                <span class="service-queue-status open">
                                    Today\'s Queue Open
                                </span>

                            ';

                        } else {

                            $serviceContent .= '

                                <span class="service-queue-status unavailable">
                                    Today\'s Queue Unavailable
                                </span>

                            ';

                        }


                        $serviceContent .= '</div>';


                        // Action buttons

                        $serviceContent .= '

                            <div class="service-actions">

                        ';


                        if ($queueOpen) {

                            $serviceContent .= $renderButton(
                                'Join Today\'s Queue',
                                'join_queue.php?service_id=' .
                                (int)$service['service_id'],
                                'sage',
                                'medium'
                            );

                        } else {

                            $serviceContent .= '

                                <span class="service-disabled-button">
                                    Queue Unavailable
                                </span>

                            ';

                        }


                        $serviceContent .= $renderButton(
                            'Book Appointment',
                            'book_appointment.php?service_id=' .
                            (int)$service['service_id'],
                            'orange',
                            'medium'
                        );


                        $serviceContent .= '</div>';

                        ?>

                        <article class="service-card">

                            <?= $renderCard(
                                $serviceContent,
                                '100%'
                            ) ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="services-empty">

                    <h3>No Services Available</h3>

                    <p>
                        This business has not added any active services yet.
                        Please check again later.
                    </p>

                    <br>

                    <?= $renderButton(
                        'Back to Businesses',
                        'dashboard.php',
                        'sage',
                        'medium'
                    ) ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- =================================
             BOTTOM NAVIGATION
        ================================== -->

        <div class="services-bottom">

            <a href="logout.php">
                Logout
            </a>

        </div>

    </div>

</main>

</body>
</html>

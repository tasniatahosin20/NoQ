
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. CUSTOMER ACCESS

if (!isset($_SESSION['customer_id'])) {

    if (isset($_GET['check'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['notification' => null]);
        exit;
    }

    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();

$customerId = (int) $_SESSION['customer_id'];


// 2. AJAX NOTIFICATION CHECK

if (isset($_GET['check'])) {

    ini_set('display_errors', '0');

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    try {

        $after = max(0, (int)($_GET['after'] ?? 0));

        $sql = "SELECT
                    notification_id,
                    title,
                    message

                FROM notification

                WHERE customer_id = ?
                AND notification_id > ?

                ORDER BY notification_id ASC

                LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $customerId,
            $after
        ]);

        $notification = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'notification' => $notification ?: null
        ]);

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'notification' => null
        ]);

    }

    exit;
}


// 3. POPUP MODE

if (defined('NOQ_NOTIFICATION_POPUP')) {

    $sql = "SELECT COALESCE(MAX(notification_id), 0)
            FROM notification
            WHERE customer_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$customerId]);

    $lastId = (int)$stmt->fetchColumn();

    $notificationUrl =
        rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') .
        '/notifications.php';

    ?>

    <style>

        /* ==================================
           NOQ AUTOMATIC NOTIFICATION POPUP
        ================================== */

        #noq-popup {
            display: none;

            position: fixed;

            right: 24px;
            top: 24px;

            width: 360px;
            max-width: calc(100% - 32px);

            background: var(--noq-navy);
            color: var(--noq-cream);

            padding: 22px;

            border-radius: 14px;

            box-shadow: 0 8px 30px rgba(0,0,0,0.22);

            z-index: 999999;

            border: 1px solid var(--noq-sage);

            animation: noqPopupEnter 0.3s ease;
        }

        #noq-popup h3 {
            color: var(--noq-cream);
            font-size: 19px;
            margin-bottom: 10px;
        }

        #noq-popup p {
            color: var(--noq-cream);
            font-size: 14px;
            line-height: 1.6;
        }

        #noq-popup .popup-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;

            gap: 12px;

            margin-top: 20px;
        }

        #noq-popup a {
            color: var(--noq-cream);
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
        }

        #noq-popup button {
            background: var(--noq-orange);
            color: var(--noq-cream);

            border: none;
            border-radius: 7px;

            padding: 9px 16px;

            font-size: 13px;
            font-weight: 700;

            cursor: pointer;
        }

        #noq-popup button:hover {
            opacity: 0.85;
        }

        @keyframes noqPopupEnter {

            from {
                opacity: 0;
                transform: translateY(-12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }

        }

        @media(max-width: 480px) {

            #noq-popup {
                right: 16px;
                top: 16px;
            }

        }

    </style>


    <div id="noq-popup" role="status" aria-live="polite">

        <h3 id="popup-title">New Notification</h3>

        <p id="popup-message"></p>

        <div class="popup-actions">

            <a href="<?= htmlspecialchars(
                $notificationUrl,
                ENT_QUOTES,
                'UTF-8'
            ) ?>">
                View Notifications
            </a>

            <button
                type="button"
                onclick="closeNoQPopup()">
                Close
            </button>

        </div>

    </div>


    <script>

    (function () {

        let lastNotificationId = <?= $lastId ?>;

        const endpoint = <?= json_encode(
            $notificationUrl,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_AMP |
            JSON_HEX_QUOT
        ) ?>;

        const popup = document.getElementById('noq-popup');

        const popupTitle = document.getElementById('popup-title');

        const popupMessage = document.getElementById('popup-message');


        // DISPLAY POPUP

        function showNoQPopup(notification) {

            popupTitle.textContent = notification.title;

            popupMessage.textContent = notification.message;

            popup.style.display = 'block';

        }


        // CLOSE POPUP

        window.closeNoQPopup = function () {

            popup.style.display = 'none';

        };


        // CHECK NEW NOTIFICATIONS

        async function checkNotifications() {

            try {

                const url =
                    endpoint +
                    '?check=1&after=' +
                    lastNotificationId +
                    '&_=' +
                    Date.now();

                const response = await fetch(url, {

                    method: 'GET',

                    credentials: 'same-origin',

                    cache: 'no-store',

                    headers: {
                        'Accept': 'application/json'
                    }

                });


                if (!response.ok) {
                    return;
                }


                const data = await response.json();


                if (!data.success) {
                    return;
                }


                if (data.notification) {

                    lastNotificationId = parseInt(
                        data.notification.notification_id,
                        10
                    );

                    showNoQPopup(data.notification);

                }


            } catch (error) {

                console.error(
                    'NoQ notification error:',
                    error
                );

            }

        }


        // START AUTOMATIC CHECKING

        checkNotifications();

        setInterval(checkNotifications, 5000);

    })();

    </script>

    <?php

    return;
}


// 4. CSRF TOKEN

if (empty($_SESSION['notification_csrf'])) {

    $_SESSION['notification_csrf'] =
        bin2hex(random_bytes(32));

}


// 5. MARK NOTIFICATION AS READ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['notification_csrf'],
            $token
        )
    ) {

        die("Invalid request. Please refresh the page.");

    }

    $notificationId = (int)(
        $_POST['notification_id'] ?? 0
    );

    if ($notificationId > 0) {

        $sql = "UPDATE notification

                SET is_read = 1

                WHERE notification_id = ?
                AND customer_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $notificationId,
            $customerId
        ]);

    }

    header('Location: notifications.php');
    exit;

}


// 6. GET NOTIFICATIONS

$sql = "SELECT
            notification_id,
            title,
            message,
            notification_type,
            is_read,
            created_at

        FROM notification

        WHERE customer_id = ?

        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

$stmt->execute([$customerId]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 7. GET UNREAD COUNT

$sql = "SELECT COUNT(*)

        FROM notification

        WHERE customer_id = ?
        AND is_read = 0";

$stmt = $conn->prepare($sql);

$stmt->execute([$customerId]);

$unreadCount = (int)$stmt->fetchColumn();


// 8. HELPER

function h($value): string {

    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}


// 9. PAGE HEADER

$pageTitle = 'My Notifications - NoQ';

require_once __DIR__ . '/../includes/header.php';


// 10. REUSABLE CARD RENDERER

$renderNotificationCard = function ($notification) {

    $isRead = (int)$notification['is_read'] === 1;

    $cardWidth = '100%';
    $cardHeight = 'auto';

    ob_start();
    ?>

    <div class="notification-card-inner">

        <div class="notification-card-heading">

            <h3>
                <?= h($notification['title']) ?>
            </h3>

            <span class="notification-status <?= $isRead ? 'read' : 'unread' ?>">

                <?= $isRead ? 'Read' : 'Unread' ?>

            </span>

        </div>


        <p class="notification-message">
            <?= nl2br(h($notification['message'])) ?>
        </p>


        <div class="notification-card-meta">

            <span>
                <?= h($notification['notification_type']) ?>
            </span>

            <span>
                <?= h($notification['created_at']) ?>
            </span>

        </div>


        <?php if (!$isRead): ?>

            <form method="POST" class="notification-read-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['notification_csrf']) ?>"
                >

                <input
                    type="hidden"
                    name="notification_id"
                    value="<?= (int)$notification['notification_id'] ?>"
                >

                <?php

                $buttonText = 'Mark as Read';
                $buttonType = 'submit';
                $buttonSize = 'small';

                require __DIR__ .
                    '/../includes/components/button-sage.php';

                ?>

            </form>

        <?php endif; ?>

    </div>

    <?php

    $cardContent = ob_get_clean();

    ob_start();

    require __DIR__ .
        '/../includes/components/card.php';

    return ob_get_clean();

};

?>


<style>

/* =========================================
   NOTIFICATION HISTORY PAGE
   ========================================= */

.notification-page {
    min-height: 100vh;
    background: var(--noq-cream);
    padding: 30px;
}

.notification-container {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
}


/* =========================================
   HEADER
   ========================================= */

.notification-header {
    background: var(--noq-navy);
    color: var(--noq-cream);

    padding: 25px 28px;

    border-radius: 14px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    flex-wrap: wrap;
    gap: 18px;

    margin-bottom: 25px;
}

.notification-header h1 {
    color: var(--noq-cream);
    font-size: 27px;
    margin-bottom: 5px;
}

.notification-header p {
    color: var(--noq-cream);
    font-size: 14px;
    opacity: 0.9;
}


/* =========================================
   SUMMARY
   ========================================= */

.notification-summary {
    display: flex;
    align-items: center;
    gap: 15px;

    margin-bottom: 25px;
}

.notification-summary-card {
    background: var(--noq-white);
    color: var(--noq-navy);

    border: 1px solid var(--noq-sage);
    border-radius: 10px;

    padding: 15px 20px;

    display: flex;
    align-items: center;
    gap: 12px;
}

.notification-summary-card strong {
    font-size: 25px;
    font-variant-numeric: tabular-nums;
    color: var(--noq-navy);
}

.notification-summary-card span {
    font-size: 13px;
    font-weight: 700;
    color: var(--noq-navy);
}


/* =========================================
   NOTIFICATION LIST
   ========================================= */

.notification-list {
    display: grid;
    grid-template-columns: 1fr;
    gap: 18px;
}

.notification-list .noq-card-wrapper {
    --card-height: auto !important;
    min-height: 185px;
}

.notification-list .noq-card-content {
    position: relative;
    inset: auto;

    min-height: 183px;
    height: auto;

    align-items: stretch;
    justify-content: center;

    text-align: left;

    overflow: visible;

    padding: 22px;
}

.notification-card-inner {
    width: 100%;
}

.notification-card-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;

    margin-bottom: 12px;
}

.notification-card-heading h3 {
    color: var(--noq-cream);
    font-size: 19px;
    overflow-wrap: anywhere;
}

.notification-status {
    flex-shrink: 0;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 11px;
    font-weight: 700;
}

.notification-status.read {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.notification-status.unread {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.notification-message {
    color: var(--noq-cream);
    font-size: 14px;
    line-height: 1.7;

    overflow-wrap: anywhere;

    margin-bottom: 15px;
}

.notification-card-meta {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;

    border-top: 1px solid rgba(250, 237, 219, 0.3);

    padding-top: 12px;

    color: var(--noq-cream);
    font-size: 11px;
    opacity: 0.9;
}

.notification-read-form {
    margin-top: 15px;
}


/* =========================================
   EMPTY STATE
   ========================================= */

.notification-empty {
    background: var(--noq-white);

    border: 1px solid var(--noq-sage);

    border-radius: 12px;

    padding: 45px 20px;

    text-align: center;
}

.notification-empty h2 {
    color: var(--noq-navy);
    font-size: 22px;
    margin-bottom: 8px;
}

.notification-empty p {
    color: var(--noq-navy);
    font-size: 14px;
}


/* =========================================
   BOTTOM NAVIGATION
   ========================================= */

.notification-back {
    margin-top: 25px;
}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 768px) {

    .notification-page {
        padding: 18px;
    }

    .notification-header {
        padding: 21px;
    }

    .notification-header h1 {
        font-size: 23px;
    }

}

@media (max-width: 480px) {

    .notification-page {
        padding: 12px;
    }

    .notification-card-heading {
        flex-direction: column;
    }

    .notification-card-meta {
        flex-direction: column;
    }

}

</style>


<main class="notification-page">

    <div class="notification-container">


        <!-- PAGE HEADER -->

        <section class="notification-header">

            <div>

                <h1>My Notifications</h1>

                <p>
                    Stay updated about your queues, appointments and payments.
                </p>

            </div>

            <a
                href="dashboard.php"
                class="noq-button noq-button-orange noq-button-medium"
            >
                Back to Dashboard
            </a>

        </section>


        <!-- NOTIFICATION SUMMARY -->

        <section class="notification-summary">

            <div class="notification-summary-card">

                <strong>
                    <?= $unreadCount ?>
                </strong>

                <span>
                    Unread Notifications
                </span>

            </div>

            <div class="notification-summary-card">

                <strong>
                    <?= count($notifications) ?>
                </strong>

                <span>
                    Total Notifications
                </span>

            </div>

        </section>


        <!-- NOTIFICATION HISTORY -->

        <?php if (!$notifications): ?>

            <section class="notification-empty">

                <h2>You're All Caught Up</h2>

                <p>
                    You don't have any notifications yet.
                    New updates will appear here.
                </p>

            </section>

        <?php else: ?>

            <section class="notification-list">

                <?php foreach ($notifications as $notification): ?>

                    <?= $renderNotificationCard($notification) ?>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- BACK TO DASHBOARD -->

    </div>

</main>

</body>
</html>

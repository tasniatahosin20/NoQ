
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['customer_id'])) {
    return;
}

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();

$customerId = (int) $_SESSION['customer_id'];


// ==========================================
// CHECK FOR NEW NOTIFICATIONS
// ==========================================

if (isset($_GET['check'])) {

    header('Content-Type: application/json');
    header('Cache-Control: no-store');

    $after = (int) ($_GET['after'] ?? 0);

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
    $stmt->execute([$customerId, $after]);

    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'notification' => $notification ?: null
    ]);

    exit;
}


// ==========================================
// GET LATEST NOTIFICATION ID
// ==========================================

$sql = "SELECT COALESCE(MAX(notification_id), 0)

        FROM notification

        WHERE customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$customerId]);

$lastId = (int) $stmt->fetchColumn();

?>

<div id="noq-popup"
     style="display:none;
     position:fixed;
     right:20px;
     top:20px;
     background:white;
     padding:20px;
     width:300px;
     max-width:calc(100% - 40px);
     box-shadow:0 3px 15px #0003;
     border-radius:8px;
     z-index:99999;">

    <h3 id="popup-title"></h3>

    <p id="popup-message"></p>

    <a href="notifications.php">
        View Notifications
    </a>

    <button type="button"
            onclick="document.getElementById('noq-popup').style.display='none'">
        Close
    </button>

</div>


<script>

(function () {

    let lastNotificationId = <?= $lastId ?>;

    async function checkNotifications() {

        try {

            const response = await fetch(
                'notification_popup.php?check=1&after=' +
                lastNotificationId +
                '&_=' + Date.now(),
                {
                    cache: 'no-store',
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                console.error('Notification request failed:', response.status);
                return;
            }

            const data = await response.json();

            if (data.notification) {

                lastNotificationId =
                    parseInt(data.notification.notification_id, 10);

                document.getElementById('popup-title').textContent =
                    data.notification.title;

                document.getElementById('popup-message').textContent =
                    data.notification.message;

                document.getElementById('noq-popup').style.display =
                    'block';

            }

        } catch (error) {

            console.error('Notification check failed:', error);

        }

    }

    // First check immediately.
    checkNotifications();

    // Continue checking every 15 seconds.
    setInterval(checkNotifications, 15000);

})();

</script>

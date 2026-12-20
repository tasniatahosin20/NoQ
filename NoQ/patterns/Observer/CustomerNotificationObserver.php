
<?php

require_once __DIR__ . "/Observer.php";

class CustomerNotificationObserver implements Observer {

    private $conn;

    public function __construct($conn) {

        $this->conn = $conn;

    }

    // Handle the notification
    public function update($notification) {

        // Do not notify guest customers
        if (empty($notification['customer_id'])) {
            return;
        }

        $sql = "INSERT INTO notification
                (
                    customer_id,
                    title,
                    message,
                    notification_type,
                    is_read
                )
                VALUES (?, ?, ?, ?, 0)";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $notification['customer_id'],
            $notification['title'],
            $notification['message'],
            $notification['notification_type']
        ]);

    }

}

?>


<?php

require_once __DIR__ . "/Queue.php";
require_once __DIR__ . "/../config/Database.php";

// Observer Pattern
require_once __DIR__ . '/../patterns/observer/NotificationSubject.php';
require_once __DIR__ . '/../patterns/observer/CustomerNotificationObserver.php';

// Strategy Pattern
require_once __DIR__ . "/../patterns/Strategy/FifoStrategy.php";
require_once __DIR__ . "/../patterns/Strategy/AppointmentPriorityStrategy.php";


class QueueManager {

    private $conn;
    private $notificationSubject;
    private $queueStrategy;


    // ==========================================
    // CONSTRUCTOR
    // ==========================================

    public function __construct() {

        // Singleton database connection
        $this->conn = Database::getInstance()
                              ->getConnection();

        // Observer Pattern
        $this->notificationSubject = new NotificationSubject();

        $customerObserver = new CustomerNotificationObserver(
            $this->conn
        );

        $this->notificationSubject->attach($customerObserver);

        // Strategy Pattern
        // Default strategy is FIFO
        $this->queueStrategy = new FifoStrategy();

    }


    // ==========================================
    // CHANGE QUEUE STRATEGY
    // ==========================================

    public function setQueueStrategy(QueueStrategy $strategy) {
        $this->queueStrategy = $strategy;
    }


    // ==========================================
    // VERIFY QUEUE OWNERSHIP
    // ==========================================

    private function verifyQueueOwnership($queueId, $businessId) {

        $sql = "SELECT queue_id, queue_status
                FROM queue
                WHERE queue_id = ?
                AND business_id = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $queueId,
            $businessId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);

    }


    private function verifyQueue($queueId, $businessId) {

        if (!$this->verifyQueueOwnership($queueId, $businessId)) {

            throw new Exception(
                "Queue not found or access denied."
            );

        }

    }

    // ==========================================
    // CHECK PAYMENT BEFORE SERVING CUSTOMER
    // ==========================================
   
    private function paidOrWalkInCondition($alias = 'qe') {

        return "(
            {$alias}.entry_type = 'WALK_IN'

            OR (
                SELECT p.payment_status

                FROM payment p

                WHERE p.entry_id = {$alias}.entry_id

                OR (
                    {$alias}.appointment_id IS NOT NULL
                    AND p.appointment_id = {$alias}.appointment_id
                )

                ORDER BY p.payment_id DESC
                LIMIT 1

            ) = 'PAID'
        )";

    }


    // ==========================================
    // GET WAITING CUSTOMERS USING DSA QUEUE
    // ==========================================

    public function getWaitingCustomers($queueId, $businessId) {

    $this->verifyQueue($queueId, $businessId);

    $paymentCondition = $this->paidOrWalkInCondition('qe');

    $sql = "SELECT
                qe.entry_id,
                qe.serial_number,
                qe.queue_position,
                qe.entry_type,
                qe.entry_status,
                qe.joined_at,

                COALESCE(c.name, qe.guest_name, 'Guest')
                AS customer_name

            FROM queue_entry qe

            INNER JOIN queue q
                ON qe.queue_id = q.queue_id

            LEFT JOIN customer c
                ON qe.customer_id = c.customer_id

            WHERE qe.queue_id = ?
            AND q.business_id = ?
            AND qe.entry_status = 'WAITING'
            AND $paymentCondition

            ORDER BY
                COALESCE(qe.queue_position, qe.serial_number),
                qe.joined_at,
                qe.entry_id";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        $queueId,
        $businessId
    ]);

    $queue = new Queue();

    while ($customer = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $queue->enqueue($customer);
    }

    return $queue->getAll();

}


    // ==========================================
    // GET ALL QUEUE ENTRIES
    // ==========================================

    public function getQueueEntries($queueId, $businessId) {

        $this->verifyQueue($queueId, $businessId);

        $sql = "SELECT
                    qe.entry_id,
                    qe.serial_number,
                    qe.queue_position,
                    qe.entry_type,
                    qe.entry_status,
                    qe.joined_at,
                    qe.called_at,
                    qe.completed_at,
                    COALESCE(c.name, qe.guest_name, 'Guest')
                    AS customer_name

                FROM queue_entry qe

                INNER JOIN queue q
                    ON qe.queue_id = q.queue_id

                LEFT JOIN customer c
                    ON qe.customer_id = c.customer_id

                WHERE qe.queue_id = ?
                AND q.business_id = ?

                ORDER BY
                    COALESCE(qe.queue_position, qe.serial_number),
                    qe.joined_at,
                    qe.entry_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $queueId,
            $businessId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }


    // ==========================================
    // GET QUEUE STATISTICS
    // ==========================================

    public function getQueueSummary($queueId, $businessId) {

    $this->verifyQueue($queueId, $businessId);

    $paymentCondition = $this->paidOrWalkInCondition('qe');

    $sql = "SELECT

                COUNT(
                    CASE WHEN $paymentCondition
                    THEN 1 END
                ) AS total_customers,

                SUM(
                    qe.entry_status = 'WAITING'
                    AND $paymentCondition
                ) AS waiting_customers,

                SUM(qe.entry_status = 'CALLED')
                AS called_customers,

                SUM(qe.entry_status = 'SERVING')
                AS serving_customers,

                SUM(qe.entry_status = 'COMPLETED')
                AS completed_customers,

                SUM(qe.entry_status = 'MISSED')
                AS missed_customers,

                SUM(qe.entry_status = 'NO_SHOW')
                AS no_show_customers,

                SUM(qe.entry_status = 'CANCELLED')
                AS cancelled_customers

            FROM queue_entry qe

            INNER JOIN queue q
                ON qe.queue_id = q.queue_id

            WHERE qe.queue_id = ?
            AND q.business_id = ?";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        $queueId,
        $businessId
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);

}


    // ==========================================
    // CALL NEXT WAITING CUSTOMER
    // ==========================================

    public function callNextCustomer($queueId, $businessId) {

        try {

            // Start transaction
            $this->conn->beginTransaction();


            // Verify and lock queue
            $sql = "SELECT queue_id, queue_status

                    FROM queue

                    WHERE queue_id = ?
                    AND business_id = ?

                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $queueId,
                $businessId
            ]);

            $queueInfo = $stmt->fetch(PDO::FETCH_ASSOC);


            if (!$queueInfo) {

                throw new Exception(
                    "Queue not found or access denied."
                );

            }


            // Check queue status
            if ($queueInfo['queue_status'] !== 'OPEN') {

                throw new Exception("Queue is not open.");

            }


            // Retrieve only eligible waiting customers

$paymentCondition = $this->paidOrWalkInCondition('qe');

$sql = "SELECT
            qe.entry_id,
            qe.serial_number,
            qe.customer_id,
            qe.guest_name,
            qe.entry_type,
            qe.queue_position,
            qe.joined_at

        FROM queue_entry qe

        WHERE qe.queue_id = ?
        AND qe.entry_status = 'WAITING'
        AND $paymentCondition

        ORDER BY
            COALESCE(qe.queue_position, qe.serial_number),
            qe.joined_at,
            qe.entry_id

        FOR UPDATE";

$stmt = $this->conn->prepare($sql);

$stmt->execute([
    $queueId
]);


            // Get all waiting customers
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);


            // ==================================
            // STRATEGY PATTERN
            // ==================================

            // Select next customer using strategy
            $nextCustomer = $this->queueStrategy
                                 ->selectNextCustomer($customers);


            // Check whether queue is empty
            if ($nextCustomer === null) {

                $this->conn->commit();

                return null;

            }


            // Update customer status to CALLED
            $sql = "UPDATE queue_entry

                    SET entry_status = 'CALLED',
                        called_at = NOW()

                    WHERE entry_id = ?
                    AND queue_id = ?
                    AND entry_status = 'WAITING'";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $nextCustomer['entry_id'],
                $queueId
            ]);


            if ($stmt->rowCount() !== 1) {

                throw new Exception(
                    "Could not call customer."
                );

            }


            // ==================================
            // OBSERVER PATTERN
            // ==================================

            // Check whether registered customer
            if (!empty($nextCustomer['customer_id'])) {

                $notification = [

                    'customer_id' =>
                        $nextCustomer['customer_id'],

                    'title' =>
                        'Your Turn!',

                    'message' =>
                        'Your queue turn has been called. Please proceed to the service counter.',

                    'notification_type' =>
                        'QUEUE'

                ];

                // Notify registered observers
                $this->notificationSubject->notify(
                    $notification
                );

            }


            // Commit queue update and notification
            $this->conn->commit();


            return $nextCustomer;


        } catch (Throwable $e) {

            // Roll back if something fails
            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();

            }

            throw $e;

        }

    }


    // ==========================================
    // START SERVING CUSTOMER
    // ==========================================

    public function startServing($entryId, $businessId) {

    $paymentCondition = $this->paidOrWalkInCondition('qe');

    $sql = "UPDATE queue_entry qe

            INNER JOIN queue q
                ON qe.queue_id = q.queue_id

            SET qe.entry_status = 'SERVING'

            WHERE qe.entry_id = ?
            AND q.business_id = ?
            AND q.queue_status = 'OPEN'
            AND qe.entry_status = 'CALLED'
            AND $paymentCondition";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        $entryId,
        $businessId
    ]);

    return $stmt->rowCount() > 0;

}


    // ==========================================
    // COMPLETE CUSTOMER SERVICE
    // ==========================================

    public function completeService($entryId, $businessId) {

        $sql = "UPDATE queue_entry qe

                INNER JOIN queue q
                    ON qe.queue_id = q.queue_id

                SET qe.entry_status = 'COMPLETED',
                    qe.completed_at = NOW()

                WHERE qe.entry_id = ?
                AND q.business_id = ?
                AND qe.entry_status = 'SERVING'";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $entryId,
            $businessId
        ]);

        return $stmt->rowCount() > 0;

    }


    // ==========================================
    // MARK CUSTOMER AS MISSED
    // ==========================================

    public function markAsMissed($entryId, $businessId) {

        $sql = "UPDATE queue_entry qe

                INNER JOIN queue q
                    ON qe.queue_id = q.queue_id

                SET qe.entry_status = 'MISSED',
                    qe.missed_at = NOW()

                WHERE qe.entry_id = ?
                AND q.business_id = ?
                AND q.queue_status = 'OPEN'
                AND qe.entry_status = 'CALLED'";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $entryId,
            $businessId
        ]);

        return $stmt->rowCount() > 0;

    }


    // ==========================================
    // PAUSE QUEUE
    // ==========================================

    public function pauseQueue($queueId, $businessId) {

        $sql = "UPDATE queue

                SET queue_status = 'PAUSED',
                    paused_at = NOW()

                WHERE queue_id = ?
                AND business_id = ?
                AND queue_status = 'OPEN'";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $queueId,
            $businessId
        ]);

        return $stmt->rowCount() > 0;

    }


    // ==========================================
    // RESUME QUEUE
    // ==========================================

    public function resumeQueue($queueId, $businessId) {

        $sql = "UPDATE queue

                SET queue_status = 'OPEN',
                    paused_at = NULL

                WHERE queue_id = ?
                AND business_id = ?
                AND queue_status = 'PAUSED'";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $queueId,
            $businessId
        ]);

        return $stmt->rowCount() > 0;

    }


    // ==========================================
    // CLOSE QUEUE
    // ==========================================

    public function closeQueue($queueId, $businessId) {

        $sql = "UPDATE queue

                SET queue_status = 'CLOSED',
                    closed_at = NOW()

                WHERE queue_id = ?
                AND business_id = ?
                AND queue_status != 'CLOSED'";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $queueId,
            $businessId
        ]);

        return $stmt->rowCount() > 0;

    }


    // ==========================================
    // ADD WALK-IN CUSTOMER
    // ==========================================

    public function addWalkInCustomer(
        $queueId,
        $businessId,
        $serviceId,
        $guestName,
        $guestPhone
    ) {

        try {

            $this->conn->beginTransaction();


            // Verify queue belongs to business and is open
            $sql = "SELECT queue_id, service_id

                    FROM queue

                    WHERE queue_id = ?
                    AND business_id = ?
                    AND queue_status = 'OPEN'
                    AND queue_date = CURDATE()

                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $queueId,
                $businessId
            ]);

            $queue = $stmt->fetch(PDO::FETCH_ASSOC);


            if (!$queue) {

                throw new Exception(
                    "Queue is not available."
                );

            }


            // Verify selected service
            $sql = "SELECT service_id

                    FROM service

                    WHERE service_id = ?
                    AND business_id = ?
                    AND service_status = 'ACTIVE'";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $serviceId,
                $businessId
            ]);


            if (!$stmt->fetch()) {

                throw new Exception(
                    "Invalid service selected."
                );

            }


            // Check queue and service compatibility
            if (
                $queue['service_id'] !== null &&
                (int)$queue['service_id'] !== $serviceId
            ) {

                throw new Exception(
                    "Service does not match this queue."
                );

            }


            // Generate next serial number
            $sql = "SELECT COALESCE(MAX(serial_number), 0) + 1

                    FROM queue_entry

                    WHERE queue_id = ?";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $queueId
            ]);

            $serial = (int)$stmt->fetchColumn();


            // Insert walk-in customer
            $sql = "INSERT INTO queue_entry
                    (
                        queue_id,
                        customer_id,
                        service_id,
                        guest_name,
                        guest_phone,
                        serial_number,
                        queue_position,
                        entry_type,
                        entry_status
                    )

                    VALUES (?, NULL, ?, ?, ?, ?, ?, 'WALK_IN', 'WAITING')";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $queueId,
                $serviceId,
                $guestName,
                $guestPhone,
                $serial,
                $serial
            ]);


            $entryId = $this->conn->lastInsertId();


            $this->conn->commit();


            return $entryId;


        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();

            }

            throw $e;

        }

    }

}

?>

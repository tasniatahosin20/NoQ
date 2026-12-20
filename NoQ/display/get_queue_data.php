<?php
date_default_timezone_set('Asia/Dhaka');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function respond($success, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['success' => $success], $data));
    exit;
}

$businessId = (int) ($_GET['business_id'] ?? 0);
if ($businessId <= 0) respond(false, ['message' => 'Invalid business ID.'], 400);

try {
    require_once __DIR__ . '/../config/Database.php';
    $conn = Database::getInstance()->getConnection();

    $stmt = $conn->prepare(
        "SELECT business_name FROM business
         WHERE business_id = ? AND business_status = 'ACTIVE'
           AND approval_status = 'APPROVED' LIMIT 1"
    );
    $stmt->execute([$businessId]);
    $business = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$business) respond(false, ['message' => 'Business not found or unavailable.'], 404);

    $today = date('Y-m-d');
    $stmt = $conn->prepare(
        "SELECT q.queue_id, q.queue_name, q.queue_status, s.service_name
         FROM queue q
         LEFT JOIN service s ON s.service_id = q.service_id
         WHERE q.business_id = ? AND q.queue_date = ?
         ORDER BY COALESCE(s.service_name, q.queue_name), q.queue_id"
    );
    $stmt->execute([$businessId, $today]);
    $queueRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $entryStmt = $conn->prepare(
        "SELECT qe.serial_number, qe.entry_status
         FROM queue_entry qe
         WHERE qe.queue_id = ?
           AND qe.entry_status IN ('CALLED', 'SERVING', 'WAITING')
           AND (
                qe.entry_type = 'WALK_IN'
                OR (
                    SELECT p.payment_status
                    FROM payment p
                    WHERE p.entry_id = qe.entry_id
                       OR (qe.appointment_id IS NOT NULL
                           AND p.appointment_id = qe.appointment_id)
                    ORDER BY p.payment_id DESC
                    LIMIT 1
                ) = 'PAID'
           )
         ORDER BY
           CASE qe.entry_status WHEN 'CALLED' THEN 1 WHEN 'SERVING' THEN 2 ELSE 3 END,
           COALESCE(qe.queue_position, qe.serial_number),
           qe.joined_at, qe.entry_id"
    );

    $queues = [];
    foreach ($queueRows as $q) {
        $entryStmt->execute([(int)$q['queue_id']]);
        $entries = $entryStmt->fetchAll(PDO::FETCH_ASSOC);
        $calling = $serving = $waiting = [];

        foreach ($entries as $entry) {
            $serial = (int)$entry['serial_number'];
            if ($entry['entry_status'] === 'CALLED') $calling[] = $serial;
            elseif ($entry['entry_status'] === 'SERVING') $serving[] = $serial;
            elseif ($entry['entry_status'] === 'WAITING' && count($waiting) < 3) $waiting[] = $serial;
        }

        $queues[] = [
            'queue_id' => (int)$q['queue_id'],
            'service_name' => $q['service_name'] ?: $q['queue_name'],
            'queue_status' => $q['queue_status'],
            'now_calling' => $calling,
            'now_serving' => $serving,
            'up_next' => $waiting
        ];
    }

    respond(true, ['business_name' => $business['business_name'], 'queues' => $queues]);
} catch (Throwable $e) {
    error_log('NoQ public display error: ' . $e->getMessage());
    respond(false, ['message' => 'Unable to load queue information. Check the server configuration.'], 500);
}

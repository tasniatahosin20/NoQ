
<?php

session_start();

if (!isset($_SESSION['business_id'])) {
    header('Location: login.php');
    exit;
}

require_once "../config/Database.php";

$conn = Database::getInstance()->getConnection();

$businessId = (int) $_SESSION['business_id'];

$message = '';
$error = '';


// 1. CSRF TOKEN

if (empty($_SESSION['payment_dispute_csrf'])) {
    $_SESSION['payment_dispute_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['payment_dispute_csrf'];


// 2. HELPER

function h($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// 3. HANDLE FORM SUBMISSIONS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrfToken, $token)
    ) {
        $error = 'Invalid request. Please refresh the page.';

    } else {

        $action = $_POST['action'] ?? '';

        try {

        
            // CREATE DISPUTE
        

            if ($action === 'create') {

                $paymentId = (int) ($_POST['payment_id'] ?? 0);
                $reason = trim($_POST['dispute_reason'] ?? '');

                if ($paymentId <= 0 || $reason === '') {

                    $error = 'Select a payment and provide a dispute reason.';

                } elseif (strlen($reason) > 1000) {

                    $error = 'Dispute reason cannot exceed 1000 characters.';

                } else {

                    // Verify payment belongs to this business.

                    $stmt = $conn->prepare(
                        "SELECT payment_id
                         FROM payment
                         WHERE payment_id = ?
                         AND business_id = ?"
                    );

                    $stmt->execute([
                        $paymentId,
                        $businessId
                    ]);

                    if (!$stmt->fetchColumn()) {

                        $error = 'The selected payment does not belong to your business.';

                    } else {

                        // Check existing dispute.

                        $stmt = $conn->prepare(
                            "SELECT dispute_id
                             FROM payment_dispute
                             WHERE payment_id = ?"
                        );

                        $stmt->execute([$paymentId]);

                        if ($stmt->fetchColumn()) {

                            $error = 'A dispute already exists for this payment.';

                        } else {

                            $stmt = $conn->prepare(
                                "INSERT INTO payment_dispute
                                 (
                                     payment_id,
                                     dispute_reason,
                                     dispute_status,
                                     business_note
                                 )
                                 VALUES (?, ?, 'OPEN', NULL)"
                            );

                            $stmt->execute([
                                $paymentId,
                                $reason
                            ]);

                            $message = 'Dispute recorded successfully.';

                        }
                    }
                }

            }


        
            // UPDATE DISPUTE
        

            elseif ($action === 'update') {

                $disputeId = (int) ($_POST['dispute_id'] ?? 0);

                $note = trim($_POST['business_note'] ?? '');

                $newStatus = $_POST['dispute_status'] ?? '';

                $allowedStatuses = [
                    'OPEN',
                    'UNDER_REVIEW',
                    'RESOLVED',
                    'REJECTED'
                ];

                if ($disputeId <= 0) {

                    $error = 'Invalid dispute.';

                } elseif (!in_array(
                    $newStatus,
                    $allowedStatuses,
                    true
                )) {

                    $error = 'Invalid dispute status.';

                } else {

                    // Verify dispute belongs to this business.

                    $stmt = $conn->prepare(
                        "SELECT pd.dispute_id
                         FROM payment_dispute pd
                         INNER JOIN payment p
                            ON p.payment_id = pd.payment_id
                         WHERE pd.dispute_id = ?
                         AND p.business_id = ?"
                    );

                    $stmt->execute([
                        $disputeId,
                        $businessId
                    ]);

                    if (!$stmt->fetchColumn()) {

                        $error = 'Dispute not found or access denied.';

                    } else {

                        // Update dispute.

                        $stmt = $conn->prepare(
                            "UPDATE payment_dispute
                             SET business_note = ?,
                                 dispute_status = ?
                             WHERE dispute_id = ?"
                        );

                        $stmt->execute([
                            $note,
                            $newStatus,
                            $disputeId
                        ]);

                        // Success even if values were unchanged.

                        $message = 'Dispute updated successfully.';

                    }
                }

            }

            else {

                $error = 'Invalid action.';

            }


            // Generate a new token after successful operation.

            if ($message !== '') {

                $_SESSION['payment_dispute_csrf'] =
                    bin2hex(random_bytes(32));

                $csrfToken = $_SESSION['payment_dispute_csrf'];
            }


        } catch (PDOException $e) {

            $error = 'Unable to process the dispute. Please try again.';

        } catch (Throwable $e) {

            $error = 'Something went wrong. Please try again.';

        }
    }
}


// 4. GET PAYMENTS WITHOUT DISPUTES

$sql = "SELECT
            p.payment_id,
            p.amount,
            p.payment_status,
            c.name AS customer_name

        FROM payment p

        LEFT JOIN customer c
            ON c.customer_id = p.customer_id

        WHERE p.business_id = ?

        AND NOT EXISTS (
            SELECT 1
            FROM payment_dispute pd
            WHERE pd.payment_id = p.payment_id
        )

        ORDER BY p.payment_id DESC";

$stmt = $conn->prepare($sql);

$stmt->execute([$businessId]);

$eligiblePayments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 5. GET BUSINESS DISPUTES

$sql = "SELECT
            pd.*,
            p.amount,
            p.payment_status,
            p.transaction_reference,
            c.name AS customer_name

        FROM payment_dispute pd

        INNER JOIN payment p
            ON p.payment_id = pd.payment_id

        LEFT JOIN customer c
            ON c.customer_id = p.customer_id

        WHERE p.business_id = ?

        ORDER BY pd.dispute_id DESC";

$stmt = $conn->prepare($sql);

$stmt->execute([$businessId]);

$disputes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Payment Disputes - NoQ</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f6fa;
    margin: 0;
    padding: 24px;
    color: #222;
}

.wrap {
    max-width: 1100px;
    margin: auto;
}

.box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 18px;
}

input,
select,
textarea,
button {
    padding: 9px;
    border: 1px solid #ccc;
    border-radius: 6px;
    max-width: 100%;
}

textarea {
    width: 100%;
    min-height: 70px;
}

button {
    background: #263b63;
    color: white;
    border: 0;
    cursor: pointer;
}

button:hover {
    opacity: 0.9;
}

.row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 12px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    text-align: left;
    padding: 10px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}

.scroll {
    overflow-x: auto;
}

.msg {
    color: green;
}

.err {
    color: #b00020;
}

a {
    color: #263b63;
}

.smallform {
    min-width: 230px;
}

</style>

</head>

<body>

<div class="wrap">

    <p>
        <a href="dashboard.php">← Back to Dashboard</a>
        |
        <a href="payment_monitoring.php">Payment Monitoring</a>
    </p>


    <h1>Payment Disputes</h1>

    <p>
        Only disputes linked to your business's payments are shown here.
    </p>


    <!-- MESSAGES -->

    <?php if ($message): ?>

        <p class="msg">
            <?= h($message) ?>
        </p>

    <?php endif; ?>


    <?php if ($error): ?>

        <p class="err">
            <?= h($error) ?>
        </p>

    <?php endif; ?>


    <!-- CREATE DISPUTE -->

    <div class="box">

        <h2>Record a Payment Dispute</h2>

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="create"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($csrfToken) ?>"
            >

            <div class="row">

                <div>

                    <label>Payment</label>

                    <br>

                    <select name="payment_id" required>

                        <option value="">
                            Select a payment
                        </option>

                        <?php foreach ($eligiblePayments as $p): ?>

                            <option value="<?= (int) $p['payment_id'] ?>">

                                #<?= (int) $p['payment_id'] ?>

                                —

                                <?= h($p['customer_name'] ?: 'Customer') ?>

                                —

                                <?= number_format(
                                    (float) $p['amount'],
                                    2
                                ) ?>

                                (<?= h($p['payment_status']) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div>

                    <label>Dispute reason</label>

                    <br>

                    <input
                        name="dispute_reason"
                        maxlength="1000"
                        required
                        placeholder="Describe the issue"
                        style="width:100%"
                    >

                </div>

            </div>


            <p>

                <button type="submit">
                    Submit Dispute
                </button>

            </p>

        </form>

        <small>
            Only payments belonging to your logged-in business can be selected.
            One dispute can be recorded per payment.
        </small>

    </div>


    <!-- DISPUTE RECORDS -->

    <div class="box">

        <h2>Dispute Records</h2>

        <div class="scroll">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Payment</th>
                        <th>Customer</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Business Response / Update</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!$disputes): ?>

                        <tr>
                            <td colspan="6">
                                No disputes found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($disputes as $d): ?>

                            <tr>

                                <td>

                                    #<?= (int) $d['dispute_id'] ?>

                                    <br>

                                    <small>
                                        <?= h($d['created_at']) ?>
                                    </small>

                                </td>


                                <td>

                                    #<?= (int) $d['payment_id'] ?>


                                    <br>

                                    <?= number_format(
                                        (float) $d['amount'],
                                        2
                                    ) ?>

                                    <br>

                                    <small>
                                        <?= h($d['payment_status']) ?>
                                    </small>

                                </td>


                                <td>
                                    <?= h($d['customer_name'] ?: 'Customer') ?>
                                </td>


                                <td>
                                    <?= nl2br(h($d['dispute_reason'])) ?>
                                </td>


                                <td>
                                    <?= h($d['dispute_status']) ?>
                                </td>


                                <td>

                                    <form
                                        class="smallform"
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="dispute_id"
                                            value="<?= (int) $d['dispute_id'] ?>"
                                        >


                                        <select name="dispute_status">

                                            <?php foreach (
                                                [
                                                    'OPEN',
                                                    'UNDER_REVIEW',
                                                    'RESOLVED',
                                                    'REJECTED'
                                                ] as $s
                                            ): ?>

                                                <option
                                                    value="<?= h($s) ?>"
                                                    <?= $d['dispute_status'] === $s ? 'selected' : '' ?>
                                                >

                                                    <?= h($s) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>


                                        <br>


                                        <textarea
                                            name="business_note"
                                            placeholder="Business response / internal note"
                                        ><?= h($d['business_note']) ?></textarea>


                                        <br>


                                        <button type="submit">
                                            Save Update
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>

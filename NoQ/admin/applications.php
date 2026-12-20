
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$message = "";
$messageType = "";


// CSRF PROTECTION

if (empty($_SESSION['application_csrf'])) {
    $_SESSION['application_csrf'] = bin2hex(random_bytes(32));
}


// HANDLE APPROVAL / REJECTION

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['application_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid request. Please refresh the page.");
    }

    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $remarks = trim($_POST['review_remarks'] ?? '');

    if (
        $applicationId <= 0 ||
        !in_array($action, ['APPROVED', 'REJECTED'], true)
    ) {

        $message = "Invalid application request.";
        $messageType = "error";

    } else {

        try {

            $conn->beginTransaction();

            // Find pending application

            $stmt = $conn->prepare(
                "SELECT business_id
                 FROM business_application
                 WHERE application_id = ?
                 AND application_status = 'PENDING'
                 FOR UPDATE"
            );

            $stmt->execute([$applicationId]);

            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new Exception(
                    "Application not found or already reviewed."
                );
            }

            $businessId = (int) $application['business_id'];

            // Update application

            $stmt = $conn->prepare(
                "UPDATE business_application
                 SET application_status = ?,
                     admin_id = ?,
                     review_remarks = ?,
                     reviewed_at = NOW()
                 WHERE application_id = ?"
            );

            $stmt->execute([
                $action,
                $_SESSION['admin_id'],
                $remarks,
                $applicationId
            ]);

            // Update business approval status

            $stmt = $conn->prepare(
                "UPDATE business
                 SET approval_status = ?
                 WHERE business_id = ?"
            );

            $stmt->execute([
                $action,
                $businessId
            ]);

            $conn->commit();

            $message = "Business application "
                     . strtolower($action)
                     . " successfully!";

            $messageType = "success";

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof Exception
                ? $e->getMessage()
                : "Unable to process application.";

            $messageType = "error";

        }

    }

}


// GET APPLICATIONS

$sql = "SELECT
            ba.application_id,
            ba.application_status,
            ba.submitted_at,
            ba.review_remarks,
            b.business_id,
            b.business_name,
            b.address,
            b.phone,
            b.email,
            b.description,
            bc.category_name

        FROM business_application ba

        INNER JOIN business b
            ON ba.business_id = b.business_id

        INNER JOIN business_category bc
            ON b.category_id = bc.category_id

        ORDER BY
            CASE
                WHEN ba.application_status = 'PENDING' THEN 0
                ELSE 1
            END,
            ba.submitted_at DESC";

$stmt = $conn->query($sql);

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);


// APPLICATION COUNTS

$counts = [
    'PENDING' => 0,
    'APPROVED' => 0,
    'REJECTED' => 0
];

foreach ($applications as $application) {

    $status = $application['application_status'];

    if (isset($counts[$status])) {
        $counts[$status]++;
    }

}


// HELPER

function h($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$pageTitle = 'Business Applications - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ ADMIN APPLICATIONS */

.admin-applications-page {

    --admin-navy: #0C4461;
    --admin-sage: #7D9F81;
    --admin-cream: #FAEDDB;
    --admin-orange: #FC8118;

    min-height: 100vh;

    padding: 30px 35px;

    background: var(--admin-cream);
}

.admin-applications-container {

    width: 100%;
    max-width: 1250px;

    margin: 0 auto;
}


/*
   PAGE HEADER */

.admin-page-header {

    display: flex;
    align-items: center;
    gap: 20px;

    padding: 23px 28px;

    margin-bottom: 25px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.admin-page-logo {

    width: 115px;
    height: 65px;

    object-fit: contain;
    flex-shrink: 0;
}

.admin-page-header h1 {

    color: var(--admin-cream);

    font-size: 27px;
    font-weight: 700;

    margin: 0;
}


/*
   BACK BUTTON */

.admin-back-link {

    display: inline-flex;
    align-items: center;

    margin-bottom: 22px;

    color: var(--admin-navy);

    font-size: 13px;
    font-weight: 700;

    text-decoration: none;

    transition: color .2s ease;
}

.admin-back-link:hover {
    color: var(--admin-sage);
}


/*
   STATISTICS */

.application-stats {

    display: grid;

    grid-template-columns: repeat(3, minmax(0, 1fr));

    gap: 15px;

    margin-bottom: 28px;
}

.application-stat {

    padding: 19px 22px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 11px;

    border-bottom: 4px solid var(--admin-sage);
}

.application-stat.pending {
    border-bottom-color: var(--admin-orange);
}

.application-stat.rejected {
    border-bottom-color: var(--admin-orange);
}

.application-stat span {

    display: block;

    color: var(--admin-cream);

    font-size: 13px;
    font-weight: 600;
}

.application-stat strong {

    display: block;

    margin-top: 8px;

    color: var(--admin-cream);

    font-size: 30px;
    font-weight: 800;
}


/*
   FEEDBACK MESSAGE */

.application-message {

    padding: 14px 18px;

    margin-bottom: 22px;

    border-radius: 9px;

    font-size: 14px;
    font-weight: 600;
}

.application-message.success {

    background: var(--admin-sage);
    color: white;
}

.application-message.error {

    background: var(--admin-orange);
    color: white;
}


/*
   SECTION HEADING */

.application-section-heading {

    color: var(--admin-navy);

    font-size: 23px;
    font-weight: 700;

    margin: 0 0 18px;
}


/*
   APPLICATION CARD */

.application-card {

    padding: 25px;

    margin-bottom: 20px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.application-card-header {

    display: flex;

    justify-content: space-between;
    align-items: center;

    gap: 15px;

    margin-bottom: 20px;
}

.application-card-header h3 {

    color: var(--admin-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0;

    overflow-wrap: anywhere;
}


/*
   STATUS BADGES */

.application-status {

    display: inline-flex;

    align-items: center;
    justify-content: center;

    padding: 8px 13px;

    border-radius: 30px;

    font-size: 11px;
    font-weight: 800;

    white-space: nowrap;
}

.application-status.PENDING {

    background: var(--admin-orange);
    color: white;
}

.application-status.APPROVED {

    background: var(--admin-sage);
    color: white;
}

.application-status.REJECTED {

    background: #A94C45;
    color: white;
}


/*
   APPLICATION DETAILS */

.application-details {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 12px;

    margin-bottom: 20px;
}

.application-detail {

    min-width: 0;

    padding: 13px 15px;

    background: rgba(250,237,219,.09);

    border-radius: 8px;
}

.application-detail.full-width {
    grid-column: 1 / -1;
}

.application-detail span {

    display: block;

    margin-bottom: 6px;

    color: var(--admin-sage);

    font-size: 11px;
    font-weight: 700;
}

.application-detail strong {

    display: block;

    color: var(--admin-cream);

    font-size: 13px;
    font-weight: 500;

    line-height: 1.6;

    overflow-wrap: anywhere;
}


/*
   REVIEW FORM */

.application-review {

    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.2);
}

.application-review label {

    display: block;

    color: var(--admin-cream);

    font-size: 13px;
    font-weight: 700;

    margin-bottom: 9px;
}

.application-review textarea {

    width: 100%;
    min-height: 85px;

    padding: 13px;

    resize: vertical;

    border: 1px solid var(--admin-sage);
    border-radius: 8px;

    background: var(--admin-cream);
    color: var(--admin-navy);

    font-family: inherit;
    font-size: 13px;

    outline: none;
}

.application-review textarea:focus {

    border-color: var(--admin-orange);

    box-shadow: 0 0 0 3px rgba(252,129,24,.13);
}

.application-review textarea::placeholder {
    color: var(--admin-navy);
    opacity: .6;
}


/*
   ACTION BUTTONS */

.application-actions {

    display: flex;

    flex-wrap: wrap;

    gap: 12px;

    margin-top: 16px;
}

.application-action-button {

    min-width: 175px;
    min-height: 45px;

    padding: 11px 19px;

    border: 2px solid transparent;
    border-radius: 8px;

    font-family: inherit;
    font-size: 13px;
    font-weight: 700;

    color: white;

    cursor: pointer;

    transition: all .25s ease;
}

.application-action-button.approve {
    background: var(--admin-sage);
    border-color: var(--admin-sage);
}

.application-action-button.reject {
    background: var(--admin-orange);
    border-color: var(--admin-orange);
}

.application-action-button:hover {

    transform: translateY(-2px);

    filter: brightness(.93);

    box-shadow: 0 5px 12px rgba(0,0,0,.15);
}

.application-action-button:active {
    transform: translateY(0);
}


/*
   REVIEWED REMARKS */

.application-reviewed {

    padding: 15px;

    background: rgba(250,237,219,.09);

    border-radius: 8px;

    margin-top: 15px;
}

.application-reviewed strong {

    display: block;

    color: var(--admin-sage);

    font-size: 12px;

    margin-bottom: 7px;
}

.application-reviewed p {

    color: var(--admin-cream);

    font-size: 13px;
    line-height: 1.6;

    margin: 0;

    overflow-wrap: anywhere;
}


/*
   EMPTY STATE */

.application-empty {

    padding: 40px 20px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 12px;

    text-align: center;

    font-size: 15px;
}


/*
   RESPONSIVE */

@media(max-width: 768px) {

    .admin-applications-page {
        padding: 22px 17px;
    }

    .admin-page-header {
        padding: 20px;
    }

    .admin-page-header h1 {
        font-size: 23px;
    }

    .application-card {
        padding: 20px;
    }

}

@media(max-width: 520px) {

    .admin-applications-page {
        padding: 17px 12px;
    }

    .admin-page-header {
        gap: 12px;
        padding: 17px;
    }

    .admin-page-logo {
        width: 80px;
        height: 48px;
    }

    .admin-page-header h1 {
        font-size: 19px;
    }

    .application-stats {
        gap: 8px;
    }

    .application-stat {
        padding: 13px 9px;
    }

    .application-stat span {
        font-size: 10px;
    }

    .application-stat strong {
        font-size: 24px;
    }

    .application-card {
        padding: 16px;
    }

    .application-card-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .application-card-header h3 {
        font-size: 18px;
    }

    .application-details {
        grid-template-columns: 1fr;
    }

    .application-detail.full-width {
        grid-column: auto;
    }

    .application-actions {
        flex-direction: column;
    }

    .application-action-button {
        width: 100%;
    }

}

</style>


<main class="admin-applications-page">

    <div class="admin-applications-container">


        <!--
             PAGE HEADER
       = -->

        <header class="admin-page-header">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="admin-page-logo"
            >

            <h1>Business Applications</h1>

        </header>


        <!-- BACK TO DASHBOARD -->

        <a
            href="dashboard.php"
            class="admin-back-link"
        >
            &larr; Back to Dashboard
        </a>


        <!--
             STATISTICS
       = -->

        <section class="application-stats">

            <div class="application-stat pending">

                <span>Pending</span>

                <strong><?= $counts['PENDING'] ?></strong>

            </div>

            <div class="application-stat">

                <span>Approved</span>

                <strong><?= $counts['APPROVED'] ?></strong>

            </div>

            <div class="application-stat rejected">

                <span>Rejected</span>

                <strong><?= $counts['REJECTED'] ?></strong>

            </div>

        </section>


        <!--
             FEEDBACK
       = -->

        <?php if ($message !== ''): ?>

            <div class="application-message <?= h($messageType) ?>">

                <?= h($message) ?>

            </div>

        <?php endif; ?>


        <!--
             APPLICATION LIST
       = -->

        <h2 class="application-section-heading">
            All Business Applications
        </h2>


        <?php if (empty($applications)): ?>

            <div class="application-empty">
                No business applications found.
            </div>

        <?php else: ?>


            <?php foreach ($applications as $application): ?>

                <article class="application-card">


                    <!-- CARD HEADER -->

                    <div class="application-card-header">

                        <h3>
                            <?= h($application['business_name']) ?>
                        </h3>

                        <span class="application-status <?= h($application['application_status']) ?>">

                            <?= h($application['application_status']) ?>

                        </span>

                    </div>


                    <!-- BUSINESS DETAILS -->

                    <div class="application-details">


                        <div class="application-detail">

                            <span>Category</span>

                            <strong>
                                <?= h($application['category_name']) ?>
                            </strong>

                        </div>


                        <div class="application-detail">

                            <span>Submitted</span>

                            <strong>
                                <?= h($application['submitted_at']) ?>
                            </strong>

                        </div>


                        <div class="application-detail">

                            <span>Phone</span>

                            <strong>
                                <?= h($application['phone'] ?: 'Not provided') ?>
                            </strong>

                        </div>


                        <div class="application-detail">

                            <span>Email</span>

                            <strong>
                                <?= h($application['email'] ?: 'Not provided') ?>
                            </strong>

                        </div>


                        <div class="application-detail full-width">

                            <span>Business Address</span>

                            <strong>
                                <?= h($application['address']) ?>
                            </strong>

                        </div>


                        <div class="application-detail full-width">

                            <span>Description</span>

                            <strong>
                                <?= h($application['description'] ?: 'No description provided') ?>
                            </strong>

                        </div>


                    </div>


                    <!--
                         PENDING APPLICATION REVIEW
                   = -->

                    <?php if ($application['application_status'] === 'PENDING'): ?>


                        <form
                            method="POST"
                            class="application-review"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION['application_csrf']) ?>"
                            >

                            <input
                                type="hidden"
                                name="application_id"
                                value="<?= (int) $application['application_id'] ?>"
                            >


                            <label>
                                Review Remarks
                            </label>

                            <textarea
                                name="review_remarks"
                                rows="3"
                                placeholder="Enter review remarks..."
                            ></textarea>


                            <div class="application-actions">


                                <!-- APPROVE -->

                                <button
                                    type="submit"
                                    name="action"
                                    value="APPROVED"
                                    class="application-action-button approve"
                                >
                                    Approve Business
                                </button>


                                <!-- REJECT -->

                                <button
                                    type="submit"
                                    name="action"
                                    value="REJECTED"
                                    class="application-action-button reject"
                                    onclick="return confirm('Are you sure you want to reject this application?')"
                                >
                                    Reject Business
                                </button>


                            </div>

                        </form>


                    <?php else: ?>


                        <!-- PREVIOUS REVIEW REMARKS -->

                        <div class="application-reviewed">

                            <strong>Review Remarks</strong>

                            <p>
                                <?= h(
                                    $application['review_remarks'] ?: 'No remarks provided.'
                                ) ?>
                            </p>

                        </div>


                    <?php endif; ?>


                </article>

            <?php endforeach; ?>


        <?php endif; ?>


    </div>

</main>


</body>
</html>

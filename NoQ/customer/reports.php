
<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../patterns/proxy/LoginAccessProxy.php';

$conn = Database::getInstance()->getConnection();

// Preserve Proxy design pattern and customer authentication.
$accessProxy = new LoginAccessProxy($conn);
$accessProxy->protect('customer');

$customerId = (int) $_SESSION['customer_id'];


//
// 1. CSRF PROTECTION
//

if (empty($_SESSION['report_csrf'])) {
    $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';


//
// 2. GET ACTIVE BUSINESSES
//

$sql = "SELECT business_id, business_name
        FROM business
        WHERE business_status = 'ACTIVE'
        AND approval_status = 'APPROVED'
        ORDER BY business_name";

$stmt = $conn->prepare($sql);
$stmt->execute();

$businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);


//
// 3. SUBMIT CUSTOMER COMPLAINT
//

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['report_csrf'], $token)
    ) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $businessId = (int)($_POST['business_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (
            $businessId <= 0 ||
            $subject === '' ||
            $description === ''
        ) {

            $message = "Please complete all fields.";
            $messageType = "error";

        } elseif (mb_strlen($subject) > 150) {

            $message = "Subject cannot exceed 150 characters.";
            $messageType = "error";

        } else {

            // Verify selected business is active and approved.

            $sql = "SELECT business_id
                    FROM business
                    WHERE business_id = ?
                    AND business_status = 'ACTIVE'
                    AND approval_status = 'APPROVED'";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$businessId]);

            if (!$stmt->fetchColumn()) {

                $message = "Please select a valid business.";
                $messageType = "error";

            } else {

                $sql = "INSERT INTO customer_report
                        (
                            customer_id,
                            business_id,
                            subject,
                            description,
                            report_status
                        )
                        VALUES (?, ?, ?, ?, 'PENDING')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $customerId,
                    $businessId,
                    $subject,
                    $description
                ]);

                $message = "Your complaint has been submitted successfully.";
                $messageType = "success";

                $_SESSION['report_csrf'] =
                    bin2hex(random_bytes(32));

            }
        }
    }
}


//
// 4. GET CUSTOMER'S PREVIOUS COMPLAINTS
//

$sql = "SELECT
            cr.report_id,
            cr.subject,
            cr.description,
            cr.report_status,
            cr.created_at,
            b.business_name

        FROM customer_report cr

        INNER JOIN business b
            ON cr.business_id = b.business_id

        WHERE cr.customer_id = ?

        ORDER BY cr.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$customerId]);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);


//
// 5. HELPER FUNCTIONS
//

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function reportStatusClass($status): string
{
    $status = strtoupper(trim((string)$status));

    return match ($status) {
        'PENDING' => 'report-pending',
        'REVIEWED', 'UNDER_REVIEW' => 'report-review',
        'RESOLVED' => 'report-resolved',
        'REJECTED' => 'report-rejected',
        default => 'report-neutral'
    };
}

function reportStatusLabel($status): string
{
    return ucwords(strtolower(str_replace('_', ' ', $status)));
}


//
// 6. PAGE HEADER
//

$pageTitle = 'Submit a Complaint - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*===
   CUSTOMER REPORTS - NOQ DESIGN SYSTEM
=== */

.reports-page {
    min-height: 100vh;
    padding: 26px;
    background: var(--noq-cream);
}

.reports-container {
    width: 100%;
    max-width: 1150px;
    margin: 0 auto;
}


/*===
   PAGE HEADER
=== */

.reports-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding: 22px 26px;
    margin-bottom: 22px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: var(--noq-radius);
    box-shadow: var(--noq-shadow);
}

.reports-header h1 {
    color: var(--noq-cream);
    font-size: 26px;
    margin-bottom: 5px;
}

.reports-header p {
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .9;
}

.reports-header .noq-button {
    margin: 0;
}


/*===
   MESSAGES
=== */

.report-message {
    padding: 14px 18px;
    margin-bottom: 20px;
    border-radius: var(--noq-radius-small);
    font-size: 13px;
    font-weight: 700;
    animation: reportMessageIn .25s ease;
}

.report-message.success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.report-message.error {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

@keyframes reportMessageIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/*===
   REUSABLE CARD COMPONENT
=== */

.reports-card-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
}

.reports-card-list .noq-card-wrapper {
    width: 100%;
    height: auto !important;
    min-height: 0 !important;
    --card-height: auto !important;
}

.reports-card-list .noq-card-content {
    position: relative;
    inset: auto;

    width: 100%;
    height: auto !important;
    min-height: 0 !important;

    padding: 24px;

    display: block;
    text-align: left;
    overflow: visible;
}


/*===
   CARD HEADINGS
=== */

.report-card-heading {
    margin-bottom: 20px;
}

.report-card-heading h2 {
    color: var(--noq-cream);
    font-size: 21px;
    margin-bottom: 5px;
}

.report-card-heading p {
    color: var(--noq-cream);
    font-size: 12px;
    opacity: .85;
}


/*===
   FORM
=== */

.report-form {
    width: 100%;
}

.report-form-group {
    margin-bottom: 17px;
}

.report-form-group label {
    display: block;
    color: var(--noq-cream);
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 7px;
}

.report-form-group input,
.report-form-group select,
.report-form-group textarea {
    display: block;
    width: 100%;

    padding: 12px 14px;

    background: var(--noq-white);
    color: var(--noq-navy);

    border: 1px solid var(--noq-sage);
    border-radius: var(--noq-radius-small);

    font-family: var(--noq-font);
    font-size: 13px;

    outline: none;
    transition: .2s ease;
}

.report-form-group input:focus,
.report-form-group select:focus,
.report-form-group textarea:focus {
    border-color: var(--noq-orange);
    box-shadow: 0 0 0 3px rgba(252, 129, 24, .15);
}

.report-form-group textarea {
    min-height: 115px;
    resize: vertical;
}

.report-form-group input::placeholder,
.report-form-group textarea::placeholder {
    color: #82919a;
}

.report-form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
}

.report-form-footer button {
    margin: 0;
}


/*===
   PREVIOUS REPORTS
=== */

.reports-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.report-item {
    background: rgba(250, 237, 219, .08);
    border: 1px solid rgba(250, 237, 219, .22);
    border-radius: 9px;
    padding: 17px 19px;
}

.report-item-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 10px;
}

.report-item h3 {
    color: var(--noq-cream);
    font-size: 16px;
    margin-bottom: 4px;
    overflow-wrap: anywhere;
}

.report-business {
    color: var(--noq-cream);
    font-size: 12px;
    opacity: .8;
}

.report-description {
    color: var(--noq-cream);
    font-size: 13px;
    line-height: 1.65;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.report-item-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;

    margin-top: 13px;
    padding-top: 11px;

    border-top: 1px solid rgba(250, 237, 219, .2);
}

.report-date {
    color: var(--noq-cream);
    font-size: 11px;
    opacity: .8;
}


/*===
   REPORT STATUS - IMPROVED CONTRAST
=== */

.report-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 7px 14px;
    border-radius: 20px;

    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.report-pending {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.report-review {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.report-resolved {
    background: var(--noq-cream);
    color: var(--noq-navy);
}

.report-rejected {
    background: #a94336;
    color: var(--noq-cream);
}

.report-neutral {
    background: var(--noq-white);
    color: var(--noq-navy);
}

/*===
   EMPTY STATE
=== */

.reports-empty {
    padding: 25px 18px;
    border: 1px dashed rgba(250, 237, 219, .45);
    border-radius: 9px;
    text-align: center;
}

.reports-empty p {
    color: var(--noq-cream);
    font-size: 13px;
    opacity: .85;
}


/*===
   RESPONSIVE
=== */

@media (max-width: 768px) {

    .reports-page {
        padding: 17px;
    }

    .reports-header {
        padding: 20px;
        align-items: flex-start;
    }

    .reports-header h1 {
        font-size: 23px;
    }

    .reports-card-list .noq-card-content {
        padding: 19px;
    }

    .report-item {
        padding: 15px;
    }

}

@media (max-width: 480px) {

    .reports-header {
        flex-direction: column;
        align-items: stretch;
    }

    .reports-header .noq-button {
        width: 100%;
    }

    .report-form-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .report-form-footer button {
        width: 100%;
    }

    .report-item-top {
        flex-direction: column;
    }

}

</style>


<main class="reports-page">

    <div class="reports-container">


        <!-- PAGE HEADER -->

        <section class="reports-header">

            <div>
                <h1>Customer Complaints</h1>

                <p>
                    Submit a complaint and follow its review status.
                </p>
            </div>

            <a
                href="dashboard.php"
                class="noq-button noq-button-sage noq-button-medium"
            >
                Back to Dashboard
            </a>

        </section>


        <!-- SUBMISSION MESSAGE -->

        <?php if ($message !== ''): ?>

            <div class="report-message <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <div class="reports-card-list">


            <!-- =================================
                 SUBMIT COMPLAINT CARD
            ================================== -->

            <?php

            $cardWidth = '100%';
            $cardHeight = 'auto';

            ob_start();

            ?>

            <div class="report-card-heading">

                <h2>Submit a Complaint</h2>

                <p>
                    Tell us about an issue you experienced with a business.
                    Our administration team will review your complaint.
                </p>

            </div>


            <form method="POST" class="report-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['report_csrf']) ?>"
                >


                <div class="report-form-group">

                    <label for="business_id">
                        Select Business
                    </label>

                    <select
                        name="business_id"
                        id="business_id"
                        required
                    >

                        <option value="">
                            Choose the business you want to report
                        </option>

                        <?php foreach ($businesses as $business): ?>

                            <option
                                value="<?= (int)$business['business_id'] ?>"
                                <?= (
                                    (int)($_POST['business_id'] ?? 0)
                                    === (int)$business['business_id']
                                ) ? 'selected' : '' ?>
                            >
                                <?= h($business['business_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="report-form-group">

                    <label for="subject">
                        Complaint Subject
                    </label>

                    <input
                        type="text"
                        name="subject"
                        id="subject"
                        maxlength="150"
                        placeholder="Briefly describe your issue"
                        value="<?= h($_POST['subject'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="report-form-group">

                    <label for="description">
                        Complaint Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        placeholder="Explain what happened and provide relevant details..."
                        required
                    ><?= h($_POST['description'] ?? '') ?></textarea>

                </div>


                <div class="report-form-footer">

                    <button
                        type="submit"
                        class="noq-button noq-button-orange noq-button-medium"
                        id="reportSubmitButton"
                    >
                        Submit Complaint
                    </button>

                </div>

            </form>


            <?php

            $cardContent = ob_get_clean();

            include __DIR__ . '/../includes/components/card.php';

            ?>


            <!-- =================================
                 PREVIOUS COMPLAINTS CARD
            ================================== -->

            <?php

            $cardWidth = '100%';
            $cardHeight = 'auto';

            ob_start();

            ?>

            <div class="report-card-heading">

                <h2>My Submitted Complaints</h2>

                <p>
                    Review your previous complaints and their current status.
                </p>

            </div>


            <?php if (count($reports) > 0): ?>

                <div class="reports-list">

                    <?php foreach ($reports as $report): ?>

                        <article class="report-item">

                            <div class="report-item-top">

                                <div>

                                    <h3>
                                        <?= h($report['subject']) ?>
                                    </h3>

                                    <p class="report-business">
                                        <?= h($report['business_name']) ?>
                                    </p>

                                </div>

                                <span class="report-status <?= h(
                                    reportStatusClass($report['report_status'])
                                ) ?>">
                                    <?= h(
                                        reportStatusLabel($report['report_status'])
                                    ) ?>
                                </span>

                            </div>


                            <p class="report-description">
                                <?= h($report['description']) ?>
                            </p>


                            <div class="report-item-bottom">

                                <span class="report-date">
                                    Complaint #<?= (int)$report['report_id'] ?>
                                    &nbsp; · &nbsp;
                                    <?= h(date(
                                        'd M Y, h:i A',
                                        strtotime($report['created_at'])
                                    )) ?>
                                </span>

                                <span class="report-date">
                                    <?= h(reportStatusLabel($report['report_status'])) ?>
                                </span>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="reports-empty">

                    <p>
                        You haven't submitted any complaints yet.
                        Your submitted complaints will appear here.
                    </p>

                </div>

            <?php endif; ?>


            <?php

            $cardContent = ob_get_clean();

            include __DIR__ . '/../includes/components/card.php';

            ?>


        </div>

    </div>

</main>


<script>

// Prevent accidental double submission.

document.addEventListener('DOMContentLoaded', function () {

    const form = document.querySelector('.report-form');
    const submitButton = document.getElementById('reportSubmitButton');

    if (form && submitButton) {

        form.addEventListener('submit', function () {

            if (!form.checkValidity()) {
                return;
            }

            submitButton.disabled = true;
            submitButton.textContent = 'Submitting...';

        });

    }

});

</script>

</body>
</html>


<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();


// HELPER

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// CSRF PROTECTION

if (empty($_SESSION['report_csrf'])) {
    $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
}

$message = '';

$allowedStatuses = [
    'pending',
    'reviewed',
    'resolved',
    'rejected'
];


// UPDATE COMPLAINT STATUS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['report_csrf'], $token)
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $reportId = (int)($_POST['report_id'] ?? 0);

        $newStatus = strtolower(
            trim($_POST['report_status'] ?? '')
        );

        if (
            $reportId <= 0 ||
            !in_array($newStatus, $allowedStatuses, true)
        ) {

            $message = "Invalid complaint information.";

        } else {

            if ($newStatus === 'pending') {

                $sql = "UPDATE customer_report
                        SET report_status = ?,
                            reviewed_at = NULL
                        WHERE report_id = ?";

            } else {

                $sql = "UPDATE customer_report
                        SET report_status = ?,
                            reviewed_at = CURRENT_TIMESTAMP
                        WHERE report_id = ?";

            }

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $newStatus,
                $reportId
            ]);

            $_SESSION['report_csrf'] =
                bin2hex(random_bytes(32));

            $searchRedirect = trim(
                $_POST['return_search'] ?? ''
            );

            $statusRedirect = strtoupper(
                trim($_POST['return_status'] ?? '')
            );

            $redirectParams = [];

            if ($searchRedirect !== '') {
                $redirectParams['search'] = $searchRedirect;
            }

            if (
                in_array(
                    $statusRedirect,
                    array_map('strtoupper', $allowedStatuses),
                    true
                )
            ) {
                $redirectParams['status'] = $statusRedirect;
            }

            $redirectUrl = 'reports.php';

            if (!empty($redirectParams)) {
                $redirectUrl .= '?' . http_build_query($redirectParams);
            }

            header("Location: " . $redirectUrl);
            exit;

        }
    }
}


// SEARCH AND FILTER

$search = trim($_GET['search'] ?? '');

$status = strtoupper(
    trim($_GET['status'] ?? '')
);

$params = [];

$sql = "SELECT
            cr.report_id,
            cr.customer_id,
            cr.business_id,
            cr.subject,
            cr.description,
            cr.report_status,
            cr.created_at,
            cr.reviewed_at,
            c.name AS customer_name,
            b.business_name

        FROM customer_report cr

        LEFT JOIN customer c
            ON cr.customer_id = c.customer_id

        LEFT JOIN business b
            ON cr.business_id = b.business_id

        WHERE 1 = 1";


if ($search !== '') {

    $sql .= " AND (
        c.name LIKE ?
        OR b.business_name LIKE ?
        OR cr.subject LIKE ?
        OR cr.description LIKE ?
    )";

    $term = "%{$search}%";

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;

}


if (
    in_array(
        $status,
        array_map('strtoupper', $allowedStatuses),
        true
    )
) {

    $sql .= " AND UPPER(cr.report_status) = ?";

    $params[] = $status;

}


$sql .= " ORDER BY cr.created_at DESC";

$stmt = $conn->prepare($sql);

$stmt->execute($params);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalReports = count($reports);


// STATUS COUNTS

$statusCounts = [
    'pending' => 0,
    'reviewed' => 0,
    'resolved' => 0,
    'rejected' => 0
];

foreach ($reports as $report) {

    $currentStatus = strtolower($report['report_status']);

    if (isset($statusCounts[$currentStatus])) {
        $statusCounts[$currentStatus]++;
    }

}


// PAGE HEADER

$pageTitle = 'Reports - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ ADMIN REPORTS */

.admin-reports-page {

    --admin-navy: #0C4461;
    --admin-sage: #7D9F81;
    --admin-cream: #FAEDDB;
    --admin-orange: #FC8118;

    min-height: 100vh;

    padding: 30px 35px;

    background: var(--admin-cream);
}

.admin-reports-container {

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

    margin-bottom: 22px;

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
   NAVIGATION */

.admin-back-link {

    display: inline-block;

    margin-bottom: 22px;

    color: var(--admin-navy);

    font-size: 13px;
    font-weight: 700;

    text-decoration: none;
}

.admin-back-link:hover {
    color: var(--admin-sage);
}


/*
   FEEDBACK */

.report-message {

    padding: 13px 17px;

    margin-bottom: 20px;

    background: var(--admin-orange);
    color: white;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 700;
}


/*
   REPORT OVERVIEW */

.report-overview {

    display: grid;

    grid-template-columns: repeat(4, minmax(0, 1fr));

    gap: 14px;

    margin-bottom: 25px;
}

.report-stat {

    padding: 20px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 11px;

    box-shadow: 0 3px 12px rgba(12,68,97,.1);
}

.report-stat h2 {

    color: var(--admin-cream);

    font-size: 29px;
    font-weight: 800;

    margin: 0 0 7px;
}

.report-stat p {

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 600;

    margin: 0;

    opacity: .85;
}


/*
   STAT ACCENTS */

.report-stat.pending {
    border-bottom: 4px solid var(--admin-orange);
}

.report-stat.reviewed {
    border-bottom: 4px solid #7D9F81;
}

.report-stat.resolved {
    border-bottom: 4px solid #A6C7A5;
}

.report-stat.rejected {
    border-bottom: 4px solid #D47B70;
}


/*
   SEARCH AND FILTER */

.report-filter-section {

    padding: 23px;

    margin-bottom: 25px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.report-filter-section h2 {

    color: var(--admin-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 17px;
}

.report-filter-form {

    display: grid;

    grid-template-columns: minmax(0, 2fr) minmax(150px, 1fr) auto auto;

    gap: 12px;

    align-items: end;
}

.report-filter-field label {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.report-filter-field input,
.report-filter-field select {

    width: 100%;
    height: 43px;

    padding: 9px 12px;

    border: 1px solid var(--admin-sage);
    border-radius: 7px;

    background: var(--admin-cream);
    color: var(--admin-navy);

    font-family: inherit;
    font-size: 12px;

    outline: none;
}

.report-filter-button {

    height: 43px;

    padding: 0 20px;

    border: none;
    border-radius: 7px;

    background: var(--admin-sage);
    color: white;

    font-size: 12px;
    font-weight: 700;

    cursor: pointer;

    transition: .2s ease;
}

.report-filter-button:hover {

    background: #6B8E70;
    transform: translateY(-2px);
}

.report-clear {

    height: 43px;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 0 15px;

    border: 1px solid var(--admin-cream);
    border-radius: 7px;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    text-decoration: none;
}

.report-clear:hover {

    background: var(--admin-cream);
    color: var(--admin-navy);
}


/*
   RESULTS HEADING */

.report-results-heading {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    margin-bottom: 18px;
}

.report-results-heading h2 {

    color: var(--admin-navy);

    font-size: 22px;
    font-weight: 700;

    margin: 0;
}

.report-count {

    padding: 8px 13px;

    background: var(--admin-sage);
    color: white;

    border-radius: 7px;

    font-size: 12px;
    font-weight: 700;
}


/*
   REPORT GRID */

.report-grid {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 18px;
}


/*
   REPORT CARD */

.report-card {

    min-width: 0;

    padding: 22px;

    display: flex;
    flex-direction: column;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);

    transition: transform .2s ease;
}

.report-card:hover {
    transform: translateY(-2px);
}


/*
   REPORT CARD HEADER */

.report-card-header {

    display: flex;
    align-items: flex-start;
    justify-content: space-between;

    gap: 12px;

    margin-bottom: 16px;
}

.report-card-header h3 {

    color: var(--admin-cream);

    font-size: 18px;
    font-weight: 700;

    line-height: 1.4;

    margin: 0;

    overflow-wrap: anywhere;
}

.report-id {

    color: var(--admin-sage);

    font-size: 11px;
    font-weight: 700;

    margin-bottom: 6px;
}


/*
   STATUS BADGES */

.report-status {

    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 800;

    white-space: nowrap;
}

.report-status.pending {

    background: var(--admin-orange);
    color: white;
}

.report-status.reviewed {

    background: #6389B5;
    color: white;
}

.report-status.resolved {

    background: var(--admin-sage);
    color: white;
}

.report-status.rejected {

    background: #A94C45;
    color: white;
}


/*
   REPORT DETAILS */

.report-details {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 10px;

    margin-bottom: 15px;
}

.report-detail {

    min-width: 0;

    padding: 11px;

    background: rgba(250,237,219,.09);

    border-radius: 8px;
}

.report-detail span {

    display: block;

    color: var(--admin-sage);

    font-size: 10px;
    font-weight: 700;

    margin-bottom: 5px;
}

.report-detail strong {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 500;

    line-height: 1.5;

    overflow-wrap: anywhere;
}


/*
   DESCRIPTION */

.report-description {

    padding: 14px;

    margin-bottom: 17px;

    background: rgba(250,237,219,.09);

    border-radius: 8px;
}

.report-description span {

    display: block;

    color: var(--admin-sage);

    font-size: 11px;
    font-weight: 700;

    margin-bottom: 7px;
}

.report-description p {

    color: var(--admin-cream);

    font-size: 12px;
    line-height: 1.7;

    margin: 0;

    overflow-wrap: anywhere;

    white-space: pre-wrap;
}


/*
   UPDATE STATUS */

.report-update-section {

    margin-top: auto;

    padding-top: 16px;

    border-top: 1px solid rgba(250,237,219,.2);
}

.report-update-section label {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 9px;
}

.report-update-form {

    display: flex;
    align-items: center;

    gap: 10px;
}

.report-update-form select {

    flex: 1;
    min-width: 0;

    height: 43px;

    padding: 9px 10px;

    border: 1px solid var(--admin-sage);
    border-radius: 7px;

    background: var(--admin-cream);
    color: var(--admin-navy);

    font-family: inherit;
    font-size: 12px;
}


/*
   UPDATE BUTTON */

.report-update-form .noq-button {

    flex-shrink: 0;

    min-width: 105px;
    white-space: nowrap;
}


/*
   EMPTY STATE */

.report-empty {

    padding: 45px 20px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 12px;

    text-align: center;

    font-size: 14px;
}


/*
   RESPONSIVE */

@media(max-width: 950px) {

    .report-overview {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .report-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 650px) {

    .admin-reports-page {
        padding: 20px 13px;
    }

    .admin-page-header {
        padding: 18px;
        gap: 12px;
    }

    .admin-page-logo {
        width: 85px;
        height: 50px;
    }

    .admin-page-header h1 {
        font-size: 21px;
    }

    .report-filter-form {
        grid-template-columns: 1fr;
    }

    .report-filter-button,
    .report-clear {
        width: 100%;
    }

    .report-details {
        grid-template-columns: 1fr;
    }

    .report-card {
        padding: 17px;
    }

    .report-update-form {
        flex-direction: column;
        align-items: stretch;
    }

    .report-update-form select {
        width: 100%;
    }

    .report-update-form .noq-button {
        width: 100%;
    }

}

@media(max-width: 420px) {

    .report-overview {
        gap: 9px;
    }

    .report-stat {
        padding: 14px;
    }

    .report-stat h2 {
        font-size: 24px;
    }

    .report-card-header {
        flex-direction: column;
    }

}

</style>


<main class="admin-reports-page">

    <div class="admin-reports-container">


        <!-- 
             PAGE HEADER
        = -->

        <header class="admin-page-header">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="admin-page-logo"
            >

            <h1>Customer Complaints</h1>

        </header>


        <!-- BACK NAVIGATION -->

        <a
            href="dashboard.php"
            class="admin-back-link"
        >
            &larr; Back to Admin Dashboard
        </a>


        <!-- FEEDBACK -->

        <?php if ($message !== ''): ?>

            <div class="report-message">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- 
             STATUS OVERVIEW
        = -->

        <section class="report-overview">


            <div class="report-stat pending">

                <h2><?= $statusCounts['pending'] ?></h2>

                <p>Pending</p>

            </div>


            <div class="report-stat reviewed">

                <h2><?= $statusCounts['reviewed'] ?></h2>

                <p>Reviewed</p>

            </div>


            <div class="report-stat resolved">

                <h2><?= $statusCounts['resolved'] ?></h2>

                <p>Resolved</p>

            </div>


            <div class="report-stat rejected">

                <h2><?= $statusCounts['rejected'] ?></h2>

                <p>Rejected</p>

            </div>


        </section>


        <!-- 
             SEARCH AND FILTER
        = -->

        <section class="report-filter-section">

            <h2>Search and Filter</h2>

            <form method="GET" class="report-filter-form">


                <div class="report-filter-field">

                    <label for="reportSearch">
                        Search Complaints
                    </label>

                    <input
                        type="text"
                        id="reportSearch"
                        name="search"
                        placeholder="Customer, business or complaint"
                        value="<?= h($search) ?>"
                    >

                </div>


                <div class="report-filter-field">

                    <label for="reportStatus">
                        Complaint Status
                    </label>

                    <select
                        id="reportStatus"
                        name="status"
                    >

                        <option value="">
                            All Statuses
                        </option>

                        <?php foreach ($allowedStatuses as $s): ?>

                            <option
                                value="<?= h(strtoupper($s)) ?>"
                                <?= $status === strtoupper($s) ? 'selected' : '' ?>
                            >
                                <?= h(ucfirst($s)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <button
                    type="submit"
                    class="report-filter-button"
                >
                    Search
                </button>


                <a
                    href="reports.php"
                    class="report-clear"
                >
                    Clear
                </a>


            </form>

        </section>


        <!-- 
             REPORT RESULTS
        = -->

        <section class="report-results-section">


            <div class="report-results-heading">

                <h2>All Complaints</h2>

                <span class="report-count">
                    <?= $totalReports ?> Found
                </span>

            </div>


            <?php if (empty($reports)): ?>


                <div class="report-empty">
                    No customer complaints found.
                </div>


            <?php else: ?>


                <div class="report-grid">


                    <?php foreach ($reports as $report): ?>

                        <?php

                        $reportStatus = strtolower(
                            $report['report_status']
                        );

                        ?>


                        <article class="report-card">


                            <!-- HEADER -->

                            <div class="report-card-header">

                                <div>

                                    <div class="report-id">
                                        REPORT #<?= (int)$report['report_id'] ?>
                                    </div>

                                    <h3>
                                        <?= h($report['subject']) ?>
                                    </h3>

                                </div>


                                <span class="report-status <?= h($reportStatus) ?>">
                                    <?= h(strtoupper($reportStatus)) ?>
                                </span>

                            </div>


                            <!-- INFORMATION -->

                            <div class="report-details">


                                <div class="report-detail">

                                    <span>Customer</span>

                                    <strong>
                                        <?= h($report['customer_name'] ?? 'Unknown Customer') ?>
                                    </strong>

                                </div>


                                <div class="report-detail">

                                    <span>Business</span>

                                    <strong>
                                        <?= h($report['business_name'] ?? 'Unknown Business') ?>
                                    </strong>

                                </div>


                                <div class="report-detail">

                                    <span>Submitted</span>

                                    <strong>
                                        <?= h($report['created_at']) ?>
                                    </strong>

                                </div>


                                <div class="report-detail">

                                    <span>Reviewed</span>

                                    <strong>
                                        <?= h($report['reviewed_at'] ?: 'Not reviewed') ?>
                                    </strong>

                                </div>


                            </div>


                            <!-- DESCRIPTION -->

                            <div class="report-description">

                                <span>Complaint Description</span>

                                <p><?= h($report['description']) ?></p>

                            </div>


                            <!-- UPDATE STATUS -->

                            <div class="report-update-section">

                                <label>
                                    Update Complaint Status
                                </label>


                                <form
                                    method="POST"
                                    class="report-update-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['report_csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="report_id"
                                        value="<?= (int)$report['report_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_search"
                                        value="<?= h($search) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_status"
                                        value="<?= h($status) ?>"
                                    >


                                    <select name="report_status">

                                        <?php foreach ($allowedStatuses as $s): ?>

                                            <option
                                                value="<?= h($s) ?>"
                                                <?= $reportStatus === $s ? 'selected' : '' ?>
                                            >
                                                <?= h(ucfirst($s)) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>


                                    <?php

                                    $buttonText = 'Update';
                                    $buttonHref = '#';
                                    $buttonSize = 'medium';

                                    include __DIR__ .
                                        '/../includes/components/button-sage.php';

                                    ?>


                                </form>

                            </div>


                        </article>


                    <?php endforeach; ?>


                </div>


            <?php endif; ?>


        </section>


    </div>

</main>


</body>
</html>

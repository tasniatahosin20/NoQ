
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();


// CSRF PROTECTION

if (empty($_SESSION['business_management_csrf'])) {
    $_SESSION['business_management_csrf'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";


// SUSPEND / REACTIVATE BUSINESS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['business_management_csrf'], $token)) {

        $message = "Invalid request. Refresh the page and try again.";
        $messageType = "error";

    } else {

        $businessId = (int) ($_POST['business_id'] ?? 0);
        $action = $_POST['action'] ?? '';

        if (
            $businessId <= 0 ||
            !in_array($action, ['SUSPEND', 'REACTIVATE'], true)
        ) {

            $message = "Invalid business action.";
            $messageType = "error";

        } else {

            try {

                $conn->beginTransaction();

                $stmt = $conn->prepare(
                    "SELECT business_id, approval_status, business_status
                     FROM business
                     WHERE business_id = ?
                     FOR UPDATE"
                );

                $stmt->execute([$businessId]);

                $business = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$business) {
                    throw new Exception("Business not found.");
                }

                if ($business['approval_status'] !== 'APPROVED') {
                    throw new Exception(
                        "Only approved businesses can be managed."
                    );
                }

                if ($action === 'SUSPEND') {

                    if ($business['business_status'] !== 'ACTIVE') {
                        throw new Exception(
                            "This business is not currently active."
                        );
                    }

                    $newBusinessStatus = 'SUSPENDED';
                    $newAccountStatus = 'SUSPENDED';

                    $successMessage = "Business suspended successfully.";

                } else {

                    if ($business['business_status'] !== 'SUSPENDED') {
                        throw new Exception(
                            "Only suspended businesses can be reactivated."
                        );
                    }

                    $newBusinessStatus = 'ACTIVE';
                    $newAccountStatus = 'ACTIVE';

                    $successMessage = "Business reactivated successfully.";

                }


                // Update business status

                $updateBusiness = $conn->prepare(
                    "UPDATE business
                     SET business_status = ?
                     WHERE business_id = ?"
                );

                $updateBusiness->execute([
                    $newBusinessStatus,
                    $businessId
                ]);


                // Update associated business accounts

                $updateAccounts = $conn->prepare(
                    "UPDATE business_account
                     SET account_status = ?
                     WHERE business_id = ?"
                );

                $updateAccounts->execute([
                    $newAccountStatus,
                    $businessId
                ]);


                $conn->commit();

                $message = $successMessage;

            } catch (Throwable $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = $e instanceof Exception
                    ? $e->getMessage()
                    : "Unable to update business status.";

                $messageType = "error";

            }

        }

    }

}


// SEARCH AND FILTERS

$search = trim($_GET['search'] ?? '');

$statusFilter = $_GET['status'] ?? '';

$categoryFilter = (int) ($_GET['category'] ?? 0);

$allowedStatuses = [
    'ACTIVE',
    'SUSPENDED',
    'CLOSED'
];


// GET BUSINESSES

$sql = "SELECT
            b.business_id,
            b.business_name,
            b.email,
            b.phone,
            b.business_status,
            b.created_at,
            bc.category_name

        FROM business b

        INNER JOIN business_category bc
            ON bc.category_id = b.category_id

        WHERE b.approval_status = 'APPROVED'";

$params = [];


if ($search !== '') {

    $sql .= " AND (
        b.business_name LIKE ?
        OR b.email LIKE ?
        OR b.phone LIKE ?
    )";

    $term = '%' . $search . '%';

    array_push($params, $term, $term, $term);

}


if (in_array($statusFilter, $allowedStatuses, true)) {

    $sql .= " AND b.business_status = ?";

    $params[] = $statusFilter;

}


if ($categoryFilter > 0) {

    $sql .= " AND b.category_id = ?";

    $params[] = $categoryFilter;

}


$sql .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($sql);

$stmt->execute($params);

$businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);


// GET CATEGORIES

$categories = $conn->query(
    "SELECT category_id, category_name
     FROM business_category
     ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);


// HELPER

function h($value) {

    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}


// PAGE HEADER

$pageTitle = 'Manage Businesses - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ ADMIN BUSINESS MANAGEMENT */

.admin-business-page {

    --admin-navy: #0C4461;
    --admin-sage: #7D9F81;
    --admin-cream: #FAEDDB;
    --admin-orange: #FC8118;

    min-height: 100vh;

    padding: 30px 35px;

    background: var(--admin-cream);
}

.admin-business-container {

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
    margin-bottom: 23px;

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
   BACK NAVIGATION */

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

.business-message {

    padding: 13px 17px;
    margin-bottom: 22px;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 700;
}

.business-message.success {
    background: var(--admin-sage);
    color: white;
}

.business-message.error {
    background: var(--admin-orange);
    color: white;
}


/*
   SEARCH AND FILTER */

.business-filter-section {

    padding: 23px;
    margin-bottom: 25px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.business-filter-section h2 {

    color: var(--admin-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 18px;
}

.business-filter-form {

    display: grid;

    grid-template-columns: 2fr 1fr 1fr auto auto;

    gap: 12px;
    align-items: end;
}

.business-filter-field label {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.business-filter-field input,
.business-filter-field select {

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

.business-filter-field input:focus,
.business-filter-field select:focus {

    border-color: var(--admin-orange);

    box-shadow: 0 0 0 3px rgba(252,129,24,.15);
}


/*
   FILTER BUTTONS */

.business-filter-button {

    height: 43px;
    min-width: 90px;

    padding: 0 17px;

    border: none;
    border-radius: 7px;

    background: var(--admin-sage);
    color: white;

    font-family: inherit;
    font-size: 12px;
    font-weight: 700;

    cursor: pointer;

    transition: all .2s ease;
}

.business-filter-button:hover {

    background: #6B8E70;
    transform: translateY(-2px);
}

.business-clear-link {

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

    transition: all .2s ease;
}

.business-clear-link:hover {

    background: var(--admin-cream);
    color: var(--admin-navy);
}


/*
   RESULTS HEADING */

.business-results-heading {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;
    margin-bottom: 18px;
}

.business-results-heading h2 {

    color: var(--admin-navy);

    font-size: 22px;
    font-weight: 700;

    margin: 0;
}

.business-result-count {

    padding: 8px 13px;

    background: var(--admin-sage);
    color: white;

    border-radius: 7px;

    font-size: 12px;
    font-weight: 700;

    white-space: nowrap;
}


/*
   BUSINESS GRID */

.business-grid {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 18px;
}


/*
   BUSINESS CARD */

.business-card {

    min-width: 0;

    padding: 21px;

    display: flex;
    flex-direction: column;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);

    transition: transform .2s ease;
}

.business-card:hover {
    transform: translateY(-2px);
}


/*
   CARD HEADER */

.business-card-header {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 12px;

    margin-bottom: 17px;
}

.business-card-header h3 {

    color: var(--admin-cream);

    font-size: 19px;
    font-weight: 700;

    line-height: 1.4;

    margin: 0;

    overflow-wrap: anywhere;
}


/*
   STATUS BADGES */

.business-status {

    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 800;

    white-space: nowrap;
}

.business-status.ACTIVE {
    background: var(--admin-sage);
    color: white;
}

.business-status.SUSPENDED {
    background: var(--admin-orange);
    color: white;
}

.business-status.CLOSED {
    background: #A94C45;
    color: white;
}


/*
   COMPACT BUSINESS INFORMATION */

.business-details {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 10px;

    margin-bottom: 18px;
}

.business-detail {

    min-width: 0;

    padding: 12px;

    background: rgba(250,237,219,.09);

    border-radius: 8px;
}

.business-detail span {

    display: block;

    color: var(--admin-sage);

    font-size: 11px;
    font-weight: 700;

    margin-bottom: 6px;
}

.business-detail strong {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 500;

    line-height: 1.6;

    overflow-wrap: anywhere;
}


/*
   CARD ACTIONS */

.business-card-actions {

    display: flex;
    align-items: center;

    gap: 10px;

    margin-top: auto;
    padding-top: 15px;

    border-top: 1px solid rgba(250,237,219,.2);
}

.business-status-form {

    width: 100%;
}

.business-status-button {

    width: 100%;
    min-height: 44px;

    padding: 10px 14px;

    border: none;
    border-radius: 7px;

    color: white;

    font-family: inherit;
    font-size: 12px;
    font-weight: 700;

    cursor: pointer;

    transition: all .2s ease;
}

.business-status-button.suspend {
    background: var(--admin-orange);
}

.business-status-button.reactivate {
    background: var(--admin-sage);
}

.business-status-button:hover {

    filter: brightness(.92);

    transform: translateY(-2px);

    box-shadow: 0 4px 10px rgba(0,0,0,.15);
}


/*
   EMPTY STATE */

.business-empty {

    padding: 45px 20px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 12px;

    text-align: center;

    font-size: 15px;
}


/*
   RESPONSIVE */

@media(max-width: 1050px) {

    .business-filter-form {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media(max-width: 768px) {

    .admin-business-page {
        padding: 22px 17px;
    }

    .admin-page-header {
        padding: 20px;
    }

    .admin-page-header h1 {
        font-size: 23px;
    }

    .business-filter-section {
        padding: 19px;
    }

}

@media(max-width: 520px) {

    .admin-business-page {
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

    .business-filter-form {
        grid-template-columns: 1fr;
    }

    .business-filter-button,
    .business-clear-link {
        width: 100%;
    }

    .business-grid {
        grid-template-columns: 1fr;
    }

    .business-card {
        padding: 17px;
    }

    .business-card-header {
        align-items: flex-start;
    }

    .business-details {
        grid-template-columns: 1fr;
    }

}

</style>


<main class="admin-business-page">

    <div class="admin-business-container">


        <!-- 
             PAGE HEADER
        = -->

        <header class="admin-page-header">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="admin-page-logo"
            >

            <h1>Manage Businesses</h1>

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

            <div class="business-message <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- 
             SEARCH AND FILTER
        = -->

        <section class="business-filter-section">

            <h2>Search and Filter</h2>

            <form method="GET" class="business-filter-form">


                <div class="business-filter-field">

                    <label for="businessSearch">
                        Search Business
                    </label>

                    <input
                        type="text"
                        id="businessSearch"
                        name="search"
                        placeholder="Name, email or phone"
                        value="<?= h($search) ?>"
                    >

                </div>


                <div class="business-filter-field">

                    <label for="businessStatus">
                        Business Status
                    </label>

                    <select
                        id="businessStatus"
                        name="status"
                    >

                        <option value="">All Statuses</option>

                        <?php foreach ($allowedStatuses as $status): ?>

                            <option
                                value="<?= h($status) ?>"
                                <?= $statusFilter === $status ? 'selected' : '' ?>
                            >
                                <?= h($status) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="business-filter-field">

                    <label for="businessCategory">
                        Category
                    </label>

                    <select
                        id="businessCategory"
                        name="category"
                    >

                        <option value="0">All Categories</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category['category_id'] ?>"
                                <?= $categoryFilter === (int) $category['category_id'] ? 'selected' : '' ?>
                            >
                                <?= h($category['category_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <button
                    type="submit"
                    class="business-filter-button"
                >
                    Apply
                </button>


                <a
                    href="businesses.php"
                    class="business-clear-link"
                >
                    Clear
                </a>


            </form>

        </section>


        <!-- 
             BUSINESS RESULTS
        = -->

        <section class="business-results-section">


            <div class="business-results-heading">

                <h2>Registered Businesses</h2>

                <span class="business-result-count">
                    <?= count($businesses) ?> Found
                </span>

            </div>


            <?php if (empty($businesses)): ?>


                <div class="business-empty">
                    No approved businesses match your search.
                </div>


            <?php else: ?>


                <div class="business-grid">


                    <?php foreach ($businesses as $business): ?>


                        <article class="business-card">


                            <!-- BUSINESS NAME AND STATUS -->

                            <div class="business-card-header">

                                <h3>
                                    <?= h($business['business_name']) ?>
                                </h3>

                                <span class="business-status <?= h($business['business_status']) ?>">
                                    <?= h($business['business_status']) ?>
                                </span>

                            </div>


                            <!-- COMPACT BUSINESS INFORMATION -->

                            <div class="business-details">


                                <div class="business-detail">

                                    <span>Category</span>

                                    <strong>
                                        <?= h($business['category_name']) ?>
                                    </strong>

                                </div>


                                <div class="business-detail">

                                    <span>Registered</span>

                                    <strong>
                                        <?= h($business['created_at']) ?>
                                    </strong>

                                </div>


                                <div class="business-detail">

                                    <span>Email</span>

                                    <strong>
                                        <?= h($business['email'] ?: 'Not provided') ?>
                                    </strong>

                                </div>


                                <div class="business-detail">

                                    <span>Phone</span>

                                    <strong>
                                        <?= h($business['phone'] ?: 'Not provided') ?>
                                    </strong>

                                </div>


                            </div>


                            <!-- SUSPEND / REACTIVATE -->

                            <div class="business-card-actions">


                                <?php if ($business['business_status'] === 'ACTIVE'): ?>


                                    <form
                                        method="POST"
                                        class="business-status-form"
                                        onsubmit="return confirm('Suspend this business and disable its business login account?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['business_management_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="business_id"
                                            value="<?= (int) $business['business_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="SUSPEND"
                                            class="business-status-button suspend"
                                        >
                                            Suspend Business
                                        </button>

                                    </form>


                                <?php elseif ($business['business_status'] === 'SUSPENDED'): ?>


                                    <form
                                        method="POST"
                                        class="business-status-form"
                                        onsubmit="return confirm('Reactivate this business and its login account?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['business_management_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="business_id"
                                            value="<?= (int) $business['business_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="REACTIVATE"
                                            class="business-status-button reactivate"
                                        >
                                            Reactivate Business
                                        </button>

                                    </form>


                                <?php else: ?>


                                    <span style="
                                        color:var(--admin-cream);
                                        font-size:12px;
                                    ">
                                        No status action available
                                    </span>


                                <?php endif; ?>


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

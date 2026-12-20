<?php

session_start();

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/../patterns/factory/ServiceFactoryRegistry.php";

$conn = Database::getInstance()->getConnection();


/*
   1. VERIFY BUSINESS ACCESS */

if (
    !isset($_SESSION['business_id']) ||
    !isset($_SESSION['business_account_id'])
) {
    header("Location: login.php");
    exit;
}

$businessId = (int) $_SESSION['business_id'];
$accountId = (int) $_SESSION['business_account_id'];

$sql = "SELECT ba.account_status,
               b.business_status,
               b.approval_status
        FROM business_account ba
        INNER JOIN business b
            ON ba.business_id = b.business_id
        WHERE ba.account_id = ?
          AND ba.business_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$accountId, $businessId]);

$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$business ||
    $business['account_status'] !== 'ACTIVE' ||
    $business['business_status'] !== 'ACTIVE' ||
    $business['approval_status'] !== 'APPROVED'
) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


/*
   2. HELPERS AND CSRF */

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

if (empty($_SESSION['service_csrf'])) {
    $_SESSION['service_csrf'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";


/*
   3. HANDLE FORM SUBMISSIONS */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['service_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';

    try {

        /* ADD SERVICE */

        if ($action === "add") {

            $name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $fee = $_POST['fee'] ?? '';
            $duration = $_POST['estimated_duration'] ?? '';

            $paymentRequired =
                isset($_POST['payment_required']) ? 1 : 0;

            if (
                $name === '' ||
                strlen($name) > 150 ||
                !is_numeric($fee) ||
                !is_numeric($duration) ||
                (float)$fee < 0 ||
                (int)$duration <= 0 ||
                (string)(int)$duration !== (string)$duration
            ) {

                $message = "Please enter valid service information.";
                $messageType = "error";

            } else {

                // Preserve Factory Pattern

                $nameLower = strtolower($name);

                if (
                    strpos($nameLower, "mri") !== false ||
                    strpos($nameLower, "blood") !== false ||
                    strpos($nameLower, "x-ray") !== false ||
                    strpos($nameLower, "x ray") !== false ||
                    strpos($nameLower, "xray") !== false ||
                    strpos($nameLower, "doctor") !== false ||
                    strpos($nameLower, "consultation") !== false
                ) {
                    $type = ServiceTypes::MEDICAL;
                } else {
                    $type = ServiceTypes::GENERAL;
                }

                $registry = ServiceFactoryRegistry::getInstance();

                $factory = $registry->getFactory($type);

                if ($factory === null) {
                    throw new Exception("Service factory not found.");
                }

                $service = $factory->createService(
                    $name,
                    $description,
                    $fee,
                    $duration,
                    $paymentRequired
                );

                $details = $service->getDetails();

                $sql = "INSERT INTO service
                        (
                            business_id,
                            service_name,
                            description,
                            fee,
                            estimated_duration,
                            payment_required,
                            service_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE')";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $businessId,
                    $details['service_name'],
                    $details['description'],
                    $details['fee'],
                    $details['estimated_duration'],
                    $details['payment_required']
                ]);

                $_SESSION['service_message'] =
                    "Service added successfully!";

                header("Location: manage_services.php");
                exit;
            }
        }


        /* UPDATE SERVICE */

        elseif ($action === "update") {

            $serviceId = (int)($_POST['service_id'] ?? 0);

            $name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $fee = $_POST['fee'] ?? '';
            $duration = $_POST['estimated_duration'] ?? '';

            $paymentRequired =
                isset($_POST['payment_required']) ? 1 : 0;

            if (
                $serviceId <= 0 ||
                $name === '' ||
                strlen($name) > 150 ||
                !is_numeric($fee) ||
                !is_numeric($duration) ||
                (float)$fee < 0 ||
                (int)$duration <= 0 ||
                (string)(int)$duration !== (string)$duration
            ) {

                $message = "Please enter valid service information.";
                $messageType = "error";

            } else {

                $sql = "UPDATE service
                        SET service_name = ?,
                            description = ?,
                            fee = ?,
                            estimated_duration = ?,
                            payment_required = ?
                        WHERE service_id = ?
                          AND business_id = ?";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $name,
                    $description,
                    $fee,
                    $duration,
                    $paymentRequired,
                    $serviceId,
                    $businessId
                ]);

                $_SESSION['service_message'] =
                    $stmt->rowCount() > 0
                    ? "Service updated successfully!"
                    : "No changes made, or service not found.";

                header("Location: manage_services.php");
                exit;
            }
        }


        /* CHANGE SERVICE STATUS */

        elseif ($action === "change_status") {

            $serviceId = (int)($_POST['service_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if (
                $serviceId <= 0 ||
                !in_array($newStatus, ['ACTIVE', 'INACTIVE'], true)
            ) {

                $message = "Invalid service request.";
                $messageType = "error";

            } else {

                $sql = "UPDATE service
                        SET service_status = ?
                        WHERE service_id = ?
                          AND business_id = ?";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $newStatus,
                    $serviceId,
                    $businessId
                ]);

                $_SESSION['service_message'] =
                    $stmt->rowCount() > 0
                    ? "Service status updated successfully!"
                    : "Service not found or status unchanged.";

                header("Location: manage_services.php");
                exit;
            }
        }

        else {

            $message = "Invalid action.";
            $messageType = "error";

        }

    } catch (Throwable $e) {

        error_log("Manage services: " . $e->getMessage());
        $message = "Something went wrong. Please try again.";
        $messageType = "error";

    }
}


/*
   4. SUCCESS MESSAGE */

if (isset($_SESSION['service_message'])) {

    $message = $_SESSION['service_message'];
    $messageType = "success";

    unset($_SESSION['service_message']);
}


/*
   5. GET EDIT SERVICE */

$editService = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $sql = "SELECT *
            FROM service
            WHERE service_id = ?
              AND business_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $editId,
        $businessId
    ]);

    $editService = $stmt->fetch(PDO::FETCH_ASSOC);

}


/*
   6. GET ALL SERVICES */

$sql = "SELECT *
        FROM service
        WHERE business_id = ?
        ORDER BY service_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);

$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalServices = count($services);

$activeServices = 0;

foreach ($services as $service) {
    if ($service['service_status'] === 'ACTIVE') {
        $activeServices++;
    }
}


/*
   7. PAGE HEADER */

$pageTitle = 'Manage Services - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ BUSINESS DESIGN SYSTEM */

.services-layout {
    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    display: flex;
    min-height: 100vh;

    background: var(--business-cream);
}


/*
   SIDEBAR */

.business-sidebar {
    width: 255px;
    min-width: 255px;

    height: 100vh;
    min-height: 100vh;

    position: sticky;
    top: 0;

    display: flex;
    flex-direction: column;

    padding: 25px 17px;

    background: var(--business-navy);
    color: var(--business-cream);

    overflow-y: auto;
    z-index: 100;
}

.business-sidebar-logo {
    text-align: center;

    padding-bottom: 22px;
    margin-bottom: 20px;

    border-bottom: 1px solid rgba(250,237,219,.2);
}

.business-sidebar-logo img {
    width: 155px;
    max-width: 100%;
    height: auto;
}

.business-sidebar-logo p {
    color: var(--business-cream);
    font-size: 11px;
    margin: 7px 0 0;
    opacity: .75;
}

.business-sidebar-heading {
    color: var(--business-cream);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;

    padding: 0 12px;
    margin-bottom: 12px;
}

.business-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.business-sidebar-nav a {
    display: flex;
    align-items: center;

    min-height: 43px;
    padding: 10px 13px;

    border-radius: 8px;

    color: var(--business-cream);
    text-decoration: none;

    font-size: 12px;
    font-weight: 500;

    transition: background .2s ease;
}

.business-sidebar-nav a:hover,
.business-sidebar-nav a.active {
    background: var(--business-sage);
    color: var(--business-cream);
}

.business-sidebar-nav a.active {
    font-weight: 700;
}

.business-sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.2);
}

.business-sidebar-bottom .noq-button {
    width: 100%;
    justify-content: center;
}


/*
   MAIN WORKSPACE */

.services-main {
    flex: 1;
    min-width: 0;

    padding: 32px;

    background: var(--business-cream);
}

.services-container {
    width: 100%;
    max-width: 1250px;
    margin: 0 auto;
}


/*
   PAGE HEADER */

.services-header {
    margin-bottom: 24px;
}

.services-header h1 {
    color: var(--business-navy);

    font-size: 28px;
    font-weight: 700;

    margin: 0 0 7px;
}

.services-header p {
    color: var(--business-navy);

    font-size: 13px;
    line-height: 1.7;

    margin: 0;
    opacity: .8;
}


/*
   SUMMARY CARDS */

.services-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 180px));

    gap: 14px;
    margin-bottom: 25px;
}

.services-summary-card {
    background: var(--business-navy);
    color: var(--business-cream);

    padding: 17px 19px;

    border-radius: 10px;
}

.services-summary-card span {
    display: block;

    font-size: 11px;
    color: var(--business-cream);
    opacity: .85;

    margin-bottom: 7px;
}

.services-summary-card strong {
    display: block;

    font-size: 25px;
    font-weight: 700;

    color: var(--business-cream);

    font-variant-numeric: tabular-nums;
}


/*
   MESSAGE */

.services-message {
    padding: 13px 16px;
    margin-bottom: 20px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 600;

    animation: messageAppear .25s ease;
}

.services-message.success {
    background: var(--business-sage);
    color: #fff;
}

.services-message.error {
    background: var(--business-orange);
    color: var(--business-navy);
}

@keyframes messageAppear {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/*
   FORM PANEL */

.services-form-panel {
    background: var(--business-navy);
    color: var(--business-cream);

    padding: 27px;
    margin-bottom: 30px;

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.services-form-panel h2 {
    color: var(--business-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0 0 7px;
}

.services-form-description {
    color: var(--business-cream);

    font-size: 12px;
    opacity: .8;

    margin: 0 0 22px;
}

.services-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 17px 20px;
}

.services-field {
    min-width: 0;
}

.services-field.full-width {
    grid-column: 1 / -1;
}

.services-field label {
    display: block;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.services-field input,
.services-field textarea {
    width: 100%;

    padding: 12px 14px;

    border: 1.5px solid var(--business-sage);
    border-radius: 8px;

    background: var(--business-cream);
    color: var(--business-navy);

    font-family: inherit;
    font-size: 13px;

    outline: none;

    transition: box-shadow .2s ease;
}

.services-field input {
    min-height: 44px;
}

.services-field textarea {
    min-height: 90px;
    resize: vertical;
}

.services-field input:focus,
.services-field textarea:focus {
    box-shadow: 0 0 0 3px rgba(125,159,129,.35);
}

/* Payment Settings Checkbox */

.services-field .payment-settings-title {
    display: block;
    margin-bottom: 12px;
    color: var(--business-cream);
    font-size: 12px;
    font-weight: 700;
}

.services-field .services-checkbox {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;

    width: fit-content;
    margin: 0;

    color: var(--business-cream);
    font-size: 13px;
    font-weight: 600;

    cursor: pointer;
}

.services-field .services-checkbox input[type="checkbox"] {
    appearance: auto;

    width: 18px;
    height: 18px;
    min-height: 18px;

    padding: 0;
    margin: 0;

    flex: 0 0 18px;

    accent-color: var(--business-sage);
    cursor: pointer;
}

.services-checkbox {
    display: flex;
    align-items: center;
    gap: 10px;

    color: var(--business-cream);

    font-size: 13px;
    font-weight: 600;
}

.services-checkbox input {
    width: 17px;
    height: 17px;

    accent-color: var(--business-sage);
}

.services-form-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;

    margin-top: 23px;
}

.services-form-actions .noq-button {
    min-width: 155px;
}


/*
   SERVICE LIST */

.services-list-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    margin-bottom: 17px;
}

.services-list-heading h2 {
    color: var(--business-navy);

    font-size: 22px;
    font-weight: 700;

    margin: 0;
}

.services-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 18px;
}


/*
   NAVY SERVICE CARDS */

.service-item {
    min-width: 0;

    padding: 22px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 12px;

    box-shadow: 0 4px 12px rgba(12,68,97,.12);

    display: flex;
    flex-direction: column;

    gap: 13px;

    transition: transform .2s ease,
                box-shadow .2s ease;
}

.service-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(12,68,97,.17);
}

.service-item-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;

    gap: 12px;
}

.service-item h3 {
    color: var(--business-cream);

    font-size: 18px;
    font-weight: 700;

    line-height: 1.4;

    margin: 0;
    overflow-wrap: anywhere;
}

.service-status {
    flex-shrink: 0;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 700;
}

.service-status.active {
    background: var(--business-sage);
    color: #fff;
}

.service-status.inactive {
    background: var(--business-orange);
    color: var(--business-navy);
}

.service-description {
    color: var(--business-cream);

    font-size: 12px;
    line-height: 1.7;

    margin: 0;
    opacity: .85;

    overflow-wrap: anywhere;
}

.service-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 12px;

    padding: 14px 0;

    border-top: 1px solid rgba(250,237,219,.2);
    border-bottom: 1px solid rgba(250,237,219,.2);
}

.service-detail span {
    display: block;

    color: var(--business-cream);
    font-size: 10px;

    opacity: .75;
    margin-bottom: 5px;
}

.service-detail strong {
    color: var(--business-cream);

    font-size: 14px;
    font-weight: 700;

    font-variant-numeric: tabular-nums;
}

.service-payment {
    color: var(--business-cream);
    font-size: 11px;
    opacity: .9;
}

.service-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;

    margin-top: auto;
    padding-top: 5px;
}

.service-actions form {
    margin: 0;
}

.service-actions .noq-button {
    min-width: 110px;
}


/*
   EMPTY STATE */

.services-empty {
    padding: 35px 25px;

    text-align: center;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 12px;
}

.services-empty h3 {
    color: var(--business-cream);
    font-size: 19px;
    margin: 0 0 8px;
}

.services-empty p {
    color: var(--business-cream);
    font-size: 13px;
    opacity: .85;
}


/*
   RESPONSIVE */

@media(max-width: 1050px) {

    .services-list {
        grid-template-columns: 1fr;
    }

    .business-sidebar {
        width: 225px;
        min-width: 225px;
    }

    .services-main {
        padding: 25px 20px;
    }
}

@media(max-width: 700px) {

    .services-layout {
        flex-direction: column;
    }

    .business-sidebar {
        position: relative;

        width: 100%;
        min-width: 0;

        height: auto;
        min-height: auto;

        padding: 15px;

        overflow: visible;
    }

    .business-sidebar-logo {
        display: flex;
        align-items: center;
        justify-content: space-between;

        padding-bottom: 12px;
        margin-bottom: 12px;
    }

    .business-sidebar-logo img {
        width: 115px;
    }

    .business-sidebar-logo p {
        margin: 0;
    }

    .business-sidebar-heading {
        display: none;
    }

    .business-sidebar-nav {
        display: grid;
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 7px;
    }

    .business-sidebar-nav a {
        min-height: 40px;
        padding: 8px;
        font-size: 11px;
    }

    .business-sidebar-bottom {
        margin-top: 12px;
        padding-top: 12px;
    }

    .business-sidebar-bottom .noq-button {
        max-width: 200px;
        margin: 0 auto;
    }

    .services-main {
        padding: 20px 15px;
    }
}

@media(max-width: 480px) {

    .services-form-grid {
        grid-template-columns: 1fr;
    }

    .services-field.full-width {
        grid-column: auto;
    }

    .services-summary {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }

    .services-form-panel {
        padding: 20px 16px;
    }

    .services-header h1 {
        font-size: 23px;
    }

    .service-item {
        padding: 18px;
    }

    .service-item-header {
        flex-direction: column;
    }

}

</style>


<main class="services-layout">


    <!--          LEFT SIDEBAR
     -->

    <?php

    // Use the shared business sidebar; highlight Manage Services.
    $activePage = 'services';
    (static function () use ($activePage) {
        include __DIR__ . '/../includes/components/business-sidebar.php';
    })();

    ?>


    <!--          MAIN WORKSPACE
     -->

    <section class="services-main">

        <div class="services-container">


            <!-- PAGE HEADER -->

            <header class="services-header">

                <h1>Manage Services</h1>

                <p>
                    Create, edit and organize the services
                    offered by your business.
                </p>

            </header>


            <!-- SUMMARY -->

            <section class="services-summary">

                <div class="services-summary-card">

                    <span>Total Services</span>

                    <strong><?= $totalServices ?></strong>

                </div>

                <div class="services-summary-card">

                    <span>Active Services</span>

                    <strong><?= $activeServices ?></strong>

                </div>

            </section>


            <!-- FEEDBACK -->

            <?php if ($message !== ''): ?>

                <div
                    class="services-message <?= h($messageType) ?>"
                    role="status"
                >
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <!-- ADD / EDIT SERVICE -->

            <section class="services-form-panel">

                <h2>
                    <?= $editService ? 'Edit Service' : 'Add New Service' ?>
                </h2>

                <p class="services-form-description">
                    Enter the service details below.
                </p>


                <form method="POST" action="manage_services.php" id="serviceForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['service_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editService ? 'update' : 'add' ?>"
                    >

                    <?php if ($editService): ?>

                        <input
                            type="hidden"
                            name="service_id"
                            value="<?= (int)$editService['service_id'] ?>"
                        >

                    <?php endif; ?>


                    <div class="services-form-grid">


                        <div class="services-field">

                            <label for="service_name">
                                Service Name
                            </label>

                            <input
                                type="text"
                                id="service_name"
                                name="service_name"
                                maxlength="150"
                                placeholder="Enter service name"
                                value="<?= h($editService['service_name'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="services-field">

                            <label for="fee">
                                Service Fee (৳)
                            </label>

                            <input
                                type="number"
                                id="fee"
                                name="fee"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                value="<?= h($editService['fee'] ?? '0.00') ?>"
                                required
                            >

                        </div>


                        <div class="services-field full-width">

                            <label for="description">
                                Service Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="3"
                                placeholder="Describe your service..."
                            ><?= h($editService['description'] ?? '') ?></textarea>

                        </div>


                        <div class="services-field">

                            <label for="estimated_duration">
                                Estimated Duration (minutes)
                            </label>

                            <input
                                type="number"
                                id="estimated_duration"
                                name="estimated_duration"
                                min="1"
                                step="1"
                                value="<?= h($editService['estimated_duration'] ?? '15') ?>"
                                required
                            >

                        </div>


                        <div class="services-field">

                            <label class="payment-settings-title">
                                Payment Settings
                            </label>

                            <label class="services-checkbox">

                                <input
                                    type="checkbox"
                                    name="payment_required"
                                    value="1"
                                    <?= !empty($editService['payment_required']) ? 'checked' : '' ?>
                                >

                                <span>Payment Required</span>

                            </label>

                        </div>


                    </div>


                    <!-- ANIMATED BUTTON COMPONENTS -->

                    <div class="services-form-actions">

                        <?php

                        unset($buttonText, $buttonHref, $buttonType, $buttonSize);

                        (static function () use ($editService) {
                            $buttonText = $editService
                                ? 'Update Service'
                                : 'Add Service';
    
                            $buttonHref = '';
                            $buttonType = 'submit';
                            $buttonSize = 'medium';
    
                            include __DIR__ . '/../includes/components/button-sage.php';
                        })();

                        unset($buttonText, $buttonHref, $buttonType, $buttonSize);

                        ?>

                        <?php if ($editService): ?>

                            <?php

                            (static function () {
                                $buttonText = 'Cancel Editing';
                                $buttonHref = 'manage_services.php';
                                $buttonSize = 'medium';
    
                                include __DIR__ .
                                    '/../includes/components/button-orange.php';
                            })();

                            ?>

                        <?php endif; ?>

                    </div>

                </form>

            </section>


            <!-- SERVICE LIST -->

            <section class="services-list-section">

                <div class="services-list-heading">

                    <h2>Your Services</h2>

                </div>


                <?php if (count($services) > 0): ?>

                    <div class="services-list">

                        <?php foreach ($services as $service): ?>

                            <article class="service-item">


                                <!-- SERVICE HEADER -->

                                <div class="service-item-header">

                                    <h3>
                                        <?= h($service['service_name']) ?>
                                    </h3>

                                    <span class="service-status <?= strtolower(h($service['service_status'])) ?>">

                                        <?= h($service['service_status']) ?>

                                    </span>

                                </div>


                                <!-- DESCRIPTION -->

                                <p class="service-description">

                                    <?= h($service['description'] ?: 'No description provided.') ?>

                                </p>


                                <!-- SERVICE DETAILS -->

                                <div class="service-details">

                                    <div class="service-detail">

                                        <span>Service Fee</span>

                                        <strong>
                                            ৳<?= number_format((float)$service['fee'], 2) ?>
                                        </strong>

                                    </div>

                                    <div class="service-detail">

                                        <span>Estimated Duration</span>

                                        <strong>
                                            <?= (int)$service['estimated_duration'] ?> minutes
                                        </strong>

                                    </div>

                                </div>


                                <div class="service-payment">

                                    Payment Required:
                                    <strong>
                                        <?= $service['payment_required'] ? 'Yes' : 'No' ?>
                                    </strong>

                                </div>


                                <!-- ACTION BUTTONS -->

                                <div class="service-actions">


                                    <!-- EDIT -->

                                    <?php

                                    (static function () use ($service) {
                                        $buttonText = 'Edit Service';
                                        $buttonHref = 'manage_services.php?edit=' .
                                            (int)$service['service_id'];
                                        $buttonSize = 'medium';
    
                                        include __DIR__ .
                                            '/../includes/components/button-sage.php';
                                    })();

                                    ?>


                                    <!-- ACTIVATE / DEACTIVATE -->

                                    <form method="POST" action="manage_services.php">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['service_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="change_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="service_id"
                                            value="<?= (int)$service['service_id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="new_status"
                                            value="<?= $service['service_status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE' ?>"
                                        >

                                        <?php

                                        (static function () use ($service) {
                                            $buttonText = $service['service_status'] === 'ACTIVE'
                                                ? 'Deactivate'
                                                : 'Activate';
    
                                            $buttonHref = '';
                                            $buttonType = 'submit';
                                            $buttonSize = 'medium';
    
                                            include __DIR__ .
                                                '/../includes/components/button-orange.php';
                                        })();

                                        ?>

                                    </form>


                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="services-empty">

                        <h3>No Services Added Yet</h3>

                        <p>
                            Add your first service using the form above.
                            Your services will appear here.
                        </p>

                    </div>

                <?php endif; ?>

            </section>


        </div>

    </section>

</main>


<script>

/*
   FORM LOADING FEEDBACK */

document.getElementById('serviceForm')
    .addEventListener('submit', function () {

        const button = this.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.disabled = true;
            button.textContent = 'Processing...';
        }

    });


/*
   STATUS CHANGE CONFIRMATION */

document.querySelectorAll(
    'form input[name="action"][value="change_status"]'
).forEach(function (input) {

    input.closest('form').addEventListener('submit', function (event) {

        const newStatus = this.querySelector(
            'input[name="new_status"]'
        ).value;

        const confirmed = confirm(
            newStatus === 'INACTIVE'
                ? 'Are you sure you want to deactivate this service?'
                : 'Are you sure you want to activate this service?'
        );

        if (!confirmed) {
            event.preventDefault();
            return;
        }

        const button = this.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.disabled = true;
            button.textContent = 'Processing...';
        }

    });

});

</script>

</body>
</html>

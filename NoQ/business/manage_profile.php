
<?php

session_start();

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();


// 1. VERIFY BUSINESS LOGIN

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

$businessAccount = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$businessAccount ||
    $businessAccount['account_status'] !== 'ACTIVE' ||
    $businessAccount['business_status'] !== 'ACTIVE' ||
    $businessAccount['approval_status'] !== 'APPROVED'
) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


// 2. CSRF TOKEN

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$message = '';


// 3. HANDLE PROFILE UPDATE

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['profile_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $businessName = trim($_POST['business_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (
        $businessName === '' ||
        $address === '' ||
        strlen($businessName) > 150 ||
        strlen($address) > 255 ||
        strlen($phone) > 20 ||
        strlen($email) > 150 ||
        ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
    ) {

        $message = "Please enter valid business information.";

    } else {

        $sql = "UPDATE business
                SET business_name = ?,
                    address = ?,
                    phone = ?,
                    email = ?,
                    description = ?
                WHERE business_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $businessName,
            $address,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $description,
            $businessId
        ]);

        $_SESSION['business_name'] = $businessName;

        $_SESSION['profile_message'] =
            "Business profile updated successfully!";

        header("Location: manage_profile.php");
        exit;
    }
}


// 4. SUCCESS MESSAGE

if (isset($_SESSION['profile_message'])) {

    $message = $_SESSION['profile_message'];

    unset($_SESSION['profile_message']);
}


// 5. GET BUSINESS PROFILE

$sql = "SELECT
            business_id,
            business_name,
            address,
            phone,
            email,
            description,
            approval_status,
            business_status,
            created_at
        FROM business
        WHERE business_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);

$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    die("Business profile not found.");
}


// 6. HELPER

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// 7. PAGE HEADER

$pageTitle = 'Business Profile - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ BUSINESS DESIGN SYSTEM
   IDENTICAL TO DASHBOARD */

.business-layout {

    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    display: flex;
    min-height: 100vh;

    background: var(--business-cream);
}


/*
   SIDEBAR - SAME AS DASHBOARD */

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


/*
   SIDEBAR LOGOUT */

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

.business-main {

    flex: 1;
    min-width: 0;

    min-height: 100vh;

    padding: 35px;

    background: var(--business-cream);
}

.business-main-container {

    width: 100%;
    max-width: 1100px;

    margin: 0 auto;
}


/*
   WELCOME SECTION */

.business-welcome {

    padding: 25px 30px;
    margin-bottom: 25px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.business-welcome h1 {

    color: var(--business-cream);

    font-size: 28px;
    font-weight: 700;

    margin: 0 0 7px;
}

.business-welcome p {

    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    margin: 0;
    opacity: .9;
}


/*
   MESSAGE */

.profile-message {

    padding: 14px 18px;
    margin-bottom: 20px;

    background: var(--business-sage);
    color: white;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 600;
}


/*
   PROFILE INFORMATION CARD */

.profile-info-card {

    padding: 22px 25px;
    margin-bottom: 22px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.10);
}

.profile-info-card h2 {

    color: var(--business-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 18px;
}

.profile-info-grid {

    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));

    gap: 13px;
}

.profile-info-item {

    padding: 14px;

    background: rgba(250,237,219,.09);

    border: 1px solid rgba(250,237,219,.13);

    border-radius: 8px;

    min-width: 0;
}

.profile-info-item span {

    display: block;

    color: var(--business-cream);
    opacity: .75;

    font-size: 11px;
    margin-bottom: 8px;
}

.profile-info-item strong {

    display: block;

    color: var(--business-cream);

    font-size: 14px;
    overflow-wrap: anywhere;
}


/*
   PROFILE FORM CARD */

.profile-form-card {

    padding: 28px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.10);
}

.profile-form-card h2 {

    color: var(--business-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0 0 7px;
}

.profile-form-description {

    color: var(--business-cream);

    font-size: 12px;
    opacity: .8;

    margin: 0 0 24px;
}


/*
   FORM GRID */

.profile-form-grid {

    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));

    gap: 18px 20px;
}

.profile-field {
    min-width: 0;
}

.profile-field.full-width {
    grid-column: 1 / -1;
}

.profile-field label {

    display: block;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.profile-field input,
.profile-field textarea {

    display: block;

    width: 100%;

    padding: 12px 14px;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 2px solid transparent;
    border-radius: 7px;

    font-family: Arial, sans-serif;
    font-size: 13px;

    box-sizing: border-box;

    outline: none;
    transition: border .2s ease;
}

.profile-field input {
    min-height: 45px;
}

.profile-field textarea {

    min-height: 120px;

    resize: vertical;
    line-height: 1.6;
}

.profile-field input:focus,
.profile-field textarea:focus {

    border-color: var(--business-sage);
}


/*
   SAVE BUTTON */

.profile-form-actions {

    display: flex;
    align-items: center;
    justify-content: flex-start;

    gap: 12px;

    margin-top: 25px;
    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.18);
}

.profile-form-actions .noq-button {

    min-width: 190px;
}


/*
   RESPONSIVE */

@media(max-width: 1000px) {

    .business-sidebar {

        width: 225px;
        min-width: 225px;
    }

    .business-main {

        padding: 25px 20px;
    }

}

@media(max-width: 700px) {

    .business-layout {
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

    .business-main {
        padding: 20px 15px;
    }

    .profile-info-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 480px) {

    .business-welcome {
        padding: 22px 18px;
    }

    .business-welcome h1 {
        font-size: 22px;
    }

    .profile-form-card {
        padding: 20px 16px;
    }

    .profile-form-grid {
        grid-template-columns: 1fr;
    }

    .profile-field.full-width {
        grid-column: auto;
    }

    .profile-form-actions .noq-button {
        width: 100%;
        min-width: 0;
    }

}

</style>


<main class="business-layout">


    <!--
         REUSABLE LEFT SIDEBAR
= -->

    <?php

    $activePage = 'profile';

    include __DIR__ . '/../includes/components/business-sidebar.php';

    ?>


    <!--
         MAIN WORKSPACE
= -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- PAGE HEADER -->

            <section class="business-welcome">

                <h1>Business Profile Management</h1>

                <p>
                    Manage your business information and keep
                    your profile details up to date.
                </p>

            </section>


            <!-- MESSAGE -->

            <?php if ($message !== ''): ?>

                <div class="profile-message">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <!--
                 BUSINESS STATUS
        = -->

            <section class="profile-info-card">

                <h2>Business Information</h2>

                <div class="profile-info-grid">

                    <div class="profile-info-item">

                        <span>Approval Status</span>

                        <strong>
                            <?= h($profile['approval_status']) ?>
                        </strong>

                    </div>


                    <div class="profile-info-item">

                        <span>Business Status</span>

                        <strong>
                            <?= h($profile['business_status']) ?>
                        </strong>

                    </div>


                    <div class="profile-info-item">

                        <span>Registration Date</span>

                        <strong>
                            <?= h(date(
                                'd M Y',
                                strtotime($profile['created_at'])
                            )) ?>
                        </strong>

                    </div>

                </div>

            </section>


            <!--
                 EDIT BUSINESS PROFILE
        = -->

            <section class="profile-form-card">

                <h2>Edit Business Information</h2>

                <p class="profile-form-description">
                    Update your business name, contact information,
                    address and description.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['profile_csrf']) ?>"
                    >


                    <div class="profile-form-grid">


                        <!-- BUSINESS NAME -->

                        <div class="profile-field">

                            <label for="business_name">
                                Business Name
                            </label>

                            <input
                                type="text"
                                id="business_name"
                                name="business_name"
                                maxlength="150"
                                value="<?= h($profile['business_name']) ?>"
                                required
                            >

                        </div>


                        <!-- PHONE -->

                        <div class="profile-field">

                            <label for="phone">
                                Phone Number
                            </label>

                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                maxlength="20"
                                value="<?= h($profile['phone']) ?>"
                            >

                        </div>


                        <!-- ADDRESS -->

                        <div class="profile-field full-width">

                            <label for="address">
                                Business Address
                            </label>

                            <input
                                type="text"
                                id="address"
                                name="address"
                                maxlength="255"
                                value="<?= h($profile['address']) ?>"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="profile-field full-width">

                            <label for="email">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                maxlength="150"
                                value="<?= h($profile['email']) ?>"
                            >

                        </div>


                        <!-- DESCRIPTION -->

                        <div class="profile-field full-width">

                            <label for="description">
                                Business Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                            ><?= h($profile['description']) ?></textarea>

                        </div>


                    </div>


                    <!-- SAVE BUTTON -->

                    <div class="profile-form-actions">

                        <?php

                        $buttonText = 'Save Changes';
                        $buttonHref = '';
                        $buttonSize = 'large';

                        include __DIR__ .
                            '/../includes/components/button-sage.php';

                        ?>

                    </div>


                </form>

            </section>


        </div>

    </section>

</main>

</body>
</html>

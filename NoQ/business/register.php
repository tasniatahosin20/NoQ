<?php

session_start();

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$message = "";
$success = false;


// CSRF TOKEN

if (empty($_SESSION['business_csrf'])) {
    $_SESSION['business_csrf'] = bin2hex(random_bytes(32));
}


// LOAD BUSINESS CATEGORIES

$stmt = $conn->query(
    "SELECT category_id, category_name
     FROM business_category
     ORDER BY category_name"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


// HANDLE REGISTRATION

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !hash_equals(
            $_SESSION['business_csrf'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $businessName = trim($_POST['business_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    if (
        $businessName === '' ||
        $categoryId <= 0 ||
        $address === '' ||
        $phone === '' ||
        $email === '' ||
        $username === '' ||
        $password === ''
    ) {

        $message = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $message = "Passwords do not match.";

    } else {

        try {

            $conn->beginTransaction();


            // VERIFY CATEGORY

            $check = $conn->prepare(
                "SELECT category_id
                 FROM business_category
                 WHERE category_id = ?"
            );

            $check->execute([$categoryId]);

            if (!$check->fetch()) {
                throw new Exception("Invalid business category.");
            }


            // CHECK USERNAME

            $check = $conn->prepare(
                "SELECT account_id
                 FROM business_account
                 WHERE username = ?"
            );

            $check->execute([$username]);

            if ($check->fetch()) {
                throw new Exception("Username already exists.");
            }


            // INSERT BUSINESS

            $sql = "INSERT INTO business
                    (
                        category_id,
                        business_name,
                        address,
                        phone,
                        email,
                        description,
                        approval_status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 'PENDING')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $categoryId,
                $businessName,
                $address,
                $phone,
                $email,
                $description
            ]);

            $businessId = $conn->lastInsertId();


            // CREATE BUSINESS ACCOUNT

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO business_account
                    (business_id, username, password_hash)
                    VALUES (?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $businessId,
                $username,
                $passwordHash
            ]);


            // SUBMIT APPLICATION

            $sql = "INSERT INTO business_application
                    (business_id, application_status)
                    VALUES (?, 'PENDING')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([$businessId]);


            // COMMIT TRANSACTION

            $conn->commit();

            $success = true;

            $message = "Registration successful! Please wait for admin approval.";

            $_SESSION['business_csrf'] = bin2hex(random_bytes(32));

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log("Business Registration Error: " . $e->getMessage());

            if ($e instanceof PDOException && $e->getCode() === '23000') {

                $message = "The username or another unique business detail already exists.";

            } else {

                $message = "Unable to complete registration. Please check your information and try again.";

            }

        }

    }

}


// PAGE HEADER

$pageTitle = 'Business Registration - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* =========================================
   NOQ BUSINESS REGISTRATION
========================================= */

.business-register-page {

    --business-navy: #0C4461;
    --business-sage: #7D9F81;
    --business-cream: #FAEDDB;
    --business-orange: #FC8118;

    min-height: 100vh;

    padding: 35px 20px;

    background: var(--business-cream);
}


/* MAIN CONTAINER */

.business-register-container {

    width: 100%;
    max-width: 850px;

    margin: 0 auto;
}


/* LOGO */

.business-register-logo {

    display: block;

    width: 180px;
    max-width: 65%;

    height: auto;

    object-fit: contain;

    margin: 0 auto 18px;
}


/* FORM CARD */

.business-register-card {

    padding: 32px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 15px;

    box-shadow: 0 5px 20px rgba(12,68,97,.15);
}


/* HEADING */

.business-register-heading {

    text-align: center;

    margin-bottom: 27px;
}

.business-register-heading h1 {

    color: var(--business-cream);

    font-size: 27px;
    font-weight: 700;

    margin: 0 0 8px;
}

.business-register-heading p {

    color: var(--business-cream);

    font-size: 13px;

    margin: 0;

    opacity: .85;
}


/* FORM SECTIONS */

.business-form-section {

    margin-bottom: 25px;
}

.business-form-section h2 {

    color: var(--business-sage);

    font-size: 17px;
    font-weight: 700;

    margin: 0 0 17px;

    padding-bottom: 11px;

    border-bottom: 1px solid rgba(250,237,219,.2);
}


/* FORM GRID */

.business-form-grid {

    display: grid;

    grid-template-columns: repeat(2, minmax(0,1fr));

    gap: 16px 20px;
}

.business-form-field {

    min-width: 0;
}

.business-form-field.full-width {

    grid-column: 1 / -1;
}


/* INPUTS */

.business-form-field label {

    display: block;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.business-form-field input,
.business-form-field select,
.business-form-field textarea {

    width: 100%;

    box-sizing: border-box;

    padding: 12px;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 1px solid var(--business-sage);

    border-radius: 7px;

    font-family: inherit;
    font-size: 13px;

    outline: none;
}

.business-form-field input,
.business-form-field select {

    height: 44px;
}

.business-form-field textarea {

    min-height: 95px;

    resize: vertical;
}

.business-form-field input:focus,
.business-form-field select:focus,
.business-form-field textarea:focus {

    border-color: var(--business-orange);

    box-shadow: 0 0 0 3px rgba(252,129,24,.15);
}


/* MESSAGES */

.business-register-message {

    padding: 13px 16px;

    margin-bottom: 22px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 600;

    line-height: 1.6;
}

.business-register-message.success {

    background: var(--business-sage);
    color: white;
}

.business-register-message.error {

    background: var(--business-orange);
    color: white;
}


/* SUBMIT BUTTON */

.business-register-submit {

    margin-top: 10px;

    display: flex;
    justify-content: center;
}

.business-register-submit .noq-button {

    min-width: 250px;
}


/* FOOTER */

.business-register-footer {

    text-align: center;

    margin-top: 22px;

    color: var(--business-cream);

    font-size: 12px;
}

.business-register-footer a {

    color: var(--business-sage);

    font-weight: 700;

    text-decoration: none;
}

.business-register-footer a:hover {
    color: var(--business-orange);
}


/* RESPONSIVE */

@media(max-width: 600px) {

    .business-register-page {
        padding: 22px 13px;
    }

    .business-register-card {
        padding: 23px 17px;
    }

    .business-register-heading h1 {
        font-size: 23px;
    }

    .business-form-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .business-form-field.full-width {
        grid-column: auto;
    }

    .business-register-submit .noq-button {
        width: 100%;
        min-width: 0;
    }

}

</style>


<main class="business-register-page">

    <div class="business-register-container">


        <!-- LOGO -->

        <img
            src="../assets/images/noq-logo.webp"
            alt="NoQ Logo"
            class="business-register-logo"
        >


        <!-- REGISTRATION CARD -->

        <section class="business-register-card">


            <header class="business-register-heading">

                <h1>Register Your Business</h1>

                <p>
                    Join NoQ and manage your customers easily.
                </p>

            </header>


            <!-- MESSAGE -->

            <?php if ($message !== ''): ?>

                <div class="business-register-message <?= $success ? 'success' : 'error' ?>">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <?php if (!$success): ?>


                <form method="POST" action="register.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['business_csrf'] ?? '') ?>"
                    >


                    <!-- BUSINESS INFORMATION -->

                    <section class="business-form-section">

                        <h2>Business Information</h2>

                        <div class="business-form-grid">


                            <div class="business-form-field">

                                <label for="business_name">
                                    Business Name
                                </label>

                                <input
                                    type="text"
                                    id="business_name"
                                    name="business_name"
                                    maxlength="150"
                                    required
                                >

                            </div>


                            <div class="business-form-field">

                                <label for="category_id">
                                    Business Category
                                </label>

                                <select
                                    id="category_id"
                                    name="category_id"
                                    required
                                >

                                    <option value="">
                                        Select Category
                                    </option>

                                    <?php foreach ($categories as $category): ?>

                                        <option value="<?= (int)$category['category_id'] ?>">

                                            <?= h($category['category_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="business-form-field full-width">

                                <label for="address">
                                    Business Address
                                </label>

                                <input
                                    type="text"
                                    id="address"
                                    name="address"
                                    maxlength="255"
                                    required
                                >

                            </div>


                            <div class="business-form-field">

                                <label for="phone">
                                    Phone Number
                                </label>

                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    maxlength="20"
                                    required
                                >

                            </div>


                            <div class="business-form-field">

                                <label for="email">
                                    Email Address
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    maxlength="150"
                                    required
                                >

                            </div>


                            <div class="business-form-field full-width">

                                <label for="description">
                                    Business Description
                                </label>

                                <textarea
                                    id="description"
                                    name="description"
                                    placeholder="Describe your business..."
                                ></textarea>

                            </div>


                        </div>

                    </section>


                    <!-- LOGIN INFORMATION -->

                    <section class="business-form-section">

                        <h2>Login Information</h2>

                        <div class="business-form-grid">


                            <div class="business-form-field full-width">

                                <label for="username">
                                    Username
                                </label>

                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    maxlength="100"
                                    required
                                >

                            </div>


                            <div class="business-form-field">

                                <label for="password">
                                    Password
                                </label>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    required
                                >

                            </div>


                            <div class="business-form-field">

                                <label for="confirm_password">
                                    Confirm Password
                                </label>

                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    minlength="8"
                                    required
                                >

                            </div>


                        </div>

                    </section>


                    <!-- SUBMIT -->

                    <!-- SUBMIT -->

<div class="business-register-submit">

    <?php

    // Clear any previously assigned button variables
    unset(
        $buttonText,
        $buttonHref,
        $buttonType,
        $buttonSize,
        $buttonName,
        $buttonValue,
        $buttonClass
    );

    $buttonText = 'Submit Registration';

    // IMPORTANT: Empty href makes the component render a button
    $buttonHref = '';

    $buttonType = 'submit';
    $buttonSize = 'large';

    include __DIR__ .
        '/../includes/components/button-sage.php';

    unset(
        $buttonText,
        $buttonHref,
        $buttonType,
        $buttonSize,
        $buttonName,
        $buttonValue,
        $buttonClass
    );

    ?>

</div>
                    


                </form>


            <?php else: ?>


                <div class="business-register-footer">

                    Your application has been submitted for admin approval.

                    <br><br>

                    <a href="login.php">
                        Return to Business Login
                    </a>

                </div>


            <?php endif; ?>


        </section>


        <!-- FOOTER -->

        <?php if (!$success): ?>

            <div class="business-register-footer">

                Already registered?

                <a href="login.php">
                    Business Login
                </a>

            </div>

        <?php endif; ?>


    </div>

</main>


</body>
</html>
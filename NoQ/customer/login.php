
<?php

session_start();

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$message = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Find customer by email
    $sql = "SELECT
                customer_id,
                name,
                email,
                password_hash,
                account_status
            FROM customer
            WHERE email = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$email]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $customer &&
        password_verify(
            $password,
            $customer['password_hash']
        )
    ) {

        if ($customer['account_status'] !== 'ACTIVE') {

            $message = "Your account is not active.";

        } else {

            // Regenerate session ID
            session_regenerate_id(true);

            // Store customer information
            $_SESSION['customer_id'] = $customer['customer_id'];
            $_SESSION['customer_name'] = $customer['name'];

            // Redirect to customer dashboard
            header("Location: dashboard.php");
            exit;
        }

    } else {

        $message = "Invalid email or password.";

    }
}

/*
|--------------------------------------------------------------------------
| PAGE HEADER
|--------------------------------------------------------------------------
*/

$pageTitle = 'Customer Login - NoQ';
require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* =========================================
   CUSTOMER LOGIN PAGE
   ========================================= */

.customer-login-page {
    min-height: calc(100vh - 1px);
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 25px;

    background: var(--noq-cream);
}

.customer-login-container {
    width: 100%;
    max-width: 1050px;

    display: grid;
    grid-template-columns: 1fr 1fr;

    align-items: stretch;

    background: var(--noq-navy);

    border-radius: 18px;
    overflow: hidden;

    box-shadow: var(--noq-shadow);
}


/* =========================================
   BRANDING SECTION
   ========================================= */

.customer-login-brand {
    background: var(--noq-navy);
    color: var(--noq-cream);

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;

    padding: 45px 35px;

    text-align: center;
}

.customer-login-logo {
    width: min(280px, 90%);
    height: auto;
    object-fit: contain;

    margin-bottom: 25px;
}

.customer-login-brand h1 {
    color: var(--noq-cream);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 12px;
}

.customer-login-brand p {
    color: var(--noq-cream);

    font-size: 15px;
    line-height: 1.8;

    max-width: 350px;
}


/* =========================================
   LOGIN FORM SECTION
   ========================================= */

.customer-login-form-section {
    background: var(--noq-white);
    color: var(--noq-navy);

    padding: 45px 40px;

    display: flex;
    flex-direction: column;
    justify-content: center;
}

.customer-login-form-section h2 {
    color: var(--noq-navy);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 7px;
}

.customer-login-description {
    color: var(--noq-navy);

    font-size: 14px;

    margin-bottom: 28px;
    opacity: 0.8;
}


/* =========================================
   ERROR MESSAGE
   ========================================= */

.customer-login-error {
    background: var(--noq-orange);
    color: var(--noq-cream);

    padding: 12px 15px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 700;

    margin-bottom: 20px;

    animation: noqFeedback 0.3s ease;
}


/* =========================================
   FORM FIELDS
   ========================================= */

.customer-login-form {
    width: 100%;
}

.customer-login-field {
    margin-bottom: 21px;
}

.customer-login-field label {
    display: block;

    color: var(--noq-navy);

    font-size: 14px;
    font-weight: 700;

    margin-bottom: 9px;
}

.customer-login-field input {
    width: 100%;
    height: 49px;

    padding: 12px 15px;

    border: 1.5px solid var(--noq-sage);
    border-radius: 9px;

    background: var(--noq-white);
    color: var(--noq-navy);

    font-size: 14px;

    outline: none;

    transition: border-color 0.2s ease,
                box-shadow 0.2s ease;
}

.customer-login-field input::placeholder {
    color: var(--noq-navy);
    opacity: 0.5;
}

.customer-login-field input:focus {
    border-color: var(--noq-navy);

    box-shadow:
        0 0 0 3px rgba(12, 68, 97, 0.12);
}


/* =========================================
   LOGIN BUTTON
   ========================================= */

.customer-login-submit {
    width: 100%;
    margin-top: 7px;
}

.customer-login-submit .noq-button {
    width: 100%;
    height: 49px;

    font-size: 15px;
}

.customer-login-submit .noq-button:disabled {
    opacity: 0.7;
    cursor: wait;
}


/* =========================================
   REGISTRATION LINK
   ========================================= */

.customer-login-register {
    margin-top: 25px;
    padding-top: 20px;

    border-top: 1px solid var(--noq-cream);

    text-align: center;
}

.customer-login-register p {
    color: var(--noq-navy);
    font-size: 13px;

    margin-bottom: 12px;
}

.customer-login-register a {
    color: var(--noq-orange);

    font-size: 14px;
    font-weight: 700;

    transition: opacity 0.2s ease;
}

.customer-login-register a:hover {
    opacity: 0.75;
}


/* =========================================
   FEEDBACK ANIMATION
   ========================================= */

@keyframes noqFeedback {

    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }

}


/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 768px) {

    .customer-login-page {
        padding: 18px;
    }

    .customer-login-container {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .customer-login-brand {
        padding: 28px 22px;
    }

    .customer-login-logo {
        width: 190px;
        margin-bottom: 12px;
    }

    .customer-login-brand h1 {
        font-size: 23px;
    }

    .customer-login-brand p {
        font-size: 13px;
    }

    .customer-login-form-section {
        padding: 30px 25px;
    }

    .customer-login-form-section h2 {
        font-size: 25px;
    }

}

@media (max-width: 480px) {

    .customer-login-page {
        padding: 12px;
    }

    .customer-login-brand {
        padding: 23px 16px;
    }

    .customer-login-logo {
        width: 155px;
    }

    .customer-login-form-section {
        padding: 25px 19px;
    }

}

</style>


<main class="customer-login-page">

    <div class="customer-login-container">

        <!-- BRANDING -->

        <section class="customer-login-brand">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="customer-login-logo"
            >

            <h1>Welcome to NoQ</h1>

            <p>
                Skip the Waiting. Manage Your Time.
                Book appointments and join queues
                with a simpler experience.
            </p>

        </section>


        <!-- LOGIN FORM -->

        <section class="customer-login-form-section">

            <h2>Customer Login</h2>

            <p class="customer-login-description">
                Sign in to access your NoQ account.
            </p>


            <?php if ($message !== ''): ?>

                <div
                    class="customer-login-error"
                    role="alert"
                >
                    <?= htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php endif; ?>


            <form
                method="POST"
                class="customer-login-form"
                id="customerLoginForm"
            >

                <div class="customer-login-field">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="username"
                        required
                    >

                </div>


                <div class="customer-login-field">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                <!-- REUSABLE SAGE BUTTON -->

                <div class="customer-login-submit">

                    <?php

                    $buttonText = 'Login to NoQ';
                    $buttonType = 'submit';
                    $buttonSize = 'large';

                    require __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>

            </form>


            <!-- REGISTRATION -->

            <div class="customer-login-register">

                <p>
                    Don't have a customer account?
                </p>

                <a href="register.php">
                    Create Your Account
                </a>

            </div>

        </section>

    </div>

</main>


<script>

/* =========================================
   LOGIN LOADING FEEDBACK
   ========================================= */

document.getElementById('customerLoginForm')
    .addEventListener('submit', function () {

        const button = this.querySelector(
            'button[type="submit"]'
        );

        if (button) {

            button.disabled = true;
            button.textContent = 'Signing in...';

        }

    });

</script>

</body>
</html>

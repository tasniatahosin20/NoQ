
<?php

session_start();

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$message = "";
$username = "";

/*
 BUSINESS LOGIN
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = "SELECT
                ba.account_id,
                ba.business_id,
                ba.username,
                ba.password_hash,
                ba.account_status,
                b.business_name,
                b.approval_status,
                b.business_status

            FROM business_account ba

            INNER JOIN business b
                ON ba.business_id = b.business_id

            WHERE ba.username = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$username]);

    $business = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $business &&
        password_verify($password, $business['password_hash'])
    ) {

        if (
            $business['account_status'] !== 'ACTIVE' || 
            $business['business_status'] !== 'ACTIVE'
        ) {

            $message = "Your business account is inactive or suspended.";

        } elseif ($business['approval_status'] === 'PENDING') {

            $message = "Your registration is waiting for admin approval.";

        } elseif ($business['approval_status'] === 'REJECTED') {

            $message = "Your business registration was rejected.";

        } elseif ($business['approval_status'] === 'APPROVED') {

            // Regenerate session ID

            session_regenerate_id(true);

            // Store business information

            $_SESSION['business_account_id'] =
                $business['account_id'];

            $_SESSION['business_id'] =
                $business['business_id'];

            $_SESSION['business_name'] =
                $business['business_name'];

            // Redirect to business dashboard

            header("Location: dashboard.php");
            exit;

        }

    } else {

        $message = "Invalid username or password.";

    }

}

/*
 PAGE HEADER
*/

$pageTitle = 'Business Login - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* 
   BUSINESS LOGIN PAGE
 */

.business-login-page {
    min-height: calc(100vh - 1px);
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 25px;

    background: var(--noq-cream);
}

.business-login-container {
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


/* 
   BRANDING SECTION
 */

.business-login-brand {
    background: var(--noq-navy);
    color: var(--noq-cream);

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;

    padding: 45px 35px;

    text-align: center;
}

.business-login-logo {
    width: min(280px, 90%);
    height: auto;
    object-fit: contain;

    margin-bottom: 25px;
}

.business-login-brand h1 {
    color: var(--noq-cream);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 12px;
}

.business-login-brand p {
    color: var(--noq-cream);

    font-size: 15px;
    line-height: 1.8;

    max-width: 350px;
}


/* 
   LOGIN FORM SECTION
 */

.business-login-form-section {
    background: var(--noq-white);
    color: var(--noq-navy);

    padding: 45px 40px;

    display: flex;
    flex-direction: column;
    justify-content: center;
}

.business-login-form-section h2 {
    color: var(--noq-navy);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 7px;
}

.business-login-description {
    color: var(--noq-navy);

    font-size: 14px;

    margin-bottom: 28px;
    opacity: 0.8;
}


/* 
   ERROR MESSAGE
 */

.business-login-error {
    background: var(--noq-orange);
    color: var(--noq-cream);

    padding: 12px 15px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 700;

    margin-bottom: 20px;

    animation: noqFeedback 0.3s ease;
}


/* 
   FORM FIELDS
 */

.business-login-form {
    width: 100%;
}

.business-login-field {
    margin-bottom: 21px;
}

.business-login-field label {
    display: block;

    color: var(--noq-navy);

    font-size: 14px;
    font-weight: 700;

    margin-bottom: 9px;
}

.business-login-field input {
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

.business-login-field input::placeholder {
    color: var(--noq-navy);
    opacity: 0.5;
}

.business-login-field input:focus {
    border-color: var(--noq-navy);

    box-shadow:
        0 0 0 3px rgba(12, 68, 97, 0.12);
}


/* 
   LOGIN BUTTON
 */

.business-login-submit {
    width: 100%;
    margin-top: 7px;
}

.business-login-submit .noq-button {
    width: 100%;
    height: 49px;

    font-size: 15px;
}

.business-login-submit .noq-button:disabled {
    opacity: 0.7;
    cursor: wait;
}


/* 
   REGISTRATION LINK
 */

.business-login-register {
    margin-top: 25px;
    padding-top: 20px;

    border-top: 1px solid var(--noq-cream);

    text-align: center;
}

.business-login-register p {
    color: var(--noq-navy);
    font-size: 13px;

    margin-bottom: 12px;
}

.business-login-register a {
    color: var(--noq-orange);

    font-size: 14px;
    font-weight: 700;

    transition: opacity 0.2s ease;
}

.business-login-register a:hover {
    opacity: 0.75;
}


/* 
   FEEDBACK ANIMATION
 */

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


/* 
   RESPONSIVE
 */

@media (max-width: 768px) {

    .business-login-page {
        padding: 18px;
    }

    .business-login-container {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .business-login-brand {
        padding: 28px 22px;
    }

    .business-login-logo {
        width: 190px;
        margin-bottom: 12px;
    }

    .business-login-brand h1 {
        font-size: 23px;
    }

    .business-login-brand p {
        font-size: 13px;
    }

    .business-login-form-section {
        padding: 30px 25px;
    }

    .business-login-form-section h2 {
        font-size: 25px;
    }

}

@media (max-width: 480px) {

    .business-login-page {
        padding: 12px;
    }

    .business-login-brand {
        padding: 23px 16px;
    }

    .business-login-logo {
        width: 155px;
    }

    .business-login-form-section {
        padding: 25px 19px;
    }

}

</style>


<main class="business-login-page">

    <div class="business-login-container">


        <!-- BRANDING -->

        <section class="business-login-brand">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="business-login-logo"
            >

            <h1>Welcome to NoQ</h1>

            <p>
                Manage Your Business. Simplify Your Queues.
                Organize services, appointments and customer
                queues with a smarter experience.
            </p>

        </section>


        <!-- LOGIN FORM -->

        <section class="business-login-form-section">

            <h2>Business Login</h2>

            <p class="business-login-description">
                Sign in to manage your business account.
            </p>


            <?php if ($message !== ''): ?>

                <div
                    class="business-login-error"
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
                class="business-login-form"
                id="businessLoginForm"
            >

                <div class="business-login-field">

                    <label for="username">
                        Business Username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your business username"
                        value="<?= htmlspecialchars(
                            $username,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="username"
                        required
                    >

                </div>


                <div class="business-login-field">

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

                <div class="business-login-submit">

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

            <div class="business-login-register">

                <p>
                    Not registered your business yet?
                </p>

                <a href="register.php">
                    Register Your Business
                </a>

            </div>

        </section>

    </div>

</main>


<script>

/* 
   LOGIN LOADING FEEDBACK
 */

document.getElementById('businessLoginForm')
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

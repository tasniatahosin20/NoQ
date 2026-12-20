
<?php

session_start();

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$message = "";
$email = "";

/*
ADMIN LOGIN
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT
            admin_id,
            name,
            email,
            password_hash,
            account_status
         FROM admin
         WHERE email = ?
         AND account_status = 'ACTIVE'
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $admin &&
        password_verify($password, $admin['password_hash'])
    ) {

        // Regenerate session ID

        session_regenerate_id(true);

        // Store admin information

        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['name'];

        // Redirect to admin dashboard

        header("Location: dashboard.php");
        exit;

    } else {

        $message = "Invalid email or password.";

    }

}


/*
PAGE HEADER
*/

$pageTitle = 'Admin Login - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   ADMIN LOGIN PAGE */

.admin-login-page {

    min-height: calc(100vh - 1px);
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 25px;

    background: var(--noq-cream);
}

.admin-login-container {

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
   BRANDING SECTION */

.admin-login-brand {

    background: var(--noq-navy);
    color: var(--noq-cream);

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;

    padding: 45px 35px;

    text-align: center;
}

.admin-login-logo {

    width: min(280px, 90%);
    height: auto;

    object-fit: contain;

    margin-bottom: 25px;
}

.admin-login-brand h1 {

    color: var(--noq-cream);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 12px;
}

.admin-login-brand p {

    color: var(--noq-cream);

    font-size: 15px;
    line-height: 1.8;

    max-width: 350px;
}


/*
   LOGIN FORM SECTION */

.admin-login-form-section {

    background: var(--noq-white);
    color: var(--noq-navy);

    padding: 45px 40px;

    display: flex;
    flex-direction: column;
    justify-content: center;
}

.admin-login-form-section h2 {

    color: var(--noq-navy);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 7px;
}

.admin-login-description {

    color: var(--noq-navy);

    font-size: 14px;

    margin-bottom: 28px;
    opacity: .8;
}


/*
   ERROR MESSAGE */

.admin-login-error {

    background: var(--noq-orange);
    color: var(--noq-cream);

    padding: 12px 15px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 700;

    margin-bottom: 20px;

    animation: noqFeedback .3s ease;
}


/*
   FORM FIELDS */

.admin-login-form {
    width: 100%;
}

.admin-login-field {
    margin-bottom: 21px;
}

.admin-login-field label {

    display: block;

    color: var(--noq-navy);

    font-size: 14px;
    font-weight: 700;

    margin-bottom: 9px;
}

.admin-login-field input {

    width: 100%;
    height: 49px;

    padding: 12px 15px;

    border: 1.5px solid var(--noq-sage);
    border-radius: 9px;

    background: var(--noq-white);
    color: var(--noq-navy);

    font-family: inherit;
    font-size: 14px;

    outline: none;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

.admin-login-field input::placeholder {

    color: var(--noq-navy);
    opacity: .5;
}

.admin-login-field input:focus {

    border-color: var(--noq-navy);

    box-shadow:
        0 0 0 3px rgba(12,68,97,.12);
}


/*
   ORIGINAL ANIMATED LOGIN BUTTON */

.admin-login-submit {

    width: 100%;
    margin-top: 7px;
}

.admin-login-submit .noq-button {

    width: 100%;
    height: 49px;

    font-size: 15px;
}

.admin-login-submit .noq-button:disabled {

    opacity: .7;
    cursor: wait;
}


/*
   ADMIN PORTAL FOOTER */

.admin-login-footer {

    margin-top: 25px;
    padding-top: 20px;

    border-top: 1px solid var(--noq-cream);

    text-align: center;
}

.admin-login-footer p {

    color: var(--noq-navy);

    font-size: 12px;
    line-height: 1.7;

    margin: 0;
    opacity: .75;
}


/*
   FEEDBACK ANIMATION */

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
   RESPONSIVE */

@media (max-width: 768px) {

    .admin-login-page {
        padding: 18px;
    }

    .admin-login-container {

        max-width: 480px;

        grid-template-columns: 1fr;
    }

    .admin-login-brand {
        padding: 28px 22px;
    }

    .admin-login-logo {

        width: 190px;
        margin-bottom: 12px;
    }

    .admin-login-brand h1 {
        font-size: 23px;
    }

    .admin-login-brand p {
        font-size: 13px;
    }

    .admin-login-form-section {
        padding: 30px 25px;
    }

    .admin-login-form-section h2 {
        font-size: 25px;
    }

}


@media (max-width: 480px) {

    .admin-login-page {
        padding: 12px;
    }

    .admin-login-brand {
        padding: 23px 16px;
    }

    .admin-login-logo {
        width: 155px;
    }

    .admin-login-form-section {
        padding: 25px 19px;
    }

}

</style>


<main class="admin-login-page">

    <div class="admin-login-container">


        <!-- 
             BRANDING SECTION
        = -->

        <section class="admin-login-brand">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="admin-login-logo"
            >

            <h1>Welcome to NoQ</h1>

            <p>
                Manage the Platform. Support Businesses.
                Oversee registrations, monitor operations
                and maintain the NoQ platform.
            </p>

        </section>


        <!-- 
             LOGIN FORM
        = -->

        <section class="admin-login-form-section">

            <h2>Administrator Login</h2>

            <p class="admin-login-description">

                Sign in to access your NoQ administration portal.

            </p>


            <?php if ($message !== ''): ?>

                <div
                    class="admin-login-error"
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
                class="admin-login-form"
                id="adminLoginForm"
            >


                <!-- EMAIL -->

                <div class="admin-login-field">

                    <label for="email">
                        Administrator Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your admin email"
                        value="<?= htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="username"
                        required
                    >

                </div>


                <!-- PASSWORD -->

                <div class="admin-login-field">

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


                <!-- ORIGINAL ANIMATED SAGE BUTTON -->

                <div class="admin-login-submit">

                    <?php

                    $buttonText = 'Login to NoQ';
                    $buttonType = 'submit';
                    $buttonSize = 'large';

                    require __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


            </form>


            <!-- FOOTER -->

            <div class="admin-login-footer">

                <p>
                    NoQ Administration Portal
                    <br>
                    Authorized administrators only.
                </p>

            </div>


        </section>

    </div>

</main>


<script>

/*
   LOGIN LOADING FEEDBACK */

document.getElementById('adminLoginForm')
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

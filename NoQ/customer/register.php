
<?php

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$message = "";
$messageType = "";
$name = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $password === ""
    ) {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    } else {

        // Check existing email or phone
        $sql = "SELECT customer_id
                FROM customer
                WHERE email = ? OR phone = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$email, $phone]);

        if ($stmt->fetch()) {

            $message = "Email or phone number already exists.";
            $messageType = "error";

        } else {

            // Securely hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert customer
            $sql = "INSERT INTO customer
                    (name, email, phone, password_hash)
                    VALUES (?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $name,
                $email,
                $phone,
                $hashedPassword
            ]);

            $message = "Registration successful! You can now log in.";
            $messageType = "success";

            // Clear fields after successful registration
            $name = "";
            $email = "";
            $phone = "";

        }
    }
}


/*
|--------------------------------------------------------------------------
| PAGE HEADER
|--------------------------------------------------------------------------
*/

$pageTitle = 'Customer Registration - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* =========================================
   CUSTOMER REGISTRATION PAGE
   ========================================= */

.customer-register-page {
    min-height: 100vh;
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 25px;

    background: var(--noq-cream);
}

.customer-register-container {
    width: 100%;
    max-width: 1150px;

    display: grid;
    grid-template-columns: 0.85fr 1.15fr;

    background: var(--noq-navy);

    border-radius: 18px;
    overflow: hidden;

    box-shadow: var(--noq-shadow);
}


/* =========================================
   BRANDING
   ========================================= */

.customer-register-brand {
    background: var(--noq-navy);
    color: var(--noq-cream);

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;

    padding: 40px;

    text-align: center;
}

.customer-register-logo {
    width: min(280px, 90%);
    height: auto;

    object-fit: contain;

    margin-bottom: 25px;
}

.customer-register-brand h1 {
    color: var(--noq-cream);

    font-size: 29px;
    font-weight: 700;

    margin-bottom: 12px;
}

.customer-register-brand p {
    color: var(--noq-cream);

    font-size: 15px;
    line-height: 1.8;

    max-width: 350px;
}


/* =========================================
   FORM SECTION
   ========================================= */

.customer-register-form-section {
    background: var(--noq-white);
    color: var(--noq-navy);

    padding: 35px 45px;

    display: flex;
    flex-direction: column;
    justify-content: center;
}

.customer-register-form-section h2 {
    color: var(--noq-navy);

    font-size: 28px;
    font-weight: 700;

    margin-bottom: 5px;
}

.customer-register-description {
    color: var(--noq-navy);

    font-size: 14px;

    opacity: 0.8;

    margin-bottom: 22px;
}


/* =========================================
   FEEDBACK
   ========================================= */

.customer-register-message {
    padding: 12px 15px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 700;

    margin-bottom: 17px;

    animation: registerFeedback 0.3s ease;
}

.customer-register-message.error {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.customer-register-message.success {
    background: var(--noq-sage);
    color: var(--noq-cream);
}


/* =========================================
   FORM FIELDS
   ========================================= */

.customer-register-form {
    width: 100%;
}

.customer-register-field {
    margin-bottom: 15px;
}

.customer-register-field label {
    display: block;

    color: var(--noq-navy);

    font-size: 14px;
    font-weight: 700;

    margin-bottom: 7px;
}

.customer-register-field input {
    width: 100%;
    height: 45px;

    padding: 10px 14px;

    border: 1.5px solid var(--noq-sage);
    border-radius: 9px;

    background: var(--noq-white);
    color: var(--noq-navy);

    font-size: 14px;

    outline: none;

    transition: border-color 0.2s ease,
                box-shadow 0.2s ease;
}

.customer-register-field input:focus {
    border-color: var(--noq-navy);

    box-shadow:
        0 0 0 3px rgba(12, 68, 97, 0.12);
}

.customer-register-field input::placeholder {
    color: var(--noq-navy);
    opacity: 0.5;
}


/* =========================================
   PASSWORD REQUIREMENT
   ========================================= */

.customer-register-hint {
    display: block;

    color: var(--noq-navy);

    font-size: 11px;

    opacity: 0.7;

    margin-top: 5px;
}


/* =========================================
   REGISTER BUTTON
   ========================================= */

.customer-register-submit {
    width: 100%;
    margin-top: 9px;
}

.customer-register-submit .noq-button {
    width: 100%;
    height: 48px;

    font-size: 15px;
}

.customer-register-submit .noq-button:disabled {
    opacity: 0.7;
    cursor: wait;
}


/* =========================================
   LOGIN LINK
   ========================================= */

.customer-register-login {
    text-align: center;

    margin-top: 20px;
    padding-top: 17px;

    border-top: 1px solid var(--noq-cream);
}

.customer-register-login p {
    color: var(--noq-navy);

    font-size: 13px;

    margin-bottom: 8px;
}

.customer-register-login a {
    color: var(--noq-orange);

    font-size: 14px;
    font-weight: 700;

    transition: opacity 0.2s ease;
}

.customer-register-login a:hover {
    opacity: 0.75;
}


/* =========================================
   ANIMATION
   ========================================= */

@keyframes registerFeedback {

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

    .customer-register-page {
        padding: 18px;
    }

    .customer-register-container {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .customer-register-brand {
        padding: 25px 20px;
    }

    .customer-register-logo {
        width: 175px;
        margin-bottom: 12px;
    }

    .customer-register-brand h1 {
        font-size: 23px;
    }

    .customer-register-brand p {
        font-size: 13px;
    }

    .customer-register-form-section {
        padding: 28px 25px;
    }

    .customer-register-form-section h2 {
        font-size: 25px;
    }

}

@media (max-width: 480px) {

    .customer-register-page {
        padding: 12px;
    }

    .customer-register-form-section {
        padding: 24px 18px;
    }

}

</style>


<main class="customer-register-page">

    <div class="customer-register-container">

        <!-- BRANDING -->

        <section class="customer-register-brand">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="customer-register-logo"
            >

            <h1>Join NoQ</h1>

            <p>
                Create your customer account and enjoy
                a simpler way to book appointments
                and manage your queue.
            </p>

        </section>


        <!-- REGISTRATION FORM -->

        <section class="customer-register-form-section">

            <h2>Create Account</h2>

            <p class="customer-register-description">
                Enter your details to get started.
            </p>


            <?php if ($message !== ""): ?>

                <div
                    class="customer-register-message <?= $messageType ?>"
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
                class="customer-register-form"
                id="customerRegisterForm"
            >

                <div class="customer-register-field">

                    <label for="name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars(
                            $name,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="name"
                        required
                    >

                </div>


                <div class="customer-register-field">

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
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="customer-register-field">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="<?= htmlspecialchars(
                            $phone,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="tel"
                        required
                    >

                </div>


                <div class="customer-register-field">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <span class="customer-register-hint">
                        Minimum 8 characters.
                    </span>

                </div>


                <!-- REUSABLE SAGE BUTTON -->

                <div class="customer-register-submit">

                    <?php

                    $buttonText = 'Create Account';
                    $buttonType = 'submit';
                    $buttonSize = 'large';

                    require __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>

            </form>


            <!-- LOGIN LINK -->

            <div class="customer-register-login">

                <p>Already have an account?</p>

                <a href="login.php">
                    Login to NoQ
                </a>

            </div>

        </section>

    </div>

</main>


<script>

/* =========================================
   REGISTRATION LOADING FEEDBACK
   ========================================= */

document.getElementById('customerRegisterForm')
    .addEventListener('submit', function () {

        const button = this.querySelector(
            'button[type="submit"]'
        );

        if (button) {

            button.disabled = true;
            button.textContent = 'Creating Account...';

        }

    });

</script>

</body>
</html>

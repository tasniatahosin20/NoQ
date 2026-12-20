
<?php
$pageTitle = 'NoQ - Login Portal';
require_once __DIR__ . '/includes/header.php';

/*
|--------------------------------------------------------------------------
| CUSTOMER LOGIN BUTTON
|--------------------------------------------------------------------------
*/

$buttonText = 'Customer Login';
$buttonHref = 'customer/login.php';
$buttonSize = 'medium';

ob_start();
include __DIR__ . '/includes/components/button-sage.php';
$customerButton = ob_get_clean();

/*
|--------------------------------------------------------------------------
| CUSTOMER CARD
|--------------------------------------------------------------------------
*/

$cardWidth = '100%';
$cardHeight = '230px';

$cardContent = '
    <h2>Customer</h2>
    <p>Book appointments and join queues without unnecessary waiting.</p>
    ' . $customerButton . '
';

ob_start();
include __DIR__ . '/includes/components/card.php';
$customerCard = ob_get_clean();

/*
|--------------------------------------------------------------------------
| BUSINESS LOGIN BUTTON
|--------------------------------------------------------------------------
*/

$buttonText = 'Business Login';
$buttonHref = 'business/login.php';
$buttonSize = 'medium';

ob_start();
include __DIR__ . '/includes/components/button-sage.php';
$businessButton = ob_get_clean();

/*
|--------------------------------------------------------------------------
| BUSINESS CARD
|--------------------------------------------------------------------------
*/

$cardContent = '
    <h2>Business</h2>
    <p>Manage your services, queues and appointments efficiently.</p>
    ' . $businessButton . '
';

ob_start();
include __DIR__ . '/includes/components/card.php';
$businessCard = ob_get_clean();

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN BUTTON
|--------------------------------------------------------------------------
*/

$buttonText = 'Admin Login';
$buttonHref = 'admin/login.php';
$buttonSize = 'medium';

ob_start();
include __DIR__ . '/includes/components/button-sage.php';
$adminButton = ob_get_clean();

/*
|--------------------------------------------------------------------------
| ADMIN CARD
|--------------------------------------------------------------------------
*/

$cardContent = '
    <h2>Administrator</h2>
    <p>Manage business applications and the NoQ platform.</p>
    ' . $adminButton . '
';

ob_start();
include __DIR__ . '/includes/components/card.php';
$adminCard = ob_get_clean();

/*
|--------------------------------------------------------------------------
| REGISTRATION BUTTONS
|--------------------------------------------------------------------------
*/

$buttonText = 'Customer Registration';
$buttonHref = 'customer/register.php';
$buttonSize = 'small';

ob_start();
include __DIR__ . '/includes/components/button-orange.php';
$customerRegisterButton = ob_get_clean();

$buttonText = 'Business Registration';
$buttonHref = 'business/register.php';
$buttonSize = 'small';

ob_start();
include __DIR__ . '/includes/components/button-orange.php';
$businessRegisterButton = ob_get_clean();

?>

<style>

/* =========================================
   NOQ LOGIN PORTAL
========================================= */

.portal-page {
    min-height: 100vh;
    width: 100%;
    background: var(--noq-cream);

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 24px;
}

.portal-container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    text-align: center;
}

/* =========================================
   LOGO AND HEADING
========================================= */

.portal-logo {
    display: block;
    width: min(310px, 75%);
    height: auto;
    object-fit: contain;
    margin: 0 auto 8px;
}

.portal-heading {
    font-size: 30px;
    font-weight: 700;
    color: var(--noq-navy);
    margin-bottom: 6px;
}

.portal-subtitle {
    font-size: 16px;
    font-weight: 400;
    color: var(--noq-navy);
    margin-bottom: 24px;
}

/* =========================================
   LOGIN SECTION
========================================= */

.portal-section-title {
    color: var(--noq-navy);
    font-size: 25px;
    margin-bottom: 19px;
}

.portal-login-options {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
    margin-bottom: 24px;

    align-items: stretch;
}

/* =========================================
   CARD ALIGNMENT
========================================= */

.portal-login-options .noq-card-wrapper {
    width: 100%;
    height: 230px;
    min-width: 0;
}

/* Center all card content consistently */

.portal-login-options .noq-card-content {
    width: 100%;
    height: 100%;

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;

    text-align: center;

    gap: 10px;
    padding: 20px;
}

/* Card headings */

.portal-login-options .noq-card-content h2 {
    width: 100%;

    margin: 0;

    color: var(--noq-cream);
    font-size: 24px;
    font-weight: 700;

    text-align: center;
}

/* Card descriptions */

.portal-login-options .noq-card-content p {
    width: 100%;
    max-width: 310px;

    margin: 0;

    color: var(--noq-cream);
    font-size: 15px;
    font-weight: 400;
    line-height: 1.6;

    text-align: center;
    opacity: .95;
}

/* Login buttons */

.portal-login-options .noq-card-content .noq-button {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    width: 225px;
    max-width: 100%;
    min-width: 0;

    min-height: 48px;

    margin: 7px auto 0;

    white-space: nowrap;
    text-align: center;
    flex-shrink: 0;
}

/* =========================================
   REGISTRATION SECTION
========================================= */

.portal-register {
    width: 100%;
    max-width: 760px;

    margin: 0 auto;
    padding: 21px 24px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: var(--noq-radius);
    box-shadow: var(--noq-shadow);
}

.portal-register h3 {
    color: var(--noq-cream);
    font-size: 21px;
    font-weight: 700;
    margin-bottom: 5px;
}

.portal-register p {
    color: var(--noq-cream);
    font-size: 14px;
    font-weight: 400;
    margin-bottom: 14px;
    opacity: .95;
}

.portal-register-links {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
}

.portal-register-links .noq-button {
    white-space: nowrap;
}

/* =========================================
   BUTTON SIZING
========================================= */

.noq-button {
    white-space: nowrap;
    flex-shrink: 0;
}

.noq-button-medium {
    min-width: 200px;
    font-size: 15px;
}

.noq-button-small {
    min-width: 215px;
    font-size: 13px;
}

/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 768px) {

    .portal-page {
        align-items: flex-start;
        padding: 25px 16px;
    }

    .portal-login-options {
        grid-template-columns: 1fr;
        max-width: 430px;
        margin: 0 auto 24px;
    }

    .portal-login-options .noq-card-wrapper {
        height: 230px;
    }

    .portal-logo {
        width: min(270px, 75%);
    }

    .portal-heading {
        font-size: 25px;
    }

    .portal-subtitle {
        font-size: 14px;
        margin-bottom: 24px;
    }

    .portal-section-title {
        font-size: 22px;
    }

    .portal-login-options .noq-card-content h2 {
        font-size: 22px;
    }

    .portal-login-options .noq-card-content p {
        font-size: 14px;
    }
}

@media (max-width: 480px) {

    .portal-register {
        padding: 18px 12px;
    }

    .portal-register-links {
        flex-direction: column;
        gap: 10px;
    }

    .portal-register-links .noq-button {
        width: 100%;
        max-width: 280px;
    }

    .portal-heading {
        font-size: 22px;
    }
}

</style>

<main class="portal-page">

    <div class="portal-container">

        <!-- NOQ LOGO -->

        <img
            src="assets/images/noq-logo.webp"
            alt="NoQ Logo"
            class="portal-logo"
        >

        <h1 class="portal-heading">
            Queue Management System
        </h1>

        <p class="portal-subtitle">
            Skip the Waiting. Manage Your Time.
        </p>

        <!-- LOGIN OPTIONS -->

        <h2 class="portal-section-title">
            Login As
        </h2>

        <div class="portal-login-options">

            <?= $customerCard ?>

            <?= $businessCard ?>

            <?= $adminCard ?>

        </div>

        <!-- REGISTRATION -->

        <section class="portal-register">

            <h3>New to NoQ?</h3>

            <p>Create an account to get started.</p>

            <div class="portal-register-links">

                <?= $customerRegisterButton ?>

                <?= $businessRegisterButton ?>

            </div>

        </section>

    </div>

</main>

</body>
</html>

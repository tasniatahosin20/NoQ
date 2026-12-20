
<?php

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/../patterns/proxy/LoginAccessProxy.php";

$conn = Database::getInstance()->getConnection();

// Preserve Proxy Design Pattern
$accessProxy = new LoginAccessProxy($conn);
$accessProxy->protect('business');

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$businessName = $_SESSION['business_name'] ?? 'Business';

$pageTitle = 'Business Dashboard - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ BUSINESS DESIGN SYSTEM */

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
   SIDEBAR STYLES
   Shared with business pages */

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

    overflow-wrap: anywhere;
}

.business-welcome p {
    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    margin: 0;
    opacity: .9;
}


/*
   MAIN FEATURE CARD */

.business-main-feature {
    width: 100%;
    min-height: 390px;

    padding: 40px;

    display: flex;
    flex-direction: column;

    justify-content: center;
    align-items: flex-start;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 15px;

    box-shadow: 0 5px 18px rgba(12,68,97,.14);
}

.business-feature-label {
    color: var(--business-sage);

    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;

    margin-bottom: 17px;
}

.business-main-feature h2 {
    color: var(--business-cream);

    font-size: clamp(30px, 4vw, 43px);
    font-weight: 800;

    line-height: 1.2;

    margin: 0 0 15px;
}

.business-main-feature p {
    max-width: 520px;

    color: var(--business-cream);

    font-size: 15px;
    line-height: 1.8;

    margin: 0 0 28px;
    opacity: .9;
}


/*
   FEATURE BUTTON */

.business-main-feature .noq-button {
    min-width: 230px;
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

    .business-main-feature {
        min-height: 310px;
        padding: 28px 23px;
    }

}

@media(max-width: 480px) {

    .business-welcome {
        padding: 22px 18px;
    }

    .business-welcome h1 {
        font-size: 22px;
    }

    .business-main-feature {
        min-height: 280px;
        padding: 25px 20px;
    }

    .business-main-feature h2 {
        font-size: 30px;
    }

    .business-main-feature p {
        font-size: 13px;
    }

    .business-main-feature .noq-button {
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

    $activePage = 'dashboard';

    include __DIR__ . '/../includes/components/business-sidebar.php';

    ?>


    <!--
         MAIN WORKSPACE
= -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- WELCOME -->

            <section class="business-welcome">

                <h1>
                    Welcome, <?= h($businessName) ?>!
                </h1>

                <p>
                    Welcome to your NoQ business workspace.
                    Manage your customer queues efficiently.
                </p>

            </section>


            <!-- MAIN FEATURE -->

            <section class="business-main-feature">


                <h2>
                    Manage Queue
                </h2>

                <p>
                    Monitor customer queues, manage waiting
                    customers and control your queue operations
                    from one central workspace.
                </p>


                <!-- ANIMATED SAGE BUTTON -->

                <?php

                $buttonText = 'Open Queue Management';
                $buttonHref = 'manage_queue.php';
                $buttonSize = 'large';

                include __DIR__ . '/../includes/components/button-sage.php';

                ?>

            </section>


        </div>

    </section>

</main>

</body>
</html>

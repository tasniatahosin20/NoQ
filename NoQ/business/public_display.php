
<?php

session_start();

if (!isset($_SESSION['business_id'])) {
    header("Location: login.php");
    exit;
}

$businessId = (int) $_SESSION['business_id'];


// 1. GENERATE PUBLIC DISPLAY URL

$projectPath = dirname(dirname($_SERVER['SCRIPT_NAME']));
$projectPath = rtrim($projectPath, '/\\');

$protocol = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) ? 'https://' : 'http://';

$displayUrl = $protocol .
              $_SERVER['HTTP_HOST'] .
              $projectPath .
              '/display/queue_display.php?business_id=' .
              $businessId;


// 2. HELPER

function h($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// 3. PAGE HEADER

$pageTitle = 'Public Queue Display - NoQ';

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
   LEFT SIDEBAR - DASHBOARD DESIGN */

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


/* LOGOUT */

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
   WELCOME HEADER */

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
   DISPLAY INTRODUCTION */

.display-intro {

    padding: 25px 28px;
    margin-bottom: 22px;

    background: var(--business-sage);
    color: var(--business-cream);

    border-radius: 12px;

    box-shadow: 0 4px 14px rgba(12,68,97,.08);
}

.display-intro h2 {

    color: var(--business-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 9px;
}

.display-intro p {

    color: var(--business-cream);

    font-size: 13px;
    line-height: 1.7;

    margin: 0;
}


/*
   DISPLAY CARDS */

.display-grid {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 20px;
    align-items: stretch;
}

.display-card {

    min-width: 0;
    min-height: 290px;

    padding: 27px;

    display: flex;
    flex-direction: column;
    align-items: flex-start;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);

    transition: transform .2s ease;
}

.display-card:hover {
    transform: translateY(-3px);
}


/*
   CARD CONTENT */

.display-card-icon {

    width: 48px;
    height: 48px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin-bottom: 19px;

    border-radius: 10px;

    background: var(--business-sage);
    color: var(--business-cream);

    font-size: 23px;
    font-weight: 700;
}

.display-card h2 {

    color: var(--business-cream);

    font-size: 19px;
    font-weight: 700;

    margin: 0 0 10px;
}

.display-card p {

    color: var(--business-cream);

    font-size: 12px;
    line-height: 1.75;

    margin: 0 0 20px;
    opacity: .9;
}

.display-card .noq-button {
    margin-top: auto;
    white-space: normal;
    text-align: center;
}


/*
   DISPLAY LINK INPUT */

.display-link-input {

    width: 100%;
    min-height: 45px;

    padding: 11px 12px;

    margin-bottom: 13px;

    box-sizing: border-box;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 2px solid transparent;
    border-radius: 7px;

    font-family: Arial, sans-serif;
    font-size: 12px;

    outline: none;
}

.display-link-input:focus {
    border-color: var(--business-sage);
}


/*
   COPY BUTTON */

.display-copy-button {

    min-height: 44px;
    width: 100%;

    padding: 11px 18px;

    margin-top: auto;

    background: var(--business-sage);
    color: var(--business-cream);

    border: none;
    border-radius: 7px;

    font-family: Arial, sans-serif;
    font-size: 13px;
    font-weight: 700;

    cursor: pointer;

    transition: all .25s ease;
}

.display-copy-button:hover {

    background: #6B8E70;

    transform: translateY(-2px);

    box-shadow: 0 5px 12px rgba(0,0,0,.15);
}

.display-copy-button:active {
    transform: translateY(0);
}


/*
   COPY MESSAGE */

.display-copy-message {

    min-height: 18px;

    margin-top: 10px;

    color: #C9E5CC;

    font-size: 11px;
    font-weight: 600;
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

}

@media(max-width: 520px) {

    .business-welcome {
        padding: 22px 18px;
    }

    .business-welcome h1 {
        font-size: 22px;
    }

    .display-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .display-card {
        min-height: 260px;
        padding: 23px;
    }

}
/* Align both display card buttons */

.display-card:first-child .noq-button {
    margin-top: auto;
    margin-bottom: 28px;
    min-height: 49px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.display-copy-button {
    min-height: 49px;
}

</style>


<main class="business-layout">


    <!--          REUSABLE LEFT SIDEBAR
     -->

    <?php

    $activePage = 'display';

    include __DIR__ .
        '/../includes/components/business-sidebar.php';

    ?>


    <!--          MAIN WORKSPACE
     -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- PAGE HEADER -->

            <section class="business-welcome">

                <h1>Display Management</h1>

                <p>
                    Manage how your customers view live queue
                    information through your public display.
                </p>

            </section>


            <!-- INTRODUCTION -->

            <section class="display-intro">

                <h2>Your Public Queue Display</h2>

                <p>
                    Your business queue display is ready.
                    Open it on a TV, computer, phone or tablet
                    to show customers the latest queue information.
                </p>

            </section>


            <!--                  DISPLAY OPTIONS
             -->

            <section class="display-grid">


                <!-- OPEN DISPLAY -->

                <div class="display-card">

                        
                    <h2>Public Queue Display</h2>

                    <p>
                        Open your live queue display on another
                        screen. Customers can view current queue
                        numbers and service information.
                    </p>


                    <?php

                    $buttonText = 'Open Public Display';
                    $buttonHref = $displayUrl;
                    $buttonSize = 'medium';

                    include __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


                <!-- COPY DISPLAY LINK -->

                <div class="display-card">

                    

                    <h2>Share Display Link</h2>

                    <p>
                        Copy your unique public display link
                        and open it on a TV, computer or
                        another device.
                    </p>


                    <input
                        type="text"
                        id="displayLink"
                        class="display-link-input"
                        value="<?= h($displayUrl) ?>"
                        readonly
                        aria-label="Public queue display URL"
                    >


                    <button
                        type="button"
                        class="display-copy-button"
                        onclick="copyLink()"
                    >
                        Copy Display Link
                    </button>


                    <p
                        id="copyMessage"
                        class="display-copy-message"
                        role="status"
                        aria-live="polite"
                    ></p>

                </div>


            </section>


        </div>

    </section>

</main>


<script>

async function copyLink() {

    const input = document.getElementById('displayLink');
    const message = document.getElementById('copyMessage');
    const button = document.querySelector('.display-copy-button');

    const originalText = 'Copy Display Link';

    try {

        if (navigator.clipboard && window.isSecureContext) {

            await navigator.clipboard.writeText(input.value);

        } else {

            input.focus();
            input.select();
            input.setSelectionRange(0, 99999);

            const copied = document.execCommand('copy');

            if (!copied) {
                throw new Error('Copy failed');
            }
        }

        message.textContent = 'Display link copied successfully!';
        button.textContent = 'Copied!';

        setTimeout(() => {

            button.textContent = originalText;
            message.textContent = '';

        }, 2500);

    } catch (error) {

        input.focus();
        input.select();

        message.textContent = 'Please copy the selected link manually.';

    }

}

</script>

</body>
</html>

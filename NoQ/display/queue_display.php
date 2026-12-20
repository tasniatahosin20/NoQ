
<?php

$businessId = (int) ($_GET['business_id'] ?? 0);

if ($businessId <= 0) {
    http_response_code(400);
    exit('Invalid business ID.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<meta name="theme-color" content="#0C4461">

<title>NoQ - Public Queue Display</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>

/*
   NOQ FOUR-COLOR DESIGN SYSTEM */

:root {
    --noq-navy: #0C4461;
    --noq-sage: #7D9F81;
    --noq-cream: #FAEDDB;
    --noq-orange: #FC8118;

    --noq-card: #164F6B;
    --noq-card-light: #285F78;
}

* {
    box-sizing: border-box;
}

html {
    min-height: 100%;
}

body {
    margin: 0;
    padding: 28px;
    min-height: 100vh;

    background: var(--noq-cream);
    color: var(--noq-navy);

    font-family: inherit;
}


/*
   MAIN CONTAINER */

.display-container {
    width: 100%;
    max-width: 1600px;
    margin: 0 auto;
}


/*
   HEADER */

.display-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 20px;

    padding: 25px 30px;
    margin-bottom: 25px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.display-brand h1 {
    margin: 0;

    color: var(--noq-cream);

    font-size: clamp(25px, 3vw, 36px);
    font-weight: 800;
}

.display-brand p {
    margin: 8px 0 0;

    color: var(--noq-cream);

    font-size: 14px;
    opacity: .85;
}


/*
   HEADER RIGHT */

.display-header-right {
    display: flex;
    align-items: center;
    justify-content: flex-end;

    gap: 15px;
    flex-wrap: wrap;
}

.display-updated {
    color: var(--noq-cream);

    font-size: 12px;
    opacity: .8;
}


/*
   FULLSCREEN BUTTON */

.display-fullscreen-button {
    min-height: 45px;

    padding: 11px 20px;

    background: var(--noq-sage);
    color: var(--noq-cream);

    border: 2px solid var(--noq-sage);
    border-radius: 8px;

    font-family: inherit;
    font-size: 13px;
    font-weight: 700;

    cursor: pointer;

    transition: all .25s ease;
}

.display-fullscreen-button:hover {
    background: transparent;
    border-color: var(--noq-sage);

    transform: translateY(-2px);

    box-shadow: 0 5px 12px rgba(0,0,0,.15);
}


/*
   QUEUE GRID */

.queue-grid {
    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 20px;
    align-items: stretch;
}


/*
   QUEUE CARD */

.queue-card {
    min-width: 0;

    padding: 25px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);

    /* No repeated animation during refresh */
}


/*
   QUEUE HEADING */

.queue-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 12px;

    margin-bottom: 23px;
}

.queue-heading h2 {
    margin: 0;

    color: var(--noq-cream);

    font-size: clamp(18px, 2vw, 24px);
    font-weight: 700;

    overflow-wrap: anywhere;
}


/*
   QUEUE STATUS */

.queue-status {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    padding: 8px 13px;

    border-radius: 30px;

    font-size: 11px;
    font-weight: 800;

    white-space: nowrap;
}

.queue-status.OPEN {
    background: var(--noq-sage);
    color: var(--noq-cream);
}

.queue-status.PAUSED {
    background: var(--noq-orange);
    color: var(--noq-cream);
}

.queue-status.CLOSED {
    background: #6C7479;
    color: var(--noq-cream);
}


/*
   QUEUE SECTIONS */

.queue-sections {
    display: grid;

    grid-template-columns: repeat(3, minmax(0, 1fr));

    gap: 12px;
}

.queue-section {
    min-width: 0;
    min-height: 145px;

    padding: 18px 10px;

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: flex-start;

    text-align: center;

    background: var(--noq-card);

    border: 1px solid rgba(250,237,219,.14);

    border-radius: 10px;
}

.queue-section h3 {
    min-height: 30px;

    margin: 0 0 15px;

    color: var(--noq-cream);

    font-size: 12px;
    font-weight: 700;

    letter-spacing: .5px;
    line-height: 1.4;
}


/*
   QUEUE NUMBERS */

.queue-number {
    color: var(--noq-cream);

    font-size: clamp(25px, 3vw, 39px);
    font-weight: 800;

    line-height: 1.3;

    overflow-wrap: anywhere;
}

.queue-number.now-calling {
    color: var(--noq-orange);
}

.queue-number.now-serving {
    color: var(--noq-sage);
}

.queue-number.up-next {
    color: var(--noq-cream);
}

.queue-number + .queue-number {
    margin-top: 8px;
}

.queue-empty {
    color: var(--noq-cream);

    font-size: 22px;
    opacity: .5;
}


/*
   EMPTY / ERROR MESSAGE */

.queue-message {
    grid-column: 1 / -1;

    padding: 40px 20px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 13px;

    text-align: center;

    font-size: 15px;
    line-height: 1.7;
}


/*
   FOOTER */

.display-footer {
    margin-top: 25px;
    padding: 16px;

    background: var(--noq-navy);
    color: var(--noq-cream);

    border-radius: 10px;

    text-align: center;
    font-size: 11px;
}


/*
   FULLSCREEN MODE */

body:fullscreen {
    padding: 25px;
    overflow-y: auto;
}

body:fullscreen .display-container {
    max-width: 1800px;
}

body:fullscreen .queue-card {
    padding: 30px;
}

body:fullscreen .queue-section {
    min-height: 180px;
}

body:fullscreen .queue-number {
    font-size: clamp(35px, 4vw, 55px);
}


/*
   RESPONSIVE */

@media(max-width: 900px) {

    .queue-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 600px) {

    body {
        padding: 14px;
    }

    .display-header {
        flex-direction: column;
        align-items: flex-start;

        padding: 22px 18px;
    }

    .display-header-right {
        width: 100%;
        justify-content: space-between;
    }

    .display-fullscreen-button {
        flex-shrink: 0;
    }

    .queue-card {
        padding: 18px 12px;
    }

    .queue-sections {
        gap: 7px;
    }

    .queue-section {
        min-height: 125px;
        padding: 14px 5px;
    }

    .queue-section h3 {
        font-size: 10px;
    }

    .queue-number {
        font-size: 25px;
    }

    .queue-heading h2 {
        font-size: 17px;
    }

}

@media(max-width: 360px) {

    .queue-sections {
        grid-template-columns: 1fr;
    }

    .queue-section {
        min-height: 100px;
    }

}

</style>

</head>

<body>

<div class="display-container">


    <!-- =====================================
         HEADER
    ====================================== -->

    <header class="display-header">

        <div class="display-brand">

            <h1>NoQ Queue Display</h1>

            <p id="businessName">
                Loading business...
            </p>

        </div>

        <div class="display-header-right">

            <span
                class="display-updated"
                id="lastUpdated"
            >
                Connecting...
            </span>

            <button
                type="button"
                class="display-fullscreen-button"
                onclick="openFullscreen()"
            >
                Full Screen
            </button>

        </div>

    </header>


    <!-- =====================================
         LIVE QUEUE GRID
    ====================================== -->

    <main
        id="queueGrid"
        class="queue-grid"
        aria-live="polite"
    >

        <div class="queue-message">
            Loading today's queues...
        </div>

    </main>


</div>


<script>

/*
   QUEUE CONFIGURATION */

const businessId = <?= $businessId ?>;

const endpoint =
    'get_queue_data.php?business_id=' +
    encodeURIComponent(businessId);

let previousQueueHTML = null;

let refreshTimer = null;

let isLoading = false;


/*
   HTML ESCAPING */

function escapeHtml(value) {

    return String(value ?? '').replace(
        /[&<>"']/g,
        c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c])
    );

}


/*
   QUEUE NUMBERS */

function numberList(items, className) {

    if (!Array.isArray(items) || !items.length) {

        return '<div class="queue-empty">—</div>';

    }

    return items.map(number => `

        <div class="queue-number ${className}">
            #${escapeHtml(number)}
        </div>

    `).join('');

}


/*
   QUEUE CARD */

function queueCard(q) {

    const allowedStatuses = [
        'OPEN',
        'PAUSED',
        'CLOSED'
    ];

    const status = allowedStatuses.includes(q.queue_status)
        ? q.queue_status
        : 'CLOSED';

    return `

        <section class="queue-card">

            <div class="queue-heading">

                <h2>
                    ${escapeHtml(q.service_name)}
                </h2>

                <span class="queue-status ${status}">
                    ${status}
                </span>

            </div>


            <div class="queue-sections">


                <div class="queue-section">

                    <h3>NOW CALLING</h3>

                    ${numberList(
                        q.now_calling,
                        'now-calling'
                    )}

                </div>


                <div class="queue-section">

                    <h3>NOW SERVING</h3>

                    ${numberList(
                        q.now_serving,
                        'now-serving'
                    )}

                </div>


                <div class="queue-section">

                    <h3>UP NEXT</h3>

                    ${numberList(
                        q.up_next,
                        'up-next'
                    )}

                </div>


            </div>

        </section>

    `;

}


/*
   LOAD QUEUE DATA */

async function loadQueue() {

    // Prevent overlapping requests

    if (isLoading) return;

    isLoading = true;

    const grid = document.getElementById('queueGrid');

    try {

        const response = await fetch(endpoint, {
            cache: 'no-store'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {

            throw new Error(
                data.message || 'Could not load queue.'
            );

        }


        // BUSINESS NAME

        document.getElementById('businessName').textContent =
            data.business_name;


        // LAST UPDATED

        document.getElementById('lastUpdated').textContent =
            'Updated: ' +
            new Date().toLocaleTimeString();


        // CREATE NEW QUEUE CONTENT

        const newHTML = data.queues.length

            ? data.queues.map(queueCard).join('')

            : `
                <div class="queue-message">
                    No queues have been created
                    for this business today.
                </div>
            `;


        // UPDATE ONLY WHEN CONTENT CHANGES

        if (newHTML !== previousQueueHTML) {

            grid.innerHTML = newHTML;

            previousQueueHTML = newHTML;

        }


    } catch (error) {

        // Keep existing queue cards visible.

        document.getElementById('lastUpdated').textContent =
            'Connection problem';

        console.error(
            'Queue refresh error:',
            error
        );

    } finally {

        isLoading = false;

        // Schedule next refresh after completion.

        clearTimeout(refreshTimer);

        refreshTimer = setTimeout(
            loadQueue,
            3000
        );

    }

}


/*
   FULLSCREEN */

async function openFullscreen() {

    try {

        if (!document.fullscreenElement) {

            await document.documentElement.requestFullscreen();

        } else {

            await document.exitFullscreen();

        }

    } catch (error) {

        console.error(
            'Fullscreen unavailable:',
            error
        );

    }

}


/*
   AUTOMATIC REFRESH */

// Initial load

loadQueue();

</script>

</body>
</html>

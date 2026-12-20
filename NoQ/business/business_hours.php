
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

$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$business ||
    $business['account_status'] !== 'ACTIVE' ||
    $business['business_status'] !== 'ACTIVE' ||
    $business['approval_status'] !== 'APPROVED'
) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


// 2. DAYS OF THE WEEK

$days = [
    'MON' => 'Monday',
    'TUE' => 'Tuesday',
    'WED' => 'Wednesday',
    'THU' => 'Thursday',
    'FRI' => 'Friday',
    'SAT' => 'Saturday',
    'SUN' => 'Sunday'
];


// 3. CSRF TOKEN

if (empty($_SESSION['hours_csrf'])) {
    $_SESSION['hours_csrf'] = bin2hex(random_bytes(32));
}

$message = '';


// 4. HANDLE SCHEDULE UPDATE

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['hours_csrf'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $submittedHours = $_POST['hours'] ?? [];

    $schedule = [];
    $errors = [];

    foreach ($days as $dayCode => $dayName) {

        $data = $submittedHours[$dayCode] ?? [];

        $isClosed = isset($data['is_closed']);

        $openingTimeRaw = trim(
            (string)($data['opening_time'] ?? '')
        );

        $closingTimeRaw = trim(
            (string)($data['closing_time'] ?? '')
        );

        if ($isClosed) {

            $schedule[$dayCode] = [
                'is_closed' => 1,
                'opening_time' => null,
                'closing_time' => null
            ];

            continue;
        }

        if (
            $openingTimeRaw === '' ||
            $closingTimeRaw === ''
        ) {
            $errors[] = "$dayName: Enter both opening and closing times.";
            continue;
        }

        $normalizeTime = static function ($time) {

            if (preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
                $time
            )) {
                return $time . ':00';
            }

            if (preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/',
                $time
            )) {
                return $time;
            }

            return false;
        };

        $openingTime = $normalizeTime($openingTimeRaw);
        $closingTime = $normalizeTime($closingTimeRaw);

        if (
            $openingTime === false ||
            $closingTime === false
        ) {
            $errors[] = "$dayName: Invalid time format.";
            continue;
        }

        if ($closingTime <= $openingTime) {
            $errors[] = "$dayName: Closing time must be later than opening time.";
            continue;
        }

        $schedule[$dayCode] = [
            'is_closed' => 0,
            'opening_time' => $openingTime,
            'closing_time' => $closingTime
        ];
    }



    // 5. SAVE SCHEDULE


    if (!empty($errors)) {

        $message = implode(" ", $errors);

    } else {

        try {

            $conn->beginTransaction();

            $sql = "INSERT INTO business_hours
                    (
                        business_id,
                        day_of_week,
                        opening_time,
                        closing_time,
                        is_closed
                    )
                    VALUES (?, ?, ?, ?, ?)

                    ON DUPLICATE KEY UPDATE
                        opening_time = VALUES(opening_time),
                        closing_time = VALUES(closing_time),
                        is_closed = VALUES(is_closed)";

            $stmt = $conn->prepare($sql);

            foreach ($schedule as $dayCode => $data) {

                $stmt->execute([
                    $businessId,
                    $dayCode,
                    $data['opening_time'],
                    $data['closing_time'],
                    $data['is_closed']
                ]);
            }

            $conn->commit();

            $_SESSION['hours_message'] =
                "Business operating hours updated successfully!";

            header("Location: business_hours.php");
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Could not save operating hours. Please try again.";
        }
    }
}


// 6. GET EXISTING BUSINESS HOURS

$sql = "SELECT day_of_week,
               opening_time,
               closing_time,
               is_closed
        FROM business_hours
        WHERE business_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$businessId]);

$existingHours = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $existingHours[$row['day_of_week']] = $row;
}


// 7. SUCCESS MESSAGE

if (isset($_SESSION['hours_message'])) {

    $message = $_SESSION['hours_message'];

    unset($_SESSION['hours_message']);
}


// 8. HELPER

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// 9. PAGE HEADER

$pageTitle = 'Operating Hours - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ BUSINESS DESIGN SYSTEM
   MATCH DASHBOARD EXACTLY */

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

.hours-message {

    padding: 14px 18px;
    margin-bottom: 20px;

    background: var(--business-sage);
    color: white;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 600;

    line-height: 1.6;
}


/*
   INFORMATION CARD */

.hours-note {

    padding: 19px 23px;
    margin-bottom: 22px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 12px;

    box-shadow: 0 4px 14px rgba(12,68,97,.10);
}

.hours-note h2 {

    color: var(--business-cream);

    font-size: 17px;
    margin: 0 0 9px;
}

.hours-note p {

    color: var(--business-cream);

    font-size: 12px;
    line-height: 1.7;

    margin: 0;
    opacity: .9;
}


/*
   WEEKLY SCHEDULE CARD */

.hours-box {

    padding: 25px;

    background: var(--business-navy);
    color: var(--business-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.hours-box h2 {

    color: var(--business-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0 0 20px;
}


/*
   SCHEDULE GRID */

.hours-header,
.day-row {

    display: grid;

    grid-template-columns:
        minmax(100px, 1.1fr)
        minmax(120px, 1fr)
        minmax(120px, 1fr)
        minmax(90px, .7fr);

    gap: 13px;
    align-items: center;
}

.hours-header {

    padding: 13px 12px;

    background: #285B72;

    border-radius: 8px;

    color: var(--business-cream);

    font-size: 11px;
    font-weight: 700;
}

.day-row {

    padding: 14px 12px;

    border-bottom: 1px solid rgba(250,237,219,.15);

    transition: background .2s ease;
}

.day-row:hover {
    background: rgba(250,237,219,.06);
}

.day-name {

    color: var(--business-cream);

    font-size: 13px;
    font-weight: 700;
}


/*
   TIME INPUTS */

.day-row input[type="time"] {

    width: 100%;
    min-width: 0;

    min-height: 40px;

    padding: 8px 10px;

    background: var(--business-cream);
    color: var(--business-navy);

    border: 2px solid transparent;
    border-radius: 7px;

    font-family: Arial, sans-serif;
    font-size: 12px;

    box-sizing: border-box;

    outline: none;
}

.day-row input[type="time"]:focus {
    border-color: var(--business-sage);
}

.day-row input[type="time"]:disabled {

    opacity: .4;
    cursor: not-allowed;
}


/*
   CLOSED CHECKBOX */

.closed-option {

    display: flex;
    align-items: center;
    justify-content: flex-start;

    gap: 8px;

    color: var(--business-cream);

    font-size: 12px;
    font-weight: 600;

    cursor: pointer;
    white-space: nowrap;
}

.closed-option input {

    width: 17px;
    height: 17px;

    accent-color: var(--business-sage);

    cursor: pointer;
}


/*
   SAVE BUTTON */

.hours-actions {

    display: flex;
    align-items: center;
    justify-content: flex-start;

    margin-top: 23px;
    padding-top: 20px;

    border-top: 1px solid rgba(250,237,219,.18);
}

/* Retain the NoQ animated button appearance */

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

    .hours-header {
        display: none;
    }

    .day-row {

        grid-template-columns: 1fr 1fr;

        gap: 12px;

        padding: 16px 8px;
    }

    .day-name {
        grid-column: 1 / -1;
        font-size: 14px;
    }

    .closed-option {
        grid-column: 1 / -1;
    }

}

@media(max-width: 480px) {

    .business-welcome {
        padding: 22px 18px;
    }

    .business-welcome h1 {
        font-size: 22px;
    }

    .hours-box {
        padding: 17px 12px;
    }

    .hours-note {
        padding: 17px;
    }

    .hours-save-button {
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

    $activePage = 'hours';

    include __DIR__ .
        '/../includes/components/business-sidebar.php';

    ?>


    <!-- 
         MAIN WORKSPACE
    = -->

    <section class="business-main">

        <div class="business-main-container">


            <!-- PAGE HEADER -->

            <section class="business-welcome">

                <h1>Business Operating Hours</h1>

                <p>
                    Set your weekly schedule and manage
                    the days and times your business operates.
                </p>
                <p>
                    Weekly closed days will not allow appointment bookings.
                </p>

            </section>


            <!-- MESSAGE -->

            <?php if ($message !== ''): ?>

                <div class="hours-message">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>


            <!-- WEEKLY SCHEDULE -->

            <section class="hours-box">

                <h2>Weekly Schedule</h2>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['hours_csrf']) ?>"
                    >


                    <!-- TABLE HEADINGS -->

                    <div class="hours-header">

                        <span>Day</span>

                        <span>Opening Time</span>

                        <span>Closing Time</span>

                        <span>Closed?</span>

                    </div>


                    <!-- SEVEN DAYS -->

                    <?php foreach ($days as $code => $dayName):

                        $dayData = $existingHours[$code] ?? [];

                        $opening = !empty($dayData['opening_time'])
                            ? substr($dayData['opening_time'], 0, 5)
                            : '';

                        $closing = !empty($dayData['closing_time'])
                            ? substr($dayData['closing_time'], 0, 5)
                            : '';

                        $isClosed = isset($dayData['is_closed'])
                            && (int)$dayData['is_closed'] === 1;

                    ?>

                        <div class="day-row">

                            <strong class="day-name">
                                <?= h($dayName) ?>
                            </strong>


                            <input
                                type="time"
                                step="60"
                                name="hours[<?= h($code) ?>][opening_time]"
                                value="<?= h($opening) ?>"
                                <?= $isClosed ? 'disabled' : '' ?>
                                aria-label="<?= h($dayName) ?> opening time"
                            >


                            <input
                                type="time"
                                step="60"
                                name="hours[<?= h($code) ?>][closing_time]"
                                value="<?= h($closing) ?>"
                                <?= $isClosed ? 'disabled' : '' ?>
                                aria-label="<?= h($dayName) ?> closing time"
                            >


                            <label class="closed-option">

                                <input
                                    type="checkbox"
                                    name="hours[<?= h($code) ?>][is_closed]"
                                    value="1"
                                    <?= $isClosed ? 'checked' : '' ?>
                                    onchange="toggleTimes(this)"
                                >

                                Closed

                            </label>

                        </div>

                    <?php endforeach; ?>


                    <!-- SAVE BUTTON -->

                    <div class="hours-actions">

                        <button
                            type="submit"
                            class="noq-button noq-button-sage noq-button-medium hours-save-button"
                        >
                            Save Operating Hours
                        </button>

                    </div>

                </form>

            </section>


        </div>

    </section>

</main>


<script>

// Disable time inputs when a day is marked closed.

function toggleTimes(checkbox) {

    const row = checkbox.closest('.day-row');

    const inputs = row.querySelectorAll('input[type="time"]');

    inputs.forEach(function(input) {

        input.disabled = checkbox.checked;

    });

}

</script>

</body>
</html>


<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/Database.php";

$conn = Database::getInstance()->getConnection();

$adminName = $_SESSION['admin_name'] ?? 'Administrator';


// DASHBOARD STATISTICS

$stmt = $conn->query(
    "SELECT COUNT(*)
     FROM business_application
     WHERE application_status = 'PENDING'"
);
$pending = (int) $stmt->fetchColumn();


$stmt = $conn->query(
    "SELECT COUNT(*)
     FROM business
     WHERE approval_status = 'APPROVED'"
);
$approved = (int) $stmt->fetchColumn();


$stmt = $conn->query(
    "SELECT COUNT(*)
     FROM business_application
     WHERE application_status = 'REJECTED'"
);
$rejected = (int) $stmt->fetchColumn();


$pageTitle = 'Admin Dashboard - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ ADMIN DASHBOARD */

.admin-dashboard-page {

    --admin-navy: #0C4461;
    --admin-sage: #7D9F81;
    --admin-cream: #FAEDDB;
    --admin-orange: #FC8118;

    min-height: 100vh;
    padding: 35px;

    background: var(--admin-cream);
}

.admin-dashboard-container {

    width: 100%;
    max-width: 1250px;

    margin: 0 auto;
}


/*
   WELCOME */

.admin-welcome {

    display: flex;
    align-items: center;
    gap: 22px;

    padding: 22px 30px;
    margin-bottom: 30px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.admin-welcome-logo {

    width: 115px;
    height: 65px;

    object-fit: contain;
    flex-shrink: 0;
}

.admin-welcome h1 {

    color: var(--admin-cream);

    font-size: 29px;
    font-weight: 700;

    margin: 0;
}

@media(max-width: 520px) {

    .admin-welcome {
        gap: 13px;
        padding: 18px;
    }

    .admin-welcome-logo {
        width: 85px;
        height: 52px;
    }

    .admin-welcome h1 {
        font-size: 21px;
    }

}

/*
   SECTION HEADINGS */

.admin-section-heading {

    margin-bottom: 20px;
}

.admin-section-heading h2 {

    color: var(--admin-navy);

    font-size: 24px;
    font-weight: 700;

    margin: 0;
}


/*
   MANAGEMENT GRID */

.admin-management-section {
    margin-bottom: 35px;
}

.admin-management-grid {

    display: grid;

    grid-template-columns: repeat(4, minmax(0, 1fr));

    gap: 18px;
}


/*
   MANAGEMENT CARDS */

.admin-management-card {

    min-width: 0;
    min-height: 205px;

    padding: 25px 20px;

    display: flex;
    flex-direction: column;
    align-items: flex-start;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);

    transition: transform .2s ease;
}

.admin-management-card:hover {
    transform: translateY(-3px);
}

.admin-management-card h3 {

    color: var(--admin-cream);

    font-size: 19px;
    font-weight: 700;

    line-height: 1.4;

    margin: 0 0 25px;
}

.admin-management-card .noq-button {

    width: 100%;
    margin-top: auto;

    white-space: normal;
    text-align: center;
}


/*
   PLATFORM OVERVIEW */

.admin-stats-grid {

    display: grid;

    grid-template-columns: repeat(3, minmax(0, 1fr));

    gap: 18px;
}

.admin-stat-card {

    min-height: 145px;

    padding: 25px;

    display: flex;
    flex-direction: column;
    justify-content: center;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.admin-stat-card.pending {
    border-bottom: 5px solid var(--admin-orange);
}

.admin-stat-card.approved {
    border-bottom: 5px solid var(--admin-sage);
}

.admin-stat-card.rejected {
    border-bottom: 5px solid var(--admin-orange);
}

.admin-stat-card h3 {

    color: var(--admin-cream);

    font-size: 15px;
    font-weight: 600;

    margin: 0 0 12px;
}

.admin-stat-card strong {

    color: var(--admin-cream);

    font-size: 36px;
    font-weight: 800;
}


/*
   LOGOUT */

.admin-dashboard-footer {

    display: flex;
    justify-content: flex-end;

    margin-top: 28px;
    padding-top: 20px;

    border-top: 1px solid rgba(12,68,97,.18);
}


/*
   RESPONSIVE */

@media(max-width: 1050px) {

    .admin-management-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media(max-width: 768px) {

    .admin-dashboard-page {
        padding: 22px 17px;
    }

    .admin-welcome {
        padding: 24px;
    }

    .admin-welcome h1 {
        font-size: 25px;
    }

}

@media(max-width: 520px) {

    .admin-dashboard-page {
        padding: 17px 12px;
    }

    .admin-welcome {
        padding: 22px 18px;
    }

    .admin-welcome h1 {
        font-size: 22px;
    }

    .admin-management-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .admin-management-card {
        min-height: 160px;
    }

    .admin-stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .admin-stat-card {
        min-height: 110px;
    }

    .admin-stat-card strong {
        font-size: 30px;
    }

    .admin-dashboard-footer {
        justify-content: center;
    }

}

</style>


<main class="admin-dashboard-page">

    <div class="admin-dashboard-container">


        <!-- WELCOME -->

        <section class="admin-welcome">

    <img
        src="../assets/images/noq-logo.webp"
        alt="NoQ Logo"
        class="admin-welcome-logo"
    >

    <h1>
        Welcome,
        <?= htmlspecialchars(
            $adminName,
            ENT_QUOTES,
            'UTF-8'
        ) ?>!
    </h1>

</section>


        <!-- PLATFORM MANAGEMENT -->

        <section class="admin-management-section">

            <div class="admin-section-heading">
                <h2>Platform Management</h2>
            </div>


            <div class="admin-management-grid">


                <!-- APPLICATIONS -->

                <div class="admin-management-card">

                    <h3>Business Applications</h3>

                    <?php

                    $buttonText = 'View Applications';
                    $buttonHref = 'applications.php';
                    $buttonSize = 'medium';

                    include __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


                <!-- BUSINESSES -->

                <div class="admin-management-card">

                    <h3>Manage Businesses</h3>

                    <?php

                    $buttonText = 'Manage Businesses';
                    $buttonHref = 'businesses.php';
                    $buttonSize = 'medium';

                    include __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


                <!-- CATEGORIES -->

                <div class="admin-management-card">

                    <h3>Category Management</h3>

                    <?php

                    $buttonText = 'Manage Categories';
                    $buttonHref = 'categories.php';
                    $buttonSize = 'medium';

                    include __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


                <!-- REPORTS -->

                <div class="admin-management-card">

                    <h3>Reports</h3>

                    <?php

                    $buttonText = 'View Reports';
                    $buttonHref = 'reports.php';
                    $buttonSize = 'medium';

                    include __DIR__ .
                        '/../includes/components/button-sage.php';

                    ?>

                </div>


            </div>

        </section>


        <!-- PLATFORM OVERVIEW -->

        <section class="admin-overview-section">

            <div class="admin-section-heading">
                <h2>Platform Overview</h2>
            </div>


            <div class="admin-stats-grid">


                <div class="admin-stat-card pending">

                    <h3>Pending Applications</h3>

                    <strong><?= $pending ?></strong>

                </div>


                <div class="admin-stat-card approved">

                    <h3>Approved Businesses</h3>

                    <strong><?= $approved ?></strong>

                </div>


                <div class="admin-stat-card rejected">

                    <h3>Rejected Applications</h3>

                    <strong><?= $rejected ?></strong>

                </div>


            </div>

        </section>


        <!-- LOGOUT -->

        <footer class="admin-dashboard-footer">

            <?php

            $buttonText = 'Logout';
            $buttonHref = 'logout.php';
            $buttonSize = 'medium';

            include __DIR__ .
                '/../includes/components/button-orange.php';

            ?>

        </footer>


    </div>

</main>

</body>
</html>

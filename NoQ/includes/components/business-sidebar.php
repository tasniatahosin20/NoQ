
<?php

/*
REUSABLE BUSINESS SIDEBAR
*/

$activePage = $activePage ?? 'dashboard';

?>

<!-- LEFT SIDEBAR -->

<aside class="business-sidebar">


    <!-- LOGO -->

    <div class="business-sidebar-logo">

        <img
            src="../assets/images/noq-logo.webp"
            alt="NoQ Logo"
        >

        <p>Business Portal</p>

    </div>


    <!-- NAVIGATION HEADING -->

    <div class="business-sidebar-heading">
        Main Menu
    </div>


    <!-- NAVIGATION OPTIONS -->

    <nav class="business-sidebar-nav">

        <a
            href="dashboard.php"
            class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"
        >
            Dashboard
        </a>


        <a
            href="manage_services.php"
            class="<?= $activePage === 'services' ? 'active' : '' ?>"
        >
            Manage Services
        </a>


        <a
            href="manage_queue.php"
            class="<?= $activePage === 'queue' ? 'active' : '' ?>"
        >
            Manage Queue
        </a>


        <a
            href="manage_appointments.php"
            class="<?= $activePage === 'appointments' ? 'active' : '' ?>"
        >
            Manage Appointments
        </a>


        <a
            href="manage_profile.php"
            class="<?= $activePage === 'profile' ? 'active' : '' ?>"
        >
            Business Profile
        </a>


        <a
            href="business_hours.php"
            class="<?= $activePage === 'hours' ? 'active' : '' ?>"
        >
            Operating Hours
        </a>


        <a
            href="manage_slots.php"
            class="<?= $activePage === 'slots' ? 'active' : '' ?>"
        >
            Appointment Slots
        </a>


        <a
            href="payment_monitoring.php"
            class="<?= $activePage === 'payments' ? 'active' : '' ?>"
        >
            Payment Monitoring
        </a>


        <a
            href="public_display.php"
            class="<?= $activePage === 'display' ? 'active' : '' ?>"
        >
            Public Queue Display
        </a>

    </nav>


    <!-- LOGOUT -->

    <div class="business-sidebar-bottom">

        <?php

        $buttonText = 'Logout';
        $buttonHref = 'logout.php';
        $buttonSize = 'medium';

        include __DIR__ . '/button-orange.php';

        ?>

    </div>


</aside>

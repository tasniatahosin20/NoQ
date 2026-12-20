
<?php

require_once __DIR__ . "/DashboardAccessInterface.php";
require_once __DIR__ . "/RealDashboardAccess.php";

class LoginAccessProxy implements DashboardAccessInterface {

    private $realAccess;

    public function __construct($conn) {

        $this->realAccess = new RealDashboardAccess($conn);
    }

    public function hasAccess($role) {

        // Only customer and business roles are supported.
        if (!in_array($role, ['customer', 'business'], true)) {
            return false;
        }

        return $this->realAccess->hasAccess($role);
    }

    public function protect($role) {

        // Start session if it has not already started.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check access through the Proxy.
        if (!$this->hasAccess($role)) {

            if ($role === 'customer') {
                header("Location: login.php");
                exit;
            }

            if ($role === 'business') {
                header("Location: login.php");
                exit;
            }

            http_response_code(403);
            exit("Access denied.");
        }
    }
}

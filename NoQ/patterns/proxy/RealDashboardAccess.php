
<?php

require_once __DIR__ . "/DashboardAccessInterface.php";

class RealDashboardAccess implements DashboardAccessInterface {

    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function hasAccess($role) {

        // CUSTOMER ACCESS
        if ($role === 'customer') {

            if (!isset($_SESSION['customer_id'])) {
                return false;
            }

            $customerId = (int) $_SESSION['customer_id'];

            $sql = "SELECT customer_id
                    FROM customer
                    WHERE customer_id = ?
                      AND account_status = 'ACTIVE'
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$customerId]);

            return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
        }


        // BUSINESS ACCESS
        if ($role === 'business') {

            if (
                !isset($_SESSION['business_account_id']) ||
                !isset($_SESSION['business_id'])
            ) {
                return false;
            }

            $accountId = (int) $_SESSION['business_account_id'];
            $businessId = (int) $_SESSION['business_id'];

            $sql = "SELECT ba.account_id
                    FROM business_account ba

                    INNER JOIN business b
                        ON ba.business_id = b.business_id

                    WHERE ba.account_id = ?
                      AND ba.business_id = ?
                      AND ba.account_status = 'ACTIVE'
                      AND b.business_status = 'ACTIVE'
                      AND b.approval_status = 'APPROVED'

                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                $accountId,
                $businessId
            ]);

            return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return false;
    }
}


<?php

require_once __DIR__ . "/QueueStrategy.php";

class AppointmentPriorityStrategy implements QueueStrategy {

    public function selectNextCustomer($customers) {

        if (empty($customers)) {
            return null;
        }

        // First, check appointment customers
        foreach ($customers as $customer) {

            if ($customer['entry_type'] === 'APPOINTMENT') {
                return $customer;
            }

        }

        // If no appointment exists, select the first customer
        return $customers[0];
    }

}

?>

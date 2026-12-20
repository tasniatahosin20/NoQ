
<?php

require_once __DIR__ . "/QueueStrategy.php";

class FifoStrategy implements QueueStrategy {

    public function selectNextCustomer($customers) {

        if (empty($customers)) {
            return null;
        }

        return $customers[0];
    }

}

?>


<?php

class PriorityQueue {

    private $items = [];

    // Insert a customer with a priority
    public function insert($customer, $priority) {

        $this->items[] = [
            "customer" => $customer,
            "priority" => $priority
        ];

        // Sort customers by priority
        // Smaller number means higher priority
        for ($i = count($this->items) - 1; $i > 0; $i--) {

            if ($this->items[$i]["priority"] <
                $this->items[$i - 1]["priority"]) {

                $temp = $this->items[$i];

                $this->items[$i] = $this->items[$i - 1];

                $this->items[$i - 1] = $temp;

            } else {
                break;
            }
        }
    }

    // Remove the highest-priority customer
    public function remove() {

        if ($this->isEmpty()) {
            return null;
        }

        return array_shift($this->items);
    }

    public function isEmpty() {
        return count($this->items) == 0;
    }

    public function display() {
        return $this->items;
    }
}
?>

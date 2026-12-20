
<?php

class Queue {

    private $items = [];

    // Add a customer to the queue
    public function enqueue($customer) {

        $this->items[] = $customer;

    }

    // Remove the first customer
    public function dequeue() {

        if ($this->isEmpty()) {
            return null;
        }

        return array_shift($this->items);

    }

    // Check whether queue is empty
    public function isEmpty() {

        return count($this->items) == 0;

    }

    // Show the first customer
    public function peek() {

        if ($this->isEmpty()) {
            return null;
        }

        return $this->items[0];

    }

    // Show all waiting customers
    public function getAll() {

        return $this->items;

    }

    // Count waiting customers
    public function size() {

        return count($this->items);

    }

}

?>

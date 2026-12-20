
<?php

// Each node stores customer data
// and a link to the next node.

class Node {

    public $data;
    public $next;

    public function __construct($data) {

        $this->data = $data;
        $this->next = null;

    }

}


// Linked List class
class LinkedList {

    private $head;
    private $count;

    public function __construct() {

        $this->head = null;
        $this->count = 0;

    }


    // Insert customer at the end
    public function insert($data) {

        $newNode = new Node($data);

        if ($this->head === null) {

            $this->head = $newNode;

        } else {

            $current = $this->head;

            while ($current->next !== null) {

                $current = $current->next;

            }

            $current->next = $newNode;

        }

        $this->count++;

    }


    // Delete customer using entry ID
    public function delete($entryId) {

        if ($this->head === null) {
            return false;
        }

        // If first node matches
        if ($this->head->data['entry_id'] == $entryId) {

            $this->head = $this->head->next;

            $this->count--;

            return true;

        }

        $current = $this->head;

        while ($current->next !== null) {

            if ($current->next->data['entry_id'] == $entryId) {

                $current->next = $current->next->next;

                $this->count--;

                return true;

            }

            $current = $current->next;

        }

        return false;

    }


    // Search customer using entry ID
    public function search($entryId) {

        $current = $this->head;

        while ($current !== null) {

            if ($current->data['entry_id'] == $entryId) {

                return $current->data;

            }

            $current = $current->next;

        }

        return null;

    }


    // Display all customers
    public function display() {

        $current = $this->head;

        $customers = [];

        while ($current !== null) {

            $customers[] = $current->data;

            $current = $current->next;

        }

        return $customers;

    }


    // Count total nodes
    public function size() {

        return $this->count;

    }

}

?>

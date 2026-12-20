
<?php

class HashTable {

    private $table = [];

    // Insert data using a key
    public function insert($key, $value) {

        $this->table[$key] = $value;
    }

    // Search data using a key
    public function search($key) {

        if (isset($this->table[$key])) {
            return $this->table[$key];
        }

        return null;
    }

    // Delete data using a key
    public function delete($key) {

        if (isset($this->table[$key])) {
            unset($this->table[$key]);
            return true;
        }

        return false;
    }

    // Display all data
    public function display() {

        return $this->table;
    }
}
?>

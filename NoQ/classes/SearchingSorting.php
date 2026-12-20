
<?php

class SearchingSorting {

    // 1. Linear Search
    public function linearSearch($customers, $id) {

        foreach ($customers as $index => $customer) {

            if ($customer['entry_id'] == $id) {
                return $index;
            }
        }

        return -1;
    }


    // 2. Binary Search
    // Customers must be sorted by entry_id
    public function binarySearch($customers, $id) {

        $low = 0;
        $high = count($customers) - 1;

        while ($low <= $high) {

            $mid = (int)(($low + $high) / 2);

            if ($customers[$mid]['entry_id'] == $id) {
                return $mid;
            }

            if ($customers[$mid]['entry_id'] < $id) {
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }

        return -1;
    }


    // 3. Bubble Sort
    // Arrange customers by queue position
    public function bubbleSort($customers) {

        $n = count($customers);

        for ($i = 0; $i < $n - 1; $i++) {

            for ($j = 0; $j < $n - $i - 1; $j++) {

                if ($customers[$j]['queue_position'] >
                    $customers[$j + 1]['queue_position']) {

                    $temp = $customers[$j];

                    $customers[$j] = $customers[$j + 1];

                    $customers[$j + 1] = $temp;
                }
            }
        }

        return $customers;
    }
}
?>

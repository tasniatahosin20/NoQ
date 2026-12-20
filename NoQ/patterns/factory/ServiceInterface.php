<?php

// Abstract Product

interface ServiceInterface {

    public function getDetails();

}


// Concrete Product 1

class MedicalService implements ServiceInterface {

    private $name;
    private $description;
    private $fee;
    private $duration;
    private $paymentRequired;

    public function __construct($name, $description, $fee, $duration, $paymentRequired) {

        $this->name = $name;
        $this->description = $description;
        $this->fee = $fee;
        $this->duration = $duration;
        $this->paymentRequired = $paymentRequired;

    }

    public function getDetails() {

        return [
            "service_name" => $this->name,
            "description" => $this->description,
            "fee" => $this->fee,
            "estimated_duration" => $this->duration,
            "payment_required" => $this->paymentRequired
        ];

    }

}


// Concrete Product 2

class GeneralService implements ServiceInterface {

    private $name;
    private $description;
    private $fee;
    private $duration;
    private $paymentRequired;

    public function __construct($name, $description, $fee, $duration, $paymentRequired) {

        $this->name = $name;
        $this->description = $description;
        $this->fee = $fee;
        $this->duration = $duration;
        $this->paymentRequired = $paymentRequired;

    }

    public function getDetails() {

        return [
            "service_name" => $this->name,
            "description" => $this->description,
            "fee" => $this->fee,
            "estimated_duration" => $this->duration,
            "payment_required" => $this->paymentRequired
        ];

    }

}

?>
<?php

require_once __DIR__ . "/ServiceInterface.php";


// Abstract Factory

interface ServiceFactory {

    public function createService($name, $description, $fee, $duration, $paymentRequired);

}


// Concrete Factory 1

class MedicalServiceFactory implements ServiceFactory {

    public function createService($name, $description, $fee, $duration, $paymentRequired) {

        return new MedicalService(
            $name,
            $description,
            $fee,
            $duration,
            $paymentRequired
        );

    }

}


// Concrete Factory 2

class GeneralServiceFactory implements ServiceFactory {

    public function createService($name, $description, $fee, $duration, $paymentRequired) {

        return new GeneralService(
            $name,
            $description,
            $fee,
            $duration,
            $paymentRequired
        );

    }

}

?>
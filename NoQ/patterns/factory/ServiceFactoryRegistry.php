<?php

require_once __DIR__ . "/ServiceTypes.php";
require_once __DIR__ . "/ServiceFactory.php";


class ServiceFactoryRegistry {

    private static $instance = null;

    private $factories = [];


    // Private Constructor

    private function __construct() {

        $this->registerFactory(
            ServiceTypes::MEDICAL,
            new MedicalServiceFactory()
        );

        $this->registerFactory(
            ServiceTypes::GENERAL,
            new GeneralServiceFactory()
        );

    }


    // Singleton Method

    public static function getInstance() {

        if (self::$instance === null) {

            self::$instance = new ServiceFactoryRegistry();

        }

        return self::$instance;

    }


    // Register Factory

    public function registerFactory($type, $factory) {

        $this->factories[$type] = $factory;

    }


    // Get Factory

    public function getFactory($type) {

        return $this->factories[$type] ?? null;

    }

}

?>
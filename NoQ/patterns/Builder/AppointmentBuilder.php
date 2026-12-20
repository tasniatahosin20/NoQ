<?php
//abstract builder
require_once __DIR__ . "/Appointment.php";

abstract class AppointmentBuilder
{
    protected $product;

    public function __construct()
    {
        $this->product = new Appointment();
    }

    abstract public function SetCustomer($customerId);

    abstract public function SetBusiness($businessId);

    abstract public function SetService($serviceId);

    abstract public function SetSlot($slotId);

    abstract public function SetPaymentDetails($paymentRequired);

    public function ReturnProduct()
    {
        return $this->product;
    }
}
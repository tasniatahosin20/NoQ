<?php
//concrete builder
require_once __DIR__ . "/AppointmentBuilder.php";

class MedicalAppointmentBuilder extends AppointmentBuilder
{
    public function SetCustomer($customerId)
    {
        $this->product->customerId = (int)$customerId;
    }

    public function SetBusiness($businessId)
    {
        $this->product->businessId = (int)$businessId;
    }

    public function SetService($serviceId)
    {
        $this->product->serviceId = (int)$serviceId;
    }

    public function SetSlot($slotId)
    {
        $this->product->slotId = (int)$slotId;
    }

    public function SetPaymentDetails($paymentRequired)
    {
        $this->product->paymentRequired = (bool)$paymentRequired;
        $this->product->appointmentType = "MEDICAL";
    }
}


class GeneralAppointmentBuilder extends AppointmentBuilder
{
    public function SetCustomer($customerId)
    {
        $this->product->customerId = (int)$customerId;
    }

    public function SetBusiness($businessId)
    {
        $this->product->businessId = (int)$businessId;
    }

    public function SetService($serviceId)
    {
        $this->product->serviceId = (int)$serviceId;
    }

    public function SetSlot($slotId)
    {
        $this->product->slotId = (int)$slotId;
    }

    public function SetPaymentDetails($paymentRequired)
    {
        $this->product->paymentRequired = (bool)$paymentRequired;
        $this->product->appointmentType = "GENERAL";
    }
}
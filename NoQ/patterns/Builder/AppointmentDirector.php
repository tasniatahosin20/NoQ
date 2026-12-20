<?php
//director
require_once __DIR__ . "/AppointmentBuilder.php";

class AppointmentDirector
{
    public function CreateAppointment(
        AppointmentBuilder $builder,
        $customerId,
        $businessId,
        $serviceId,
        $slotId,
        $paymentRequired
    ) {

        $builder->SetCustomer($customerId);

        $builder->SetBusiness($businessId);

        $builder->SetService($serviceId);

        $builder->SetSlot($slotId);

        $builder->SetPaymentDetails($paymentRequired);

        return $builder->ReturnProduct();
    }
}
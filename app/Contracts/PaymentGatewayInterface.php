<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    public function charge(int $reference, int $amountCents): string;
}

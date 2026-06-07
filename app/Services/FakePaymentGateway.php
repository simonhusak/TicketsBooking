<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use RuntimeException;

class FakePaymentGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly bool $shouldFail = false,
        private readonly bool $shouldTimeout = false,
    ) {}

    public function charge(int $reference, int $amountCents): string
    {
        if ($this->shouldTimeout) {
            throw new RuntimeException('Payment gateway timeout.');
        }

        if ($this->shouldFail) {
            throw new RuntimeException('Payment gateway declined the charge.');
        }

        return 'fake-txn-' . $reference . '-' . $amountCents;
    }
}

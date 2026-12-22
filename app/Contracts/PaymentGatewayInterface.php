<?php

namespace App\Contracts;

use App\Models\Order;

interface PaymentGatewayInterface
{
    public function initiatePayment(Order $order): array;

    public function handleWebhook(array $data): bool;
}
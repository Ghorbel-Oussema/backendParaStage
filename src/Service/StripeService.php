<?php
namespace App\Service;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeService
{
    public function __construct(string $secretKey)
    {
        Stripe::setApiKey($secretKey);
    }

    public function createPaymentIntent(int $orderId, float $amount, string $currency = 'eur'): PaymentIntent
    {
        return PaymentIntent::create([
            'amount'   => (int) round($amount * 100), // cents
            'currency' => $currency,
            'metadata' => [
                'order_id' => $orderId,
            ],
        ]);
    }
}

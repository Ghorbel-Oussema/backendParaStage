<?php 
// src/Controller/StripeWebhookController.php

namespace App\Controller;

use App\Facade\PaiementFacade;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/stripe')]
class StripeWebhookController extends AbstractController
{
    #[Route('/webhook', name: 'stripe_webhook', methods: ['POST'])]
    public function webhook(Request $request, PaiementFacade $paiementFacade): JsonResponse
    {
        $payload   = $request->getContent();
        $sigHeader = $request->headers->get('Stripe-Signature');
        $secret    = $_ENV['STRIPE_WEBHOOK_SECRET'] ?? '';

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Webhook invalide'], 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            $intent  = $event->data->object;
            $orderId = $intent->metadata['order_id'] ?? null;
            $amount  = $intent->amount_received / 100;

            if ($orderId) {
                $paiementFacade->marquerCommandePayeeDepuisStripe((int)$orderId, $intent->id, $amount);
            }
        }

        return $this->json(['success' => true]);
    }
}

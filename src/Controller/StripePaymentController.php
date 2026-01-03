<?php 
namespace App\Controller;

use App\Facade\OrderFacade;
use App\Facade\PaiementFacade;
use App\Service\StripeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/stripe')]
class StripePaymentController extends AbstractController
{
    public function __construct(
        private OrderFacade $orderFacade,
        private PaiementFacade $paiementFacade,
        private StripeService $stripeService
    ) {}

    #[Route('/create-intent/{orderId}', name: 'stripe_create_intent', methods: ['POST'])]
    public function createIntent(int $orderId): JsonResponse
    {
        $order = $this->orderFacade->getOrderById($orderId);
        if (!$order) {
            return $this->json(['success' => false, 'error' => 'Commande non trouvée'], 404);
        }

        $amount = (float) $order->getMontantFinal(); // montant après promos/coupon/etc.

        $intent = $this->stripeService->createPaymentIntent($orderId, $amount, 'eur');

        // Enregistrer un Paiement en "en_attente"
        $paiement = $this->paiementFacade->createPaiementEnAttenteStripe($order, $amount, $intent->id);

        return $this->json([
            'success'       => true,
            'clientSecret'  => $intent->client_secret,
            'paiementId'    => $paiement->getId(),
        ]);
    }
}

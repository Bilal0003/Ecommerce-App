<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class PaymentController extends AbstractController
{
    /**
     * @throws ApiErrorException
     */
    #[Route('/payment/{order_id}', name: 'app_payment', methods: "post")]
    #[IsCsrfTokenValid(new Expression('"payment-order-" ~ args["order_id"]'),
        tokenKey: '_token')]
    public function index($order_id, OrderRepository $orderRepository, EntityManagerInterface $entityManager): Response
    {

        $order = $orderRepository->findOneBy([
            'id' => $order_id,
            'user' => $this->getUser()
        ]);

        if (!$order) {
            return $this->redirectToRoute('app_home');
        }

        if ($order->getState() == 2) {
            return $this->redirectToRoute('app_success');
        }

        $stripe = new StripeClient($_ENV['STRIPE_SECRET_KEY']);
        // check if stripe checkout session still exists and reuse it.
        if ($order->getStripeSessionId()) {
            $session = $stripe->checkout->sessions->retrieve($order->getStripeSessionId());

            if ($session->status == 'open') {
                return $this->redirect($session->url);
            }
        }


        $DOMAIN = $_ENV['DOMAIN'];

        $line_items = [];

        foreach ($order->getOrderDetails() as $orderDetail) {
            $line_items[] = [
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $orderDetail->getProductPriceWtAsCents(),
                    'product_data' => [
                        'name' => $orderDetail->getProductName()
                    ],
                ],
                'quantity' => $orderDetail->getProductQuantity()
            ];
        }

        $checkout_session = $stripe->checkout->sessions->create(
            [
                'customer_email' => $this->getUser()->getEmail(),

                'line_items' => $line_items,
                'shipping_options' => [
                    [
                        'shipping_rate_data' => [
                            'type' => 'fixed_amount',
                            'fixed_amount' => [
                                'amount' => $order->getCarrierPrice(),
                                'currency' => 'eur',
                            ],
                            'display_name' => $order->getCarrierName(),
                        ],
                    ],
                ],
                'mode' => 'payment',
                'success_url' => $DOMAIN . '/account/order_confirmed/order-id=' . $order_id,
                'cancel_url' => $DOMAIN . '/order',
                'metadata' => ['order_id' => $order_id],


                // Provide a name (for example, hosted_web_0001) to label this Checkout integration and measure its conversion independently
                //'integration_identifier' => '{{INTEGRATION_ID}}',
            ], ['idempotency_key' => $order_id]);


        $order->setStripeSessionId($checkout_session->id);
        $entityManager->flush();

        header("HTTP/1.1 303 See Other");
        header("Location: " . $checkout_session->url);

        return $this->redirect($checkout_session->url);
    }


}

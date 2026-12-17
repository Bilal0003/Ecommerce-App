<?php

namespace App\RemoteEvent;

use App\Message\InvoicePDFMessage;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RemoteEvent\Attribute\AsRemoteEventConsumer;
use Symfony\Component\RemoteEvent\Consumer\ConsumerInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;

#[AsRemoteEventConsumer('stripe')]
final class StripeWebhookConsumer implements ConsumerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderRepository        $orderRepository,
        private LoggerInterface        $logger,
        private MessageBusInterface    $bus,
    )
    {

    }

    public function consume(RemoteEvent $event): void
    {
        $payload = $event->getPayload();
        $session = $payload['data']['object'];
        $orderId = $session['metadata']['order_id'] ?? null;

        switch ($event->getName()) {
            case 'checkout.session.completed':
                $email = $session['customer_details']['email'] ?? null;

                if (!$orderId || !$email) {
                    $this->logger->warning(
                        sprintf(
                            'Stripe checkout either has no order id or user email:
                        {orderId: %s}, {userEmail: %s', $orderId, $email)
                    );
                    return;
                }

                $order = $this->orderRepository->find($orderId);

                if (!$order) {
                    $this->logger->error('Order not found', [
                        'order_id' => $orderId,
                    ]);
                    return;
                }

                $order->setState(2);
                $this->entityManager->flush();

                // dispatch the invoicePDFMessage
                $this->bus->dispatch(new InvoicePDFMessage($orderId, $email));

                break;

            case 'payment_intent.payment_failed':
                if (!$orderId) {
                    $this->logger->warning('Stripe checkout has no order_id. intent:' . $event->getName());
                    return;
                }

                $order = $this->orderRepository->find($orderId);

                if (!$order) {
                    $this->logger->error('Order not found', [
                        'order_id' => $orderId,
                    ]);
                    return;
                }

                $order->setState(4);
                $this->entityManager->flush();

                break;


        }
    }
}

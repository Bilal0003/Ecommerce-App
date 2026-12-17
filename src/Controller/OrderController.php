<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Entity\Adresse;
use App\Entity\Order;
use App\Entity\OrderDetail;
use App\Form\DeliveryType;
use App\Message\InvoicePDFMessage;
use App\Repository\CarrierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class OrderController extends AbstractController
{


    #[Route('/order', name: 'app_order')]
    public function index(CarrierRepository      $carrierRepository,
                          Request                $request,
                          Cart                   $cart,
                          EntityManagerInterface $emi): Response
    {

        $cart = $cart->get();

        $user = $this->getUser();
        $allCarriers = $carrierRepository->findAll();
        $addresses = $emi->getRepository(Adresse::class)->findBy(['user' => $user]);

        $form = $this->createForm(DeliveryType::class, null,
            ['user' => $user,
                'allCarriers' => $allCarriers,

            ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // if user bypasses frontend delivery select check
            if (!$form->get('delivery')->getData()) {
                $this->addFlash('danger', 'Please add a shipping address');
                return $this->render('order/index.html.twig', ['deliveryForm' => $form,
                    'cart' => $cart,
                    'addresses' => $addresses]);
            }
            $order = new Order();

            $carrierName = $form->get('carrier')->getData()->getName();
            $carrierPrice = $form->get('carrier')->getData()->getPrice();
            $state = 1;
            $delivery = $form->get('delivery')->getData();

            // create the order objec

            $order->setCarrierName($carrierName)
                ->setCarrierPrice($carrierPrice)
                ->setState($state)
                ->setDelivery($delivery)->setCreatedAt(new \DateTime())
                ->setUser($user);


            // create orderDetail for each product in the cart

            foreach ($cart as $item) {
                $orderDetail = new OrderDetail();

                //dd($item['quantity']);
                $orderDetail->setProductName($item['product']->getName())
                    ->setProductPrice($item['product']->getPrice())
                    ->setProductIllustration($item['product']->getIllustration())
                    ->setProductQuantity($item['quantity'])
                    ->setProductTva($item['product']->getTva())
                    ->setMyOrder($order);

                $order->addOrderDetail($orderDetail);
            }

            $emi->persist($order);
            $emi->flush();

            return $this->redirectToRoute(
                'app_validate_order',
                ['order_id' => $order->getId()]);
        }


        return $this->render('order/index.html.twig', [
            'deliveryForm' => $form,
            'cart' => $cart,
            'addresses' => $addresses
        ]);
    }

    #[Route("/order/validate/{order_id}", name: 'app_validate_order')]
    public function validateOrder($order_id): response
    {

        return $this->render('order/validate.html.twig', [
            'order_id' => $order_id,
        ]);

    }

    #[Route("/order/{id}/confirm", name: 'app_confirm_order')]
    public function confirmOrder(Order $order, MessageBusInterface $bus, #[CurrentUser] $user): Response
    {
        $bus->dispatch(new InvoicePDFMessage($order->getId(), $user));
        return $this->redirectToRoute('app_success', ['order_id' => $order->getId()]);
    }
}

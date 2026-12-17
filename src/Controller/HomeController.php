<?php

namespace App\Controller;

use App\Entity\Order;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route("/invoice/orderId={id}  ", name: 'app_home_invoice')]
    public function invoice(Order $order): Response
    {
        $html = $this->render('invoice/invoice.html.twig', [
            'order' => $order
        ]);
        return $html;
    }
}

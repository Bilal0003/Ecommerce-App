<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class CartController extends AbstractController
{
    #[Route('/cart', name: 'app_cart')]
    public function index(Cart $cart): Response
    {
        $cart = $cart->get();

        return $this->render('cart/index.html.twig', [
            'cart' => $cart
        ]);
    }

    #[Route('/cart/add/{id}', name: 'app_cart_add', methods: 'post')]
    #[IsCsrfTokenValid('cart-add-1', tokenKey: '_token')]
    public function add($id,
                        ProductRepository $productRepository,
                        Cart $cart,
                        Request $request): Response
    {
        $product = $productRepository->findOneById($id);
        $cart->add($product);

        $this->addFlash('success', 'Product added to your cart.');

        $lastUrl = $request->headers->get('referer');

//        if (str_contains($lastUrl, 'category)')){
//            return $this->render('')
//        }
        return (!str_contains($lastUrl, 'category'))
            ? $this->redirectToRoute('app_cart')
            : $this->redirect($lastUrl);
    }

    #[Route('/cart/remove/{id}', name: 'app_cart_remove', methods: 'post')]
    #[IsCsrfTokenValid(new Expression('"cart-remove-" ~ args["id"]'), tokenKey: '_token')]
    public function remove($id,
                           ProductRepository $productRepository,
                           Cart $cart): Response
    {
        $product = $productRepository->findOneById($id);
        $cart->remove($product);

        $this->addFlash('success', 'Product removed from your cart.');


        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart/clear', name: 'app_cart_clear', methods: 'POST')]
    #[IsCsrfTokenValid('cart-clear', tokenKey: '_token')]
    public function clear(Cart $cart): Response
    {
        $cart->clear();
        return $this->redirectToRoute('app_cart', [
            'cart' => $cart
        ]);
    }
}

<?php

namespace App\Classe;


use Symfony\Component\HttpFoundation\RequestStack;

class Cart
{

    private RequestStack $requestStack;

    public function __construct(
        RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function add($product)
    {
        $cart = $this->requestStack->getSession()->get('cart', []);
        $productId = $product->getId();

        if (isset($cart[$productId])) {
            $cart[$productId] = [
                'product' => $product,
                'quantity' => $cart[$productId]['quantity'] + 1
            ];
        } else {
            $cart[$productId] = [
                'product' => $product,
                'quantity' => 1
            ];
        }
        $this->requestStack->getSession()->set('cart', $cart);
    }

    public function get(): mixed
    {
        return $this->requestStack->getSession()->get('cart');
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove('cart');
    }

    public function remove($product)
    {
        $cart = $this->requestStack->getSession()->get('cart');
        $productQuantity =& $cart[$product->getId()]['quantity'];

        if ($productQuantity > 1) {
            $productQuantity -= 1;
        } else {
            unset($cart[$product->getId()]);
        }
        //update session
        $this->requestStack->getSession()->set('cart', $cart);
    }

    public function getAllProductCount(): int
    {
        if (!$this->requestStack->getCurrentRequest()?->hasSession()) {
            return 0;
        }
        $cartContent = $this->requestStack->getSession()->get('cart');
        $count = 0;
        if (!$cartContent) {
            return 0;
        } else {
            foreach ($cartContent as $product) {
                $count += $product['quantity'];
            }
            return $count;
        }

    }
}

<?php

namespace App\Twig;

use App\Classe\Cart;
use App\Repository\CarrierRepository;
use App\Repository\CategoryRepository;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;

class AppExtensions extends AbstractExtension implements GlobalsInterface
{
    private $categoryRepository;
    private $cart;
    private $carrierRepository;

    public function __construct(
        CategoryRepository $categoryRepository,
        Cart               $cart,
        CarrierRepository  $carrierRepository
    )
    {
        $this->categoryRepository = $categoryRepository;
        $this->cart = $cart;
        $this->carrierRepository = $carrierRepository;
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('price', [$this, 'formatPrice'])
        ];
    }

    public function formatPrice($number): string
    {
        //Since we store decimal numbers as num*10^2
        $convertedNumber = $number / 100;
        return number_format($convertedNumber, '2', ',') . '€';
    }

    public function getGlobals(): array
    {
        return [
            'allCategories' => $this->categoryRepository->findAll(),
            'allCart' => $this->cart->getAllProductCount(),
            'allCarriers' => $this->carrierRepository->findAll(),

        ];
    }
}
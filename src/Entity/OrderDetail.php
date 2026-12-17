<?php

namespace App\Entity;

use App\Repository\OrderDetailRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderDetailRepository::class)]
class OrderDetail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'orderDetails')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Order $myOrder = null;

    #[ORM\Column(length: 255)]
    private ?string $productName = null;

    #[ORM\Column(length: 255)]
    private ?string $productIllustration = null;

    #[ORM\Column]
    private ?int $productQuantity = null;

    #[ORM\Column]
    private ?float $ProductPrice = null;

    #[ORM\Column]
    private ?float $ProductTva = null;

    public function __toString(): string
    {
        $quantity = $this->productQuantity ?? 0;
        $priceHt = $this->ProductPrice ?? 0;
        $tva = $this->ProductTva ?? 0;
        $priceTtc = $priceHt * (1 + $tva / 100);
        $totalTtc = $priceTtc * $quantity;

        return sprintf(
            '%s — Qty: %d | Unit: %s € HT / %s € TTC | VAT: %s%% | Total: %s € TTC',
            $this->productName ?? 'Order detail',
            $quantity,
            number_format($priceHt / 100, 2, ',', ' '),
            number_format($priceTtc / 100, 2, ',', ' '),
            rtrim(rtrim(number_format($tva, 2, '.', ''), '0'), '.'),
            number_format($totalTtc / 100, 2, ',', ' '),
        );
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMyOrder(): ?Order
    {
        return $this->myOrder;
    }

    public function setMyOrder(?Order $myOrder): static
    {
        $this->myOrder = $myOrder;

        return $this;
    }

    public function getProductPriceWtAsCents(): int
    {
        $coef = 1 + $this->getProductTva() / 100;
        return $this->getProductPrice() * $coef;
    }

    public function getProductTva(): ?float
    {
        return $this->ProductTva;
    }

    public function setProductTva(float $ProductTva): static
    {
        $this->ProductTva = $ProductTva;

        return $this;
    }

    public function getProductPrice(): ?float
    {
        return $this->ProductPrice;
    }

    public function setProductPrice(float $ProductPrice): static
    {
        $this->ProductPrice = $ProductPrice;

        return $this;
    }

    public function getProductName(): ?string
    {
        return $this->productName;
    }

    public function setProductName(string $productName): static
    {
        $this->productName = $productName;

        return $this;
    }

    public function getProductIllustration(): ?string
    {
        return $this->productIllustration;
    }

    public function setProductIllustration(string $productIllustration): static
    {
        $this->productIllustration = $productIllustration;

        return $this;
    }

    public function getProductQuantity(): ?int
    {
        return $this->productQuantity;
    }

    public function setProductQuantity(int $productQuantity): static
    {
        $this->productQuantity = $productQuantity;

        return $this;
    }
}

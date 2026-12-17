<?php

namespace App\Form;

use App\Entity\Adresse;
use App\Entity\Carrier;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DeliveryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('delivery', EntityType::class, [
                'class' => Adresse::class,
                'label' => 'Select an address for delivery',
                'expanded' => true,
                'choices' => $options['user']->getAdresses()
            ])
            ->add('carrier', EntityType::class, [
                'class' => Carrier::class,
                'choices' => $options['allCarriers'],
                'label' => 'Select a shipping company',
                'expanded' => true,
                'label_html' => true,
                // Prices are stored in cents. Expose them only for updating the
                // checkout display; the controller still reads the Carrier entity.
                'choice_attr' => static fn (Carrier $carrier): array => [
                    'data-shipping-price' => (string) $carrier->getPrice(),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'user' => null,
            'allCarriers' => null
        ]);
    }
}

<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

class PasswordUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('password', PasswordType::class,[
                'mapped' => false,
                'constraints' => [
                    new UserPassword([
                        'message' => 'The password you entered is incorrect'
                    ])
                ]
            ])
            ->add('newPassword', RepeatedType::class,[
                'mapped' => false,
                'type' => PasswordType::class,
                'first_options' => [
                    'label' => 'New Password',
                    'hash_property_path' => 'password'
                    ],
                'second_options' => ['label' => 'Confirm New Password']
            ])
            ->add('Update_password', SubmitType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}

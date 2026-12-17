<?php

namespace App\Form;

use App\Entity\User;
use App\Validator\ValidOTPCode;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\NotBlank;

class PasswordUserType extends AbstractType
{

    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /* @var $user User */
        $user = $options['data'];
        $builder
            ->add('currentPassword', PasswordType::class, [
                'constraints' => [
                    // skips password check if a user has null pwd (Single sign-on)
                    new Assert\When(
                        expression: 'userPassword !== null',
                        constraints: [new UserPassword(
                            message: 'Please enter the current password.')],
                        values: ['userPassword' => $user->getPassword()],
                    )],
                'mapped' => false,
                'always_empty' => false,
                'attr' => [
                    'label' => 'Current Password'
                ]
            ])
            ->add('newPassword', RepeatedType::class, [
                'mapped' => false,
                'type' => PasswordType::class,
                'constraints' => [new Assert\NotBlank(),],
                'first_options' =>
                    ['label' => 'Password', 'always_empty' => false,],
                'second_options' =>
                    ['label' => 'Repeat Password', 'always_empty' => false,],
            ])
            ->add('authCode', NumberType::class,
                ['label' => 'Authentication code:',
                    'mapped' => false,
                    'required' => false,
                    'constraints' => [
                        new NotBlank(groups: ['auth_code']),
                        new ValidOTPCode(groups: ['auth_code'])
                    ],
                    'attr' => [
                        'placeholder' => 'Press Generate to receive a 1 time code',
                    ],
                ])
            ->add('Generate', SubmitType::class, [
                'validation_groups' => ['Default']
            ])
            ->add('Validate', SubmitType::class, [
                'validation_groups' => ['Default', 'auth_code'],
                'attr' => ['class' => 'btn-success']])
            ->add('Save', SubmitType::class, [
                'validation_groups' => ['Default', 'auth_code']
            ]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'emailProvider' => null
        ]);
    }
}
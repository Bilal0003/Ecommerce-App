<?php

namespace App\Form;

use App\Entity\User;
use App\Validator\ValidOTPCode;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

class UpdateProfileType extends AbstractType
{

    public function __construct(private Security $security)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /* @var $user User */
        $user = $this->security->getUser();
        $builder
            ->add('email', EmailType::class, [
                'data' => $user->getEmail(),
                'mapped' => false,
                'constraints' => [new NotBlank(), new Email()]])
            ->add('firstname', TextType::class, [
                'constraints' => [new NotBlank()]])
            ->add('lastname', TextType::class, [
                'constraints' => [new NotBlank(),]])
            ->add('authCode', TextType::class, [
                'constraints' => [new ValidOTPCode()],
                'attr' => ['placeholder' => 'XXXXXX'],
                'mapped' => false,
                'label' => 'Authentication code',
            ])
            ->add('Generate', SubmitType::class)
            ->add('Update', SubmitType::class, ['label' => 'Save profile',])
            ->add('Unlink_google', ButtonType::class)
            ->add('Unlink_microsoft', ButtonType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class
        ]);
    }
}

<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\PasswordUserType;
use App\Form\RegisterUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AccountController extends AbstractController
{
    #[Route('/account', name: 'app_account')]
    public function index(): Response
    {
        return $this->render('account/index.html.twig');
    }

    #[Route('/account/reset-password', name: 'app_account_reset_pwd')]
    public function resetPassword(Request $request, EntityManagerInterface $emi, UserPasswordHasherInterface $passwordHasher): Response
    {
        // get the logged user instance
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(PasswordUserType::class, $user);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()){
            $newPwd = $form->get('newPassword')->getData();
            $hashedNewPwd = $passwordHasher->hashPassword($user,$newPwd);

            $user->setPassword($hashedNewPwd);
            $emi->flush();

            $this->addFlash(
                'success',
                'Password updated successfully.'
            );

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/password.html.twig',[
            'passwordForm' => $form->createView()
        ]);
    }
}

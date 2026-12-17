<?php

namespace App\Controller;

use App\Controller\Admin\MailerController;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

final class LoginController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function index(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_account');
        }

        $error = $authenticationUtils->getLastAuthenticationError();

        $lastUserName = $authenticationUtils->getLastUsername();

        return $this->render('login/index.html.twig', [
            'lastUserName' => $lastUserName,
            'error' => $error
        ]);
    }

    #[Route("/login/check", name: 'login_check')]
    public function check(): void
    {

    }

    #[Route("/forgot-password", name: 'app_forgotPwd')]
    public function forgotPwd(Request                   $request,
                              LoginLinkHandlerInterface $handler,
                              UserRepository            $userRepository,
                              MailerController          $mailer)
    {
        if ($this->getUser() instanceof User) {
            return $this->redirectToRoute('app_account');
        }
        // in order to use the same url. we check if form is submit
        if ($request->isMethod('post')) {
            //dd($request->request->get('email'));
            $email = $request->request->get('email');
            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user) {

                $loginLinkDetails = $handler->createLoginLink($user);
                $loginLink = $loginLinkDetails->getUrl();

                $mailer->sendLoginLink($loginLink, $user);
            }

            $this->addFlash('success',
                "If an account with that email exists, a login link will be sent to it");

            return $this->redirectToRoute('app_login');
        }

        return $this->render('forgot_password/index.html.twig');

    }

    #[Route('/logout', name: 'app_logout', methods: ["GET"])]
    public function logoutUser(Security $security): Response
    {
        $response = $security->logout();
        return $response;
    }
}

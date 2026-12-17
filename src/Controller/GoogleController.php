<?php

namespace App\Controller;

use App\Entity\User;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GoogleController extends AbstractController
{

    #[Route("/connect/google", name: 'connect_google')]
    public function connectGoogle(ClientRegistry $clientRegistry): RedirectResponse
    {
        if ($this->getUser() instanceof User) {
            return $this->redirectToRoute('app_account');
        }

        return $clientRegistry->getClient('google')->redirect(
            ['openid', 'profile', 'email'], [
                'prompt' => 'select_account'
            ]
        );
    }

    #[Route("/connect/google/check", name: 'google_check')]
    public function checkGoogle(): Response
    {
        return $this->redirectToRoute('app_account');
    }

}
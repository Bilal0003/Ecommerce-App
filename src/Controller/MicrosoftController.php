<?php

namespace App\Controller;

use App\Entity\User;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

class MicrosoftController extends AbstractController
{

    #[Route("/connect/microsoft", name: 'connect_microsoft')]
    public function connectMicrosoft(ClientRegistry $clientRegistry): RedirectResponse
    {
        if ($this->getUser() instanceof User) {
            return $this->redirectToRoute('app_account');
        }
        
        return $clientRegistry->getClient('azure')
            ->redirect(['openid', 'profile', 'email'], [
                'prompt' => 'select_account',
            ]);
    }

    #[Route("/connect/microsoft/check", name: 'microsoft_check')]
    public function checkMicrosoft(): RedirectResponse
    {
        return $this->redirectToRoute('app_account');
    }
}
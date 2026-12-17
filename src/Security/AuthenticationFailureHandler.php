<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authentication\DefaultAuthenticationFailureHandler;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

class AuthenticationFailureHandler extends DefaultAuthenticationFailureHandler
{

    /**
     * @inheritDoc
     */
    public function onAuthenticationFailure(
        Request                 $request,
        AuthenticationException $exception,
    ): Response
    {
        // catch only nonactive user exception
        if ($exception instanceof CustomUserMessageAccountStatusException) {

            $request->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

            return new RedirectResponse(
                $this->httpUtils->generateUri($request, 'app_register_activateaccount'));
        }

        return parent::onAuthenticationFailure($request, $exception);

    }
}
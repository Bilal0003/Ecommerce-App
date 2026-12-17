<?php

namespace App\Security;

use App\Entity\UserToken;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Model\Email\TwoFactorInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\EmailCodeEvents;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorCodeEvent;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorProviderInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @method bool needsPreparation()
 */
class OtpCustomProvider implements TwoFactorProviderInterface
{

    public function __construct(
        private readonly OtpCustomCodeGenerator         $codeGenerator,
        private readonly EventDispatcherInterface       $eventDispatcher,
        private readonly EntityManagerInterface         $emi,
        private readonly TwoFactorFormRendererInterface $formRenderer,
    )
    {
    }

    /**
     * @inheritDoc
     */
    public function beginAuthentication(AuthenticationContextInterface $context): bool
    {
        // Check if user can do email authentication
        $user = $context->getUser();

        return $user instanceof TwoFactorInterface && $user->isEmailAuthEnabled();
    }

    /**
     * @inheritDoc
     */
    public function prepareAuthentication(object $user): void
    {
        if (!$user instanceof TwoFactorInterface) {
            return;
        }

        $this->codeGenerator->generateAndSend($user);

        //TODO: replace $user->getEmailAuthCode() by value of user_token object
        $event = new TwoFactorCodeEvent($user, $user->getEmailAuthRecipient() ?? '');
        $this->eventDispatcher->dispatch($event, EmailCodeEvents::SENT);
    }

    /**
     * @inheritDoc
     */
    public function validateAuthenticationCode(object $user, string $authenticationCode): bool
    {
        $authenticationCode = str_replace(' ', '', $authenticationCode);
        $hashedAuthCode = hash('sha256', $authenticationCode);
        $userToken = $this->emi
            ->getRepository(UserToken::class)
            ->findOneBy(['token_hash' => $hashedAuthCode]);

        if (null === $userToken) {
            return false;
        }

        $event = new TwoFactorCodeEvent($user, $authenticationCode);
        $this->eventDispatcher->dispatch($event, EmailCodeEvents::CHECK);


        $isValid = $userToken->isValid();
        $this->eventDispatcher->dispatch($event,
            $isValid ? EmailCodeEvents::VALID : EmailCodeEvents::INVALID);

        return $isValid;
    }

    /**
     * @inheritDoc
     */
    public function getFormRenderer(): TwoFactorFormRendererInterface
    {
        return $this->formRenderer;
    }

    public function __call(string $name, array $arguments)
    {
        // TODO: Implement @method bool needsPreparation()
    }


}
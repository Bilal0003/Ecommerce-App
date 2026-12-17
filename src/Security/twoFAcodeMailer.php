<?php

namespace App\Security;

use App\Controller\Admin\MailerController;
use Scheb\TwoFactorBundle\Mailer\AuthCodeMailerInterface;
use Scheb\TwoFactorBundle\Model\Email\TwoFactorInterface;

class twoFAcodeMailer implements AuthCodeMailerInterface
{
    public function __construct(
        private readonly MailerController $mailerController)
    {
    }

    /**
     * @inheritDoc
     */
    public function sendAuthCode(TwoFactorInterface $user): void
    {
    }

    public function sendCode(TwoFactorInterface $user, int $code): void
    {
        $this->mailerController->send2FA($code, $user);
    }


}


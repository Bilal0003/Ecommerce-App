<?php


namespace App\Security;

use App\Entity\UserToken;
use Scheb\TwoFactorBundle\Model\Email\TwoFactorInterface;
use Scheb\TwoFactorBundle\Model\PersisterInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Email\Generator\CodeGeneratorInterface;
use function random_int;

class OtpCustomCodeGenerator implements CodeGeneratorInterface
{
    public function __construct(
        private readonly int                $digits,
        private readonly PersisterInterface $persister,
        private readonly twoFAcodeMailer    $mailer,
    )
    {

    }

    /**
     * @inheritDoc
     */
    public function generateAndSend(TwoFactorInterface $user): void
    {
        $min = 10 ** ($this->digits - 1);
        $max = 10 ** $this->digits - 1;
        $code = $this->generateCode($min, $max);
        $codeAsToken = (new UserToken())
            ->setUser($user)
            ->setExpiresAt(new \DateTimeImmutable('+10 minutes'))
            ->setAttempts(3)
            ->setType('2fa_email')
            ->setTokenHash(hash('sha256', $code));
        $this->persister->persist($codeAsToken);
        $this->mailer->sendCode($user, $code);
    }

    protected function generateCode(int $min, int $max): int
    {
        return random_int($min, $max);
    }
}
<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Security\PasswordChangeCode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class PasswordChangeCodeTest extends TestCase
{
    private Session $session;
    private User $user;
    private PasswordChangeCode $codes;
    private string $code;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $this->user = (new User())->setEmail('jane@example.com');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->willReturnCallback(function (Email $email): void {
            self::assertSame('jane@example.com', $email->getTo()[0]->getAddress());
            preg_match('/\b([0-9]{6})\b/', $email->getTextBody(), $matches);
            $this->code = $matches[1];
        });
        $this->codes = new PasswordChangeCode($mailer);
        $this->codes->send($this->session, $this->user);
    }

    public function testLiveCheckDoesNotConsumeButSuccessfulSaveDoes(): void
    {
        self::assertGreaterThan(0, $this->codes->verify($this->session, $this->user, $this->code));
        self::assertGreaterThan(0, $this->codes->verify($this->session, $this->user, $this->code));
        $this->codes->consume($this->session);
        $this->expectException(\DomainException::class);
        $this->codes->verify($this->session, $this->user, $this->code);
    }

    public function testCodeCannotBeUsedForAnotherAccount(): void
    {
        $this->expectException(\DomainException::class);
        $this->codes->verify($this->session, (new User())->setEmail('other@example.com'), $this->code);
    }

    public function testExpiredCodeIsRejected(): void
    {
        $challenge = $this->session->get('password_change_code');
        $challenge['expiresAt'] = time() - 1;
        $this->session->set('password_change_code', $challenge);
        $this->expectExceptionMessage('Generate a new code. Your code is missing or has expired.');
        $this->codes->verify($this->session, $this->user, $this->code);
    }

    public function testFiveWrongAttemptsLockEvenTheCorrectCode(): void
    {
        $wrong = $this->code === '000000' ? '000001' : '000000';
        for ($i = 0; $i < 5; ++$i) {
            try {
                $this->codes->verify($this->session, $this->user, $wrong);
                self::fail('Incorrect code accepted.');
            } catch (\DomainException) {
            }
        }
        $this->expectExceptionMessage('Too many attempts. Please try again in 15 minutes.');
        $this->codes->verify($this->session, $this->user, $this->code);
    }

    public function testResendingIsThrottled(): void
    {
        $this->expectExceptionMessage('Please wait a minute before requesting another code.');
        $this->codes->send($this->session, $this->user);
    }

    public function testLeadingZeroesArePreserved(): void
    {
        $challenge = $this->session->get('password_change_code');
        $challenge['hash'] = password_hash('012345', PASSWORD_DEFAULT);
        $this->session->set('password_change_code', $challenge);
        self::assertGreaterThan(0, $this->codes->verify($this->session, $this->user, '012345'));
    }
}

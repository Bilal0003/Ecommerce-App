<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class MailerController extends AbstractController
{
    public function __construct(private readonly MailerInterface $mailer)
    {
    }

    public function sendLoginLink(string $loginLink, User $user): void
    {
        $email = (new Email())->from('noreply@laboutique.fr')
            ->to($user->getEmail())
            ->subject('Your 1 time login link')
            ->html("
            <p>Your 1 time login link code is: <br></p>
            <a href='$loginLink'>Sign up</a>
            ");

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {

        }
    }

    public function send2FA($authCode, User $user): void
    {
        $email = (new Email())->from('noreply@laboutique.fr')
            ->to($user->getEmail())
            ->subject('Your 2fa Code')
            ->html("
            <p>Your 2fa code is: <br></p>
            <strong>$authCode</strong>
            ");

//        try {
        $this->mailer->send($email);
//        } catch (TransportExceptionInterface $e) {
//
//        }
    }

    public function sendInvoice($userEmail, $orderId, $invoiceFilePath): void
    {
        $email = (new Email())->from('noreply@laboutique.fr')
            ->to($userEmail)
            ->subject(sprintf('Invoice for order n: %s', $orderId))
            ->html("
            <Strong>Thank you for your purchase.</Strong>
            ")
            ->attachFromPath(
                $invoiceFilePath,
                basename($invoiceFilePath),
                'application/pdf'
            );

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException(
                sprintf('Failed to send invoice for order n%s,
                 please check your email later or contact support.',
                    $orderId)
            );
        }

    }

    public function sendActivateAccEmail($userEmail, $firstname, $token): void
    {
        $email = (new TemplatedEmail())->from('noreply@laboutique.fr')
            ->to($userEmail)
            ->subject(sprintf('Welcome %s, activate your account now', $firstname))
            ->htmlTemplate('emails/activateEmail.html.twig')
            ->context(['validationToken' => $token]);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {

        }

    }
}
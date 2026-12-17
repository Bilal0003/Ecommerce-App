<?php

namespace App\Controller;

use App\Controller\Admin\MailerController;
use App\Dto\SignUpDto;
use App\Entity\User;
use App\Entity\UserToken;
use App\Form\RegisterUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\UuidV4;

final class RegisterController extends AbstractController
{

    public function __construct(
        private EntityManagerInterface      $emi,
        private UserPasswordHasherInterface $hasher,
        private MailerController            $mailerController,
        private RequestStack                $requestStack)
    {
    }

    #[Route('/register', name: 'app_register')]
    public function index(
        Request               $request,
        ObjectMapperInterface $mapper,
    ): Response
    {
        $signUpDto = new SignUpDto();
        $form = $this->createForm(RegisterUserType::class, $signUpDto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = new User();
            $mapper->map($signUpDto, $user);

            $hashedPwd = $this->hasher->hashPassword($user, $signUpDto->getPassword());
            $user
                ->setIsActive(false)
                ->setPassword($hashedPwd);
            $this->emi->persist($user);
            $token = $this->createActivationToken($user);

            $this->addFlash('success', 'Account created.');
            $this->mailerController->sendActivateAccEmail(
                $signUpDto->getEmail(),
                $signUpDto->getFirstname(),
                $token
            );

            $this->emi->flush();
            return $this->redirectToRoute('app_register_activateaccount');
        }
        return $this->render('register/index.html.twig', [
            'registerForm' => $form->createView()
        ]);
    }

    private function createActivationToken(User $user): string
    {
        $token = new UuidV4();
        $activationToken = (new UserToken())
            ->setType('activation')
            ->setTokenHash(hash('sha256', $token))
            ->setExpiresAt(new \DateTimeImmutable('+2 hours'))
            ->setUser($user);

        $this->emi->persist($activationToken);
        return $token->toString();
    }

    #[Route("/register/verify/{token}", name: 'app_register_verify')]
    public function verify($token): Response
    {
        $hashedToken = hash('sha256', $token);
        $userToken = $this->emi
            ->getRepository(UserToken::class)
            ->findOneBy(['token_hash' => $hashedToken]);

        if (!$userToken?->isValid()) {
            throw $this->createNotFoundException('Token not found or expired.');
        }
        /* @var $userToken UserToken */

        $user = $userToken->getUser();
        $user->setIsActive(true);
        $userToken->setUsedAt(new \DateTimeImmutable('now'));
        $this->emi->flush();
        $this->addFlash('success', 'Account verified! Please login.');

        return $this->redirectToRoute('app_login');

    }

    #[Route('/register/activate-account', name: 'app_register_activateaccount')]
    public function activateAccount(): Response
    {
        return $this->render('register/activate.html.twig');
    }
}

<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\UserIdentity;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class GoogleAuthenticator extends OAuth2Authenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private RouterInterface             $router,
        private EntityManagerInterface      $entityManager,
        private ClientRegistry              $clientRegistry,
        private UserPasswordHasherInterface $passwordHasher,
    )
    {

    }

    /**
     * @inheritDoc
     */
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new RedirectResponse($this->router->generate('connect_google'),
            Response::HTTP_TEMPORARY_REDIRECT);
    }

    /**
     * @inheritDoc
     */
    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'google_check';
    }

    /**
     * @inheritDoc
     */
    public function authenticate(Request $request): Passport
    {
        $tempUser = null;
        $client = $this->clientRegistry->getClient('google');
        $accessToken = $this->fetchAccessToken($client);
        $googleUser = $client->fetchUserFromToken($accessToken);
        $googleData = $googleUser->toArray();
        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();
        [$firstname, $lastname] = array_pad(explode(' ', trim($googleData['name']), 2), 2, '');

        //$user = $this->entityManager->getRepository(User::class)->findOneBy(['googleId' => $googleId]);
        $user = $this->entityManager->getRepository(UserIdentity::class)
            ->findOneBy(['subject' => $googleId])
            ?->getUser();

        if (!$user) {
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            $userIdentity = (new UserIdentity())->setSubject($googleId)
                ->setProvider('google')
                ->setTenantId(null);

            if (!$user) {
                $user = new User();
                $user->setFirstname($firstname ?? 'Unknown')
                    ->setLastname($lastname ?? 'Unknown')
                    ->setRoles(['ROLE_USER'])
                    ->setEmail($email)
                    ->setIsActive(true);
            }
            $userIdentity->setUser($user);

            $this->entityManager->persist($user);
            $this->entityManager->persist($userIdentity);
            $this->entityManager->flush();

        }

        return new SelfValidatingPassport(
            new UserBadge($email, function () use ($user) {
                return $user;
            })
        );
    }

    /**
     * @inheritDoc
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $targetUrl = $this->router->generate('app_account');

        return new RedirectResponse($targetUrl);
    }

    /**
     * @inheritDoc
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $message = strtr($exception->getMessageKey(), $exception->getMessageData());

        return new Response($message, Response::HTTP_FORBIDDEN);
    }
}
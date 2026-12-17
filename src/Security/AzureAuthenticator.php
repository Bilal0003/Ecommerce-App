<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\UserIdentity;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Random\RandomException;
use Symfony\Bundle\SecurityBundle\Security;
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
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;

class AzureAuthenticator extends OAuth2Authenticator implements AuthenticationEntryPointInterface
{

    public function __construct(
        private ClientRegistry              $clientRegistry,
        private RouterInterface             $router,
        private EntityManagerInterface      $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private Security                    $security
    )
    {
    }

    public function __toString(): string
    {
        return 'OutlookAuthenticator';
    }

    public function start(Request $request, ?AuthenticationException $authException = null): RedirectResponse
    {
        return new RedirectResponse(
            $this->router->generate('connect_microsoft'),
            Response::HTTP_TEMPORARY_REDIRECT
        );
    }

    /**
     * @inheritDoc
     */
    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'microsoft_check';
    }

    /**
     * @throws RandomException
     */
    public function authenticate(Request $request): Passport
    {
        // prepare all the claims
        $client = $this->clientRegistry->getClient('azure');
        $accessToken = $this->fetchAccessToken($client);

        /** @var $azureUser AzureResourceOwner * */
        $azureUser = $client->fetchUserFromToken($accessToken);

        $azureData = $azureUser->toArray();
        $azureTenantId = $azureUser->getTenantId();

        $email = $azureUser->getEmail();
        [$firstname, $lastname] = explode(' ', $azureData['name'], 2);
        // check if user is already an azure oauth linked user
        $user = $this->entityManager->getRepository(UserIdentity::class)
            ->findOneBy(['tenant_id' => $azureTenantId])
            ?->getUser();

        if (!$user) {
            // check if a user with same email exists already and link it
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            // then create a UserIdentity object
            $userIdentity = (new UserIdentity())
                ->setTenantId($azureTenantId)
                ->setProvider('azure')
                ->setSubject($azureData['sub']);

            if (!$user) {
                $user = new User();
//                $password = bin2hex(random_bytes(32));
//                $hashedPwd = $this->passwordHasher->hashPassword($user, $password);
                $user->setEmail($email)
                    ->setRoles(['ROLE_USER'])
                    ->setFirstname($firstname ?? 'Unknown')
                    ->setLastname($lastname ?? 'Unknown')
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
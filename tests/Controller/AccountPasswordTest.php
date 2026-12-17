<?php

namespace App\Tests\Controller;

use App\Controller\AccountController;
use App\Entity\User;
use App\Security\PasswordChangeCode;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validation;
use Twig\Environment;

class AccountPasswordTest extends TestCase
{
    #[DataProvider('submissions')]
    public function testServerRequiresCodeEvenWhenJavascriptIsBypassed(string $code, bool $accepted, bool $checked): void
    {
        $user = (new User())->setEmail('jane@example.com');
        $request = Request::create('/account/reset-password', 'POST', ['password_user' => [
            'newPassword' => ['first' => 'new-secret', 'second' => 'new-secret'],
            'authCode' => $code,
        ]]);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $codes = $this->createMock(PasswordChangeCode::class);
        $verification = $codes->expects($checked ? self::once() : self::never())->method('verify');
        if ($accepted) {
            $verification->with($request->getSession(), $user, $code)->willReturn(600);
        } elseif ($checked) {
            $verification->willThrowException(new \DomainException('Incorrect code.'));
        }
        $codes->expects($accepted ? self::once() : self::never())->method('consume');
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects($accepted ? self::once() : self::never())->method('hashPassword')->willReturn('hashed-password');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($accepted ? self::once() : self::never())->method('flush');
        $container = $this->container($user, $request);
        $container->set('form.factory', Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory());
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('password form');
        $container->set('twig', $twig);
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/account');
        $container->set('router', $router);
        $controller = new AccountController($entityManager);
        $controller->setContainer($container);

        $response = $controller->resetPassword($request, $hasher, $codes);

        self::assertSame($accepted ? 'hashed-password' : null, $user->getPassword());
        self::assertSame($accepted, $response->isRedirect('/account'));
    }

    public static function submissions(): iterable
    {
        yield 'missing' => ['', false, false];
        yield 'incomplete' => ['123', false, false];
        yield 'wrong' => ['999999', false, true];
        yield 'valid with leading zero' => ['012345', true, true];
    }

    public function testCodeEndpointRejectsInvalidCsrfBeforeSendingEmail(): void
    {
        $request = Request::create('/account/reset-password/code/send', 'POST', ['_token' => 'bad-token']);
        $container = $this->container((new User())->setEmail('jane@example.com'), $request);
        $csrf = $this->createStub(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(false);
        $container->set('security.csrf.token_manager', $csrf);
        $codes = $this->createMock(PasswordChangeCode::class);
        $codes->expects(self::never())->method('send');
        $codes->expects(self::never())->method('verify');
        $controller = new AccountController($this->createStub(EntityManagerInterface::class));
        $controller->setContainer($container);

        self::assertSame(403, $controller->passwordCode($request, 'send', $codes)->getStatusCode());
    }

    private function container(User $user, Request $request): Container
    {
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken($user, 'main'));
        $stack = new RequestStack();
        $stack->push($request);
        $container = new Container();
        $container->set('security.token_storage', $tokens);
        $container->set('request_stack', $stack);
        return $container;
    }
}

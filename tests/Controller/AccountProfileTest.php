<?php

namespace App\Tests\Controller;

use App\Controller\AccountController;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class AccountProfileTest extends TestCase
{
    #[DataProvider('profileSubmissions')]
    public function testOnlyChangedProfilesAreSavedAndAnnounced(array $changes, bool $changed): void
    {
        $user = (new User())
            ->setFirstname('Jane')
            ->setLastname('Doe')
            ->setEmail('jane@example.com');
        $request = Request::create('/account/profile', 'POST', [
            'update_profile' => array_replace([
                'firstname' => 'Jane',
                'lastname' => 'Doe',
                'email' => 'jane@example.com',
                'Update' => '',
            ], $changes),
        ]);
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main'));

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($changed ? self::once() : self::never())->method('flush');
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->expects(self::once())->method('generate')
            ->with('app_edit_profile', [], UrlGeneratorInterface::ABSOLUTE_PATH)
            ->willReturn('/account/profile');

        $container = new Container();
        $container->set('security.token_storage', $tokenStorage);
        $container->set('request_stack', $requestStack);
        $container->set('router', $router);
        $container->set('form.factory', Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->getFormFactory());
        $controller = new AccountController($entityManager);
        $controller->setContainer($container);

        $response = $controller->profileOverview($request);

        self::assertTrue($response->isRedirect('/account/profile'));
        self::assertSame($changed ? ['Changes saved.'] : [], $session->getFlashBag()->get('success'));
        self::assertSame(trim($changes['firstname'] ?? 'Jane'), $user->getFirstname());
        self::assertSame(trim($changes['lastname'] ?? 'Doe'), $user->getLastname());
        self::assertSame(trim($changes['email'] ?? 'jane@example.com'), $user->getEmail());
    }

    public static function profileSubmissions(): iterable
    {
        yield 'unchanged' => [[], false];
        yield 'trimmed to initial values' => [['firstname' => ' Jane ', 'email' => ' jane@example.com '], false];
        yield 'first name changed' => [['firstname' => 'Janet'], true];
        yield 'last name changed' => [['lastname' => 'Smith'], true];
        yield 'email changed' => [['email' => 'janet@example.com'], true];
    }
}

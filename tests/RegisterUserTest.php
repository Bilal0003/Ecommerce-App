<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RegisterUserTest extends WebTestCase
{
    public function testSomething(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register');

        $client->submitForm('Submit',[
            'register_user[email]' => 'jane@email.fr',
            'register_user[password][first]' => '1234',
            'register_user[password][second]' => '1234',
            'register_user[firstname]' => 'Jane',
            'register_user[lastname]' => 'Doe'
        ]);

        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertSelectorTextContains(
            '.alert-success',
            'Account created.'
        );
    }
}

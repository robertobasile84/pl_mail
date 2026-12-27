<?php

declare(strict_types=1);

namespace App\Tests\Controller\Settings;

use App\Entity\User\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** 1Password skips a settings page without credentials, and never one that has them. */
final class PasswordManagerSkipsPageTest extends WebTestCase
{
    public function testOnlyThePageWithoutCredentialsIsSkipped(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        $em         = static::getContainer()->get(EntityManagerInterface::class);
        $connection = static::getContainer()->get(Connection::class);

        $connection->beginTransaction();

        try {
            $user            = new User();
            $user->email     = 'password-manager@plmail.test';
            $user->nameFirst = 'Password';
            $user->nameLast  = 'Manager';
            $user->roles     = ['ROLE_USER'];
            $user->password  = 'x';

            $em->persist($user);
            $em->flush();

            $client->loginUser($user);

            $reading = $client->request('GET', '/settings/reading');
            self::assertResponseIsSuccessful();
            self::assertCount(1, $reading->filter('body[data-1p-ignore]'));
            self::assertCount(0, $reading->filter('input[type="password"]:not([data-keyring-unlock-secret])'));

            $security = $client->request('GET', '/settings/security');
            self::assertResponseIsSuccessful();
            self::assertCount(0, $security->filter('body[data-1p-ignore]'));
        } finally {
            $connection->rollBack();
        }
    }
}

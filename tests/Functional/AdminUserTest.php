<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Comptes dans l'admin, avec une vraie base (SQLite, var/test.db).
 */
class AdminUserTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $em = $this->em();
        // garde-fou : cette classe vide la base
        self::assertStringEndsWith('/var/test.db', (string) ($em->getConnection()->getParams()['path'] ?? ''));
        $schema = new SchemaTool($em);
        $schema->dropDatabase();
        $schema->createSchema($em->getMetadataFactory()->getAllMetadata());

        foreach (['patron' => 'ROLE_ADMIN', 'visiteur' => 'ROLE_USER'] as $name => $role) {
            $user = new User()->setUsername($name)->setRoles($role);
            $em->persist($user->setPassword($this->hasher()->hashPassword($user, 'ancien-'.$name)));
        }
        $em->flush();
        $this->client->loginUser($this->user('patron'));
    }

    public function testRenameWithoutPasswordKeepsIt(): void
    {
        $this->edit('visiteur', ['User[username]' => 'renomme']);

        self::assertResponseRedirects();
        self::assertTrue($this->hasher()->isPasswordValid($this->user('renomme'), 'ancien-visiteur'));
        self::assertSame(['ROLE_USER'], $this->user('renomme')->getRoles());
    }

    public function testAdminChangesOwnPasswordAndStaysLoggedIn(): void
    {
        $this->edit('patron', ['User[plainPassword][first]' => 'nouveau-mdp', 'User[plainPassword][second]' => 'nouveau-mdp']);

        self::assertResponseRedirects();
        self::assertTrue($this->hasher()->isPasswordValid($this->user('patron'), 'nouveau-mdp'));
        self::assertSame(['ROLE_ADMIN'], $this->user('patron')->getRoles());

        $this->client->request('GET', '/admin/user');
        self::assertResponseIsSuccessful();
    }

    public function testMistypedOrShortPasswordIsRefused(): void
    {
        foreach ([['nouveau-mdp', 'nouveau-mpd'], ['court', 'court']] as [$first, $second]) {
            $this->edit('visiteur', ['User[plainPassword][first]' => $first, 'User[plainPassword][second]' => $second]);

            self::assertResponseStatusCodeSame(422);
            self::assertTrue($this->hasher()->isPasswordValid($this->user('visiteur'), 'ancien-visiteur'));
        }
    }

    public function testAdminCreatesAnotherAdmin(): void
    {
        $crawler = $this->client->request('GET', '/admin/user/new');
        $this->client->submit($crawler->filter('form.ea-new-form')->form([
            'User[username]' => 'associe',
            'User[role]' => 'ROLE_ADMIN',
            'User[plainPassword][first]' => 'mot-de-passe',
            'User[plainPassword][second]' => 'mot-de-passe',
        ]));

        self::assertResponseRedirects();
        self::assertSame(['ROLE_ADMIN'], $this->user('associe')->getRoles());
        self::assertTrue($this->hasher()->isPasswordValid($this->user('associe'), 'mot-de-passe'));
    }

    /**
     * @param array<string, string> $values
     */
    private function edit(string $username, array $values): void
    {
        $crawler = $this->client->request('GET', '/admin/user/'.$this->user($username)->getId().'/edit');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->filter('form.ea-edit-form')->form($values));
    }

    private function user(string $username): User
    {
        $this->em()->clear();

        return $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
    }

    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    private function hasher(): UserPasswordHasherInterface
    {
        return self::getContainer()->get(UserPasswordHasherInterface::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\User;
use App\Tests\ApiWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class UserTest extends ApiWebTestCase
{
    public function setUp(): void
    {
        parent::setUp();
    }

    public function testCreatedAtIsAddedOnPersist(): void
    {
        $user = $this->createTestUser('atest@user.com', $this->behatPassword);

        ApiWebTestCase::getService('doctrine')->getManager()->persist($user);
        ApiWebTestCase::getService('doctrine')->getManager()->flush();

        self::assertInstanceOf(\DateTime::class, $user->getCreatedAt());
    }

    public function testSettingRolesRetainsRoleUser(): void
    {
        $user = $this->createTestUser('atest@user.com', $this->behatPassword);
        $user->setRoles(['SOME_ROLE_HERE', 'SOME_OTHER_ROLE']);

        foreach (['ROLE_USER', 'SOME_ROLE_HERE', 'SOME_OTHER_ROLE'] as $role) {
            self::assertContains($role, $user->getRoles());
        }
    }

    #[DataProvider('userFullNameTestProvider')]
    public function testFullNameReturnsSomething($firstName, $lastName, $expected): void
    {
        $email = 'test@user.com';
        $user = new User($email);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);

        self::assertEquals($expected, $user->getFullName());
    }

    public static function userFullNameTestProvider(): array
    {
        return [
            'userWithNoName' => ['', '', 'test@user.com'],
            'userWithJustFirstName' => ['Jerrell', '', 'Jerrell'],
            'userWithJustLastName' => ['', 'Niner', 'Niner'],
            'userWithBothNames' => ['Karol', 'Gowey', 'Karol Gowey'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\AdminProvisioner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AdminProvisionerTest extends TestCase
{
    private AdminProvisioner $provisioner;

    protected function setUp(): void
    {
        $this->provisioner = new AdminProvisioner('mortadhaboufeden17@gmail.com');
    }

    public function testVerifiedPrimaryEmailReceivesAdminRole(): void
    {
        $user = (new User())
            ->setEmail('MORTADHABOUFEDEN17@GMAIL.COM')
            ->setRoles(['ROLE_USER'])
            ->setEmailVerifiedAt(new \DateTimeImmutable());

        self::assertTrue($this->provisioner->syncPrimaryRole($user));
        self::assertContains('ROLE_ADMIN', $user->getRoles());
        self::assertNotContains('ROLE_SUPER_ADMIN', $user->getRoles());
    }

    public function testUnverifiedPrimaryEmailDoesNotReceiveAdminRole(): void
    {
        $user = (new User())->setEmail('mortadhaboufeden17@gmail.com')->setRoles(['ROLE_USER']);

        self::assertFalse($this->provisioner->syncPrimaryRole($user));
        self::assertNotContains('ROLE_ADMIN', $user->getRoles());
    }

    public function testOtherAccountsLoseAllAdministrativeRoles(): void
    {
        $user = (new User())
            ->setEmail('other@example.com')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setEmailVerifiedAt(new \DateTimeImmutable());

        self::assertFalse($this->provisioner->syncPrimaryRole($user));
        self::assertNotContains('ROLE_ADMIN', $user->getRoles());
        self::assertNotContains('ROLE_SUPER_ADMIN', $user->getRoles());
    }

    public function testPrimaryAdministratorCannotBeChangedThroughAdminApi(): void
    {
        $user = (new User())->setEmail('mortadhaboufeden17@gmail.com');

        $this->expectException(AccessDeniedHttpException::class);
        $this->expectExceptionMessage('The primary administrator account is protected.');

        $this->provisioner->assertMutable($user);
    }
}

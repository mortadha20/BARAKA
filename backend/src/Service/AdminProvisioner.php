<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * The only place in the application that is allowed to grant administrative
 * privileges. Roles supplied by an HTTP client are never accepted here.
 */
final class AdminProvisioner
{
    public function __construct(
        #[Autowire('%env(PRIMARY_ADMIN_EMAIL)%')] private readonly string $primaryEmail,
    ) {
    }

    public function primaryEmail(): string
    {
        return strtolower(trim($this->primaryEmail));
    }

    public function isPrimaryEmail(string $email): bool
    {
        return hash_equals(
            strtolower(trim($this->primaryEmail)),
            strtolower(trim($email)),
        );
    }

    public function isPrimary(User $user): bool
    {
        return $this->isPrimaryEmail($user->getEmail());
    }

    /** Grant or revoke the primary ADMIN role strictly from a verified identity. */
    public function syncPrimaryRole(User $user): bool
    {
        $granted = false;
        $roles = $user->getRoles();

        if ($this->isPrimary($user) && $user->isEmailVerified()) {
            $roles[] = 'ROLE_ADMIN';
            $granted = true;
        }

        $roles = array_values(array_filter(
            array_unique($roles),
            static fn (string $role): bool => 'ROLE_ADMIN' !== $role || $granted,
        ));
        $roles = array_values(array_filter(
            $roles,
            static fn (string $role): bool => 'ROLE_SUPER_ADMIN' !== $role,
        ));
        $roles[] = 'ROLE_USER';
        $user->setRoles(array_values(array_unique($roles)));

        return $granted;
    }

    /** Prevent tampering with the exclusive administrator through admin APIs. */
    public function assertMutable(User $user): void
    {
        if ($this->isPrimary($user)) {
            throw new AccessDeniedHttpException('The primary administrator account is protected.');
        }
    }
}

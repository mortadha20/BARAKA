<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\DTO\RegisterRequest;
use App\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class PasswordPolicyTest extends TestCase
{
    public function testCommonPasswordIsRejected(): void
    {
        $request = new RegisterRequest();
        $request->firstName = 'Amel';
        $request->lastName = 'Benali';
        $request->email = 'amel@example.com';
        $request->password = 'Password123';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);
        $fields = array_map(static fn ($violation): string => $violation->getPropertyPath(), iterator_to_array($violations));

        self::assertContains('password', $fields);
    }

    public function testPasswordContainingEmailLocalPartIsRejected(): void
    {
        self::assertNotNull(PasswordPolicy::rejectionReason('MyMortadha2026!', 'mortadha@example.com'));
        self::assertNull(PasswordPolicy::rejectionReason('Tr7!kP9#mQ2x', 'mortadha@example.com'));
    }
}

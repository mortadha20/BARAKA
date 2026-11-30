<?php

declare(strict_types=1);

namespace App\Tests\DTO;

use App\DTO\MerchantRegisterRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class MerchantRegisterRequestTest extends TestCase
{
    public function testMerchantApplicationRequiresCityAndPhone(): void
    {
        $request = new MerchantRegisterRequest();
        $request->companyName = 'Maison BARAKA';
        $request->city = ' ';
        $request->phone = ' ';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);
        $invalidFields = array_map(static fn ($violation): string => $violation->getPropertyPath(), iterator_to_array($violations));

        self::assertContains('city', $invalidFields);
        self::assertContains('phone', $invalidFields);
    }
}

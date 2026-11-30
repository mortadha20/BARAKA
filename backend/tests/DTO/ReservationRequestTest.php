<?php

declare(strict_types=1);

namespace App\Tests\DTO;

use App\DTO\ReservationRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class ReservationRequestTest extends TestCase
{
    public function testReservationRequiresCustomerContactDetails(): void
    {
        $request = new ReservationRequest();
        $request->basketId = 1;
        $request->quantity = 1;
        $request->customerName = ' ';
        $request->customerCity = ' ';
        $request->customerPhone = ' ';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);
        $invalidFields = array_map(static fn ($violation): string => $violation->getPropertyPath(), iterator_to_array($violations));

        self::assertContains('customerName', $invalidFields);
        self::assertContains('customerCity', $invalidFields);
        self::assertContains('customerPhone', $invalidFields);
    }

    public function testOnlinePaymentMethodIsRejected(): void
    {
        $request = new ReservationRequest();
        $request->basketId = 1;
        $request->customerName = 'Lina Bouzid';
        $request->customerCity = 'Tunis';
        $request->customerPhone = '+216 55 555 555';
        $request->paymentMethod = 'SANDBOX_CARD';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);
        $invalidFields = array_map(static fn ($violation): string => $violation->getPropertyPath(), iterator_to_array($violations));

        self::assertContains('paymentMethod', $invalidFields);
    }
}

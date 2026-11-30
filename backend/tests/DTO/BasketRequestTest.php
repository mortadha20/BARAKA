<?php

declare(strict_types=1);

namespace App\Tests\DTO;

use App\DTO\BasketRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class BasketRequestTest extends TestCase
{
    public function testOfferPriceMustBeLowerThanRegularPrice(): void
    {
        $request = new BasketRequest();
        $request->title = 'Produit précis';
        $request->description = '2 articles clairement indiqués.';
        $request->originalPrice = 10000;
        $request->price = 10000;
        $request->quantityTotal = 1;
        $request->pickupStart = '2026-12-01T10:00:00+01:00';
        $request->pickupEnd = '2026-12-01T11:00:00+01:00';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);

        self::assertSame('price', $violations[0]->getPropertyPath());
    }

    public function testOfferRequiresItemDetails(): void
    {
        $request = new BasketRequest();
        $request->title = 'Produit précis';
        $request->description = ' ';
        $request->originalPrice = 10000;
        $request->price = 8000;
        $request->quantityTotal = 1;
        $request->pickupStart = '2026-12-01T10:00:00+01:00';
        $request->pickupEnd = '2026-12-01T11:00:00+01:00';

        $violations = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator()
            ->validate($request);

        self::assertSame('description', $violations[0]->getPropertyPath());
    }
}

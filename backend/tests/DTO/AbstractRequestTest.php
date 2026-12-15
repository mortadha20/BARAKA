<?php

declare(strict_types=1);

namespace App\Tests\DTO;

use App\DTO\BusinessRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class AbstractRequestTest extends TestCase
{
    public function testFromArrayRejectsInvalidTypedField(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Field "isActive" must be a boolean.');

        BusinessRequest::fromArray(['isActive' => 'true']);
    }

    public function testFromArrayConvertsIntegerToFloatForNullableFloatField(): void
    {
        $dto = BusinessRequest::fromArray(['latitude' => 36, 'longitude' => 10.18]);

        self::assertSame(36.0, $dto->latitude);
        self::assertSame(10.18, $dto->longitude);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\UploadService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class UploadServiceTest extends TestCase
{
    public function testAcceptsValidPlatformUploadPaths(): void
    {
        self::assertSame('/uploads/baskets/photo.webp', UploadService::assertSafeImagePath('/uploads/baskets/photo.webp'));
        self::assertNull(UploadService::assertSafeImagePath(null));
    }

    public function testRejectsQueryOrNonImageExtension(): void
    {
        $this->expectException(BadRequestHttpException::class);

        UploadService::assertSafeImagePath('/uploads/baskets/photo.svg');
    }
}

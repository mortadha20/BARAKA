<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\BasketRequest;
use App\Entity\Basket;
use App\Entity\Business;
use App\Service\BasketService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class BasketServiceTest extends TestCase
{
    public function testCreateBuildsReservableBasket(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($this->isInstanceOf(Basket::class));
        $entityManager->expects($this->once())->method('flush');

        $basket = (new BasketService($entityManager))->create(new Business(), $this->request());

        self::assertSame('Panier test', $basket->getTitle());
        self::assertSame(5000, $basket->getPrice());
        self::assertSame(6, $basket->getQuantityAvailable());
        self::assertCount(1, $basket->getSlots());
        self::assertTrue($basket->isActive());
    }

    public function testCreateRejectsPickupEndBeforeStart(): void
    {
        $request = $this->request();
        $request->pickupEnd = '+2 days 17:00';

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Pickup end must be after pickup start.');

        (new BasketService($this->createStub(EntityManagerInterface::class)))->create(new Business(), $request);
    }

    public function testCreateRejectsPickupSlotOutsideWindow(): void
    {
        $request = $this->request();
        $request->slots = [[
            'startsAt' => '+2 days 17:30',
            'endsAt' => '+2 days 18:30',
            'capacity' => 2,
        ]];

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Invalid pickup slot.');

        (new BasketService($this->createStub(EntityManagerInterface::class)))->create(new Business(), $request);
    }

    public function testCreateRejectsUntrustedImagePath(): void
    {
        $request = $this->request();
        $request->imagePath = '/images/local.jpg';

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Images must be uploaded through the platform.');

        (new BasketService($this->createStub(EntityManagerInterface::class)))->create(new Business(), $request);
    }

    private function request(): BasketRequest
    {
        $request = new BasketRequest();
        $request->title = 'Panier test';
        $request->description = 'Un panier de démonstration.';
        $request->originalPrice = 10000;
        $request->price = 5000;
        $request->quantityTotal = 6;
        $request->pickupStart = '+2 days 18:00';
        $request->pickupEnd = '+2 days 19:00';
        $request->imagePath = '/uploads/basket.jpg';
        $request->slots = [[
            'startsAt' => '+2 days 18:15',
            'endsAt' => '+2 days 18:45',
            'capacity' => 3,
        ]];

        return $request;
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\City;
use App\Entity\FoodCategory;
use App\Entity\Governorate;
use App\Entity\ImpactRecord;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CatalogController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/catalog/categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        $categories = $this->entityManager->getRepository(FoodCategory::class)->findBy([], ['position' => 'ASC']);

        return $this->apiJson($categories, 200, ['catalog:read']);
    }

    #[Route('/api/catalog/governorates', methods: ['GET'])]
    public function governorates(): JsonResponse
    {
        $governorates = $this->entityManager->getRepository(Governorate::class)->findBy([], ['name' => 'ASC']);

        return $this->apiJson($governorates, 200, ['catalog:read']);
    }

    #[Route('/api/catalog/cities', methods: ['GET'])]
    public function cities(): JsonResponse
    {
        $cities = $this->entityManager->getRepository(City::class)->findBy([], ['name' => 'ASC']);

        return $this->apiJson($cities, 200, ['catalog:read']);
    }

    #[Route('/api/impact', methods: ['GET'])]
    public function impact(): JsonResponse
    {
        $records = $this->entityManager->getRepository(ImpactRecord::class)->findBy([], ['recordedAt' => 'DESC'], 1);
        $record = $records[0] ?? null;

        if (null === $record) {
            return $this->apiJson([
                'mealsSaved' => 0,
                'activeBusinesses' => 0,
                'activeCustomers' => 0,
                'co2SavedKg' => 0,
                'isDemo' => true,
            ]);
        }

        return $this->apiJson([
            'mealsSaved' => $record->getMealsSaved(),
            'activeBusinesses' => $record->getActiveBusinesses(),
            'activeCustomers' => $record->getActiveCustomers(),
            'co2SavedKg' => $record->getCo2SavedKg(),
            'label' => $record->getLabel(),
            'recordedAt' => $record->getRecordedAt()->format('Y-m-d'),
            'isDemo' => true,
        ]);
    }
}

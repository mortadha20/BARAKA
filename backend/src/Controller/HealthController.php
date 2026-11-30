<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class HealthController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')] private readonly string $googleClientId,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        try {
            $this->entityManager->getConnection()->executeQuery('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'unavailable';
        }

        return $this->apiJson([
            'status' => 'ok',
            'database' => $database,
            'timestamp' => (new \DateTimeImmutable())->format(\DATE_ATOM),
        ]);
    }

    #[Route('/api/config', methods: ['GET'])]
    public function config(): JsonResponse
    {
        return $this->apiJson([
            'currency' => 'TND',
            'locales' => ['fr', 'en', 'ar'],
            'paymentMethods' => ['CASH_ON_PICKUP'],
            'sandbox' => false,
            'googleEnabled' => '' !== trim($this->googleClientId),
        ]);
    }
}

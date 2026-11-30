<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PaymentService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PaymentController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly PaymentService $paymentService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/payments/webhook/{gateway}', methods: ['POST'])]
    public function webhook(string $gateway, Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->headers->get('X-BARAKA-Signature', '');
        $payload = json_decode($rawBody, true);
        if (!\is_array($payload)) {
            return $this->apiJson(['error' => 'invalid_payload'], 400);
        }

        $payment = $this->paymentService->handleWebhook($gateway, $rawBody, $signature, $payload);

        return $this->apiJson([
            'received' => true,
            'payment' => $payment->getReference(),
            'status' => $payment->getStatus()->value,
        ]);
    }
}

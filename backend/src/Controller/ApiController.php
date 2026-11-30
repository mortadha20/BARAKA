<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Merchant;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class ApiController extends AbstractController
{
    public function __construct(
        protected readonly SerializerInterface $apiSerializer,
        protected readonly ValidatorInterface $validator,
    ) {
    }

    /** @param array<int, string> $groups */
    protected function apiJson(mixed $data, int $status = 200, array $groups = []): JsonResponse
    {
        if ([] === $groups) {
            return new JsonResponse($data, $status);
        }

        $json = $this->apiSerializer->serialize($data, 'json', [
            'groups' => $groups,
            'enable_max_depth' => true,
        ]);

        return JsonResponse::fromJsonString($json, $status);
    }

    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            throw new BadRequestHttpException('Request body must be a JSON object.');
        }

        return $data;
    }

    protected function validate(object $dto): ?JsonResponse
    {
        $errors = $this->validator->validate($dto);
        if (0 === \count($errors)) {
            return null;
        }

        $details = [];
        foreach ($errors as $error) {
            $details[$error->getPropertyPath()][] = $error->getMessage();
        }

        return new JsonResponse([
            'error' => 'validation_error',
            'message' => 'Please correct the highlighted fields.',
            'violations' => $details,
        ], 422);
    }

    protected function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Authentication required.');
        }

        return $user;
    }

    protected function currentMerchant(): Merchant
    {
        $user = $this->currentUser();
        $merchant = $user->getMerchant();
        if (null === $merchant || !$merchant->isApproved()) {
            throw new AccessDeniedHttpException('An approved merchant account is required.');
        }

        return $merchant;
    }

    /** @return array{page: int, limit: int, offset: int} */
    protected function pagination(Request $request, int $maxLimit = 48): array
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min($maxLimit, max(1, (int) $request->query->get('limit', 12)));

        return ['page' => $page, 'limit' => $limit, 'offset' => ($page - 1) * $limit];
    }
}

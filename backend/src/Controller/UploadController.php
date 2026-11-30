<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UploadService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UploadController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly UploadService $uploadService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/uploads', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            return $this->apiJson(['error' => 'validation_error', 'message' => 'A file is required.'], 422);
        }

        $path = $this->uploadService->upload($file, (string) $request->request->get('directory', 'baskets'));

        return $this->apiJson(['path' => $path], 201);
    }
}

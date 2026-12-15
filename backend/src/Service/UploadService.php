<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class UploadService
{
    private const MAX_SIZE = 3_145_728;
    private const ALLOWED_DIRECTORIES = ['baskets', 'businesses'];
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        #[Autowire('%env(resolve:UPLOAD_DIR)%')] private readonly string $uploadDir,
    ) {
    }

    public static function assertSafeImagePath(?string $path): ?string
    {
        if (null === $path || '' === $path) {
            return null;
        }
        if (
            !str_starts_with($path, '/uploads/')
            || str_contains($path, '..')
            || 1 !== preg_match('#^/uploads/[a-zA-Z0-9/_\-.]+\.(?:jpg|jpeg|png|webp)$#i', $path)
        ) {
            throw new BadRequestHttpException('Images must be uploaded through the platform.');
        }

        return $path;
    }

    public function upload(UploadedFile $file, string $directory): string
    {
        $fileSize = $file->getSize();
        if (!$file->isValid() || false === $fileSize || $fileSize < 1 || $fileSize > self::MAX_SIZE) {
            throw new BadRequestHttpException('The uploaded file is invalid or too large (3 MB maximum).');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!\in_array($extension, self::ALLOWED, true)) {
            throw new BadRequestHttpException('Only JPEG, PNG and WebP images are accepted.');
        }

        $finfo = new \finfo(\FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file->getPathname());
        if (!\array_key_exists($mime, self::ALLOWED) || self::ALLOWED[$mime] !== $extension) {
            throw new BadRequestHttpException('Only JPEG, PNG and WebP images are accepted.');
        }

        $size = @getimagesize($file->getPathname());
        if (
            false === $size
            || image_type_to_mime_type($size[2]) !== $mime
            || $size[0] < 100
            || $size[1] < 100
            || $size[0] > 6000
            || $size[1] > 6000
        ) {
            throw new BadRequestHttpException('The image dimensions are not supported.');
        }

        $safeDirectory = strtolower(trim($directory));
        if (!\in_array($safeDirectory, self::ALLOWED_DIRECTORIES, true)) {
            throw new BadRequestHttpException('Unsupported upload directory.');
        }
        $targetDirectory = $this->uploadDir.\DIRECTORY_SEPARATOR.$safeDirectory;
        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            throw new \RuntimeException('Unable to create the upload directory.');
        }

        $filename = bin2hex(random_bytes(16)).'.'.self::ALLOWED[$mime];
        try {
            $file->move($targetDirectory, $filename);
        } catch (FileException $exception) {
            throw new \RuntimeException('Unable to store the uploaded file.', 0, $exception);
        }

        return '/uploads/'.$safeDirectory.'/'.$filename;
    }
}

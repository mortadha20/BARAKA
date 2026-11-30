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
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        #[Autowire('%env(resolve:UPLOAD_DIR)%')] private readonly string $uploadDir,
    ) {
    }

    public function upload(UploadedFile $file, string $directory): string
    {
        if (!$file->isValid() || $file->getSize() > self::MAX_SIZE) {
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
        if (false === $size || $size[0] < 100 || $size[1] < 100 || $size[0] > 6000 || $size[1] > 6000) {
            throw new BadRequestHttpException('The image dimensions are not supported.');
        }

        $safeDirectory = preg_replace('/[^a-z0-9\-]/i', '', $directory) ?: 'misc';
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

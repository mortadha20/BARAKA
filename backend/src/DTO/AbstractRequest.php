<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

abstract class AbstractRequest
{
    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        $dto = new static();
        foreach (get_object_vars($dto) as $property => $value) {
            if (!\array_key_exists($property, $data)) {
                continue;
            }

            $incoming = $data[$property];
            $type = (new \ReflectionProperty($dto, $property))->getType();
            if ($type instanceof \ReflectionNamedType) {
                $name = $type->getName();
                if (null === $incoming) {
                    if (!$type->allowsNull()) {
                        throw new BadRequestHttpException(sprintf('Invalid type for field "%s".', $property));
                    }
                } elseif ('bool' === $name) {
                    if (!\is_bool($incoming)) {
                        throw new BadRequestHttpException(sprintf('Field "%s" must be a boolean.', $property));
                    }
                } elseif ('float' === $name) {
                    if (!\is_int($incoming) && !\is_float($incoming)) {
                        throw new BadRequestHttpException(sprintf('Field "%s" must be a number.', $property));
                    }
                    $incoming = (float) $incoming;
                } elseif ('int' === $name) {
                    if (!\is_int($incoming)) {
                        throw new BadRequestHttpException(sprintf('Field "%s" must be an integer.', $property));
                    }
                } elseif ('string' === $name) {
                    if (!\is_string($incoming)) {
                        throw new BadRequestHttpException(sprintf('Field "%s" must be a string.', $property));
                    }
                } elseif ('array' === $name && !\is_array($incoming)) {
                    throw new BadRequestHttpException(sprintf('Field "%s" must be an array.', $property));
                }
            }

            $dto->{$property} = $incoming;
        }

        return $dto;
    }
}

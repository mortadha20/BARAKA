<?php

declare(strict_types=1);

namespace App\DTO;

abstract class AbstractRequest
{
    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        $dto = new static();
        foreach (get_object_vars($dto) as $property => $value) {
            if (\array_key_exists($property, $data)) {
                $dto->{$property} = $data[$property];
            }
        }

        return $dto;
    }
}

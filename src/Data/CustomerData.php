<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

readonly class CustomerData
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public ?string $cellNumber = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'name_first' => $this->firstName,
            'name_last' => $this->lastName,
            'email_address' => $this->email,
            'cell_number' => $this->cellNumber,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public static function fromArray(array $data): self
    {
        return new self(
            firstName: $data['name_first'] ?? $data['firstName'] ?? '',
            lastName: $data['name_last'] ?? $data['lastName'] ?? '',
            email: $data['email_address'] ?? $data['email'] ?? '',
            cellNumber: $data['cell_number'] ?? $data['cellNumber'] ?? null,
        );
    }
}

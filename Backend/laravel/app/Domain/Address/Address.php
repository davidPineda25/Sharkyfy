<?php

namespace App\Domain\Address;

final class Address
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly string $label,
        public readonly string $recipient,
        public readonly string $phone,
        public readonly string $line1,
        public readonly ?string $line2,
        public readonly string $city,
        public readonly string $state,
        public readonly string $country,
        public readonly ?string $postalCode,
        public readonly bool $isDefault,
    ) {}

    public function withDefault(bool $isDefault): self
    {
        return new self(...['isDefault' => $isDefault] + get_object_vars($this));
    }

    /** @return array<string, string|null> the copy stored with an order */
    public function snapshot(): array
    {
        return [
            'recipient' => $this->recipient,
            'phone' => $this->phone,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postal_code' => $this->postalCode,
        ];
    }
}

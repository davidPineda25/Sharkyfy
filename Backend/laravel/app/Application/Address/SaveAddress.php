<?php

namespace App\Application\Address;

use App\Application\Shared\Transaction;
use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Domain\Shared\NotFound;

final readonly class SaveAddress
{
    public function __construct(private AddressRepository $addresses, private Transaction $transaction) {}

    /** @param array<string, mixed> $data */
    public function handle(int $userId, ?int $id, array $data): Address
    {
        return $this->transaction->run(function () use ($userId, $id, $data) {
            $current = $id === null ? null : $this->addresses->findOwned($id, $userId);
            if ($id !== null && $current === null) {
                throw new NotFound('Address not found.');
            }

            // There is always one default: the first address, and never "none".
            $isDefault = ($data['is_default'] ?? false)
                || $current?->isDefault
                || $this->addresses->allOf($userId) === [];

            return $this->addresses->save(new Address(
                id: $id,
                userId: $userId,
                label: $data['label'],
                recipient: $data['recipient'],
                phone: $data['phone'],
                line1: $data['line1'],
                line2: $data['line2'] ?? null,
                city: $data['city'],
                state: $data['state'],
                country: $data['country'] ?? 'CO',
                postalCode: $data['postal_code'] ?? null,
                isDefault: $isDefault,
            ));
        });
    }
}

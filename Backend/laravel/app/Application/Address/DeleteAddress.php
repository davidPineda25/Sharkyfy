<?php

namespace App\Application\Address;

use App\Application\Shared\Transaction;
use App\Domain\Address\AddressRepository;
use App\Domain\Shared\NotFound;

final readonly class DeleteAddress
{
    public function __construct(private AddressRepository $addresses, private Transaction $transaction) {}

    public function handle(int $userId, int $id): void
    {
        $this->transaction->run(function () use ($userId, $id) {
            $address = $this->addresses->findOwned($id, $userId) ?? throw new NotFound('Address not found.');
            $this->addresses->delete($address);

            $remaining = $this->addresses->allOf($userId);
            if ($address->isDefault && $remaining !== []) {
                $this->addresses->save($remaining[0]->withDefault(true));
            }
        });
    }
}

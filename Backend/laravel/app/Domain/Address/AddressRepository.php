<?php

namespace App\Domain\Address;

interface AddressRepository
{
    /** @return list<Address> default first */
    public function allOf(int $userId): array;

    /** Null when the address does not exist or belongs to someone else. */
    public function findOwned(int $id, int $userId): ?Address;

    /** Saving a default address clears the flag on the others. */
    public function save(Address $address): Address;

    public function delete(Address $address): void;
}

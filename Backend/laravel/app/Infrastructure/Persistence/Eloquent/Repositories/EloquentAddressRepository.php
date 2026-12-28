<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Infrastructure\Persistence\Eloquent\Models\AddressModel;

final class EloquentAddressRepository implements AddressRepository
{
    public function allOf(int $userId): array
    {
        return AddressModel::where('user_id', $userId)->orderByDesc('is_default')->orderBy('id')
            ->get()->map($this->toDomain(...))->all();
    }

    public function findOwned(int $id, int $userId): ?Address
    {
        $model = AddressModel::where('user_id', $userId)->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function save(Address $address): Address
    {
        if ($address->isDefault) {
            AddressModel::where('user_id', $address->userId)->update(['is_default' => false]);
        }

        return $this->toDomain(AddressModel::updateOrCreate(['id' => $address->id], [
            'user_id' => $address->userId,
            'label' => $address->label,
            'is_default' => $address->isDefault,
            ...$address->snapshot(),
        ]));
    }

    public function delete(Address $address): void
    {
        AddressModel::whereKey($address->id)->delete();
    }

    private function toDomain(AddressModel $m): Address
    {
        return new Address(
            $m->id, $m->user_id, $m->label, $m->recipient, $m->phone, $m->line1, $m->line2,
            $m->city, $m->state, $m->country, $m->postal_code, $m->is_default,
        );
    }
}

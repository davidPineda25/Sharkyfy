<?php

namespace App\Domain\User;

enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Customer = 'customer';

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Editor => [
                Permission::ViewPanel,
                Permission::ManageCatalog,
                Permission::ManageStock,
                Permission::ViewOrders,
                Permission::ModerateReviews,
                Permission::ManageSupport,
            ],
            self::Customer => [],
        };
    }
}

<?php

namespace App\Domain\Order;

interface OrderRepository
{
    public function nextNumber(): string;

    /** Stores a new order and returns it with its id. */
    /** Id of the order, only when it was bought with that email. */
    public function idFor(string $number, string $email): ?int;

    public function add(Order $order): Order;

    /** Loads the order and holds its row until the current transaction ends. */
    public function lock(string $number): ?Order;

    public function saveStatus(Order $order, ?int $changedByUserId = null): void;

    /** @return list<string> numbers of unpaid orders placed before the given time */
    public function unpaidSince(\DateTimeImmutable $before): array;
}

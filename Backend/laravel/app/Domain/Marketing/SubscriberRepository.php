<?php

namespace App\Domain\Marketing;

interface SubscriberRepository
{
    /** Subscribing twice is not an error. */
    public function add(string $email): void;
}

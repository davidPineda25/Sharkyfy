<?php

namespace App\Application\Shared;

interface SlugMaker
{
    /** @param callable(string): bool $isTaken */
    public function unique(string $text, callable $isTaken): string;
}

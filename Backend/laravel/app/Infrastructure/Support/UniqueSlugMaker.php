<?php

namespace App\Infrastructure\Support;

use App\Application\Shared\SlugMaker;
use Illuminate\Support\Str;

final class UniqueSlugMaker implements SlugMaker
{
    public function unique(string $text, callable $isTaken): string
    {
        $base = Str::slug($text) ?: 'item';
        $slug = $base;

        for ($n = 2; $isTaken($slug); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}

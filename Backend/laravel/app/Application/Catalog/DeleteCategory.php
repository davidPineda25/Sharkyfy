<?php

namespace App\Application\Catalog;

use App\Domain\Catalog\CategoryRepository;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

final readonly class DeleteCategory
{
    public function __construct(private CategoryRepository $categories) {}

    public function handle(int $id): void
    {
        if (! $this->categories->exists($id)) {
            throw new NotFound('Category not found.');
        }
        if ($this->categories->hasProducts($id)) {
            throw new RuleViolation('Move its products to another category before deleting this one.');
        }
        $this->categories->delete($id);
    }
}

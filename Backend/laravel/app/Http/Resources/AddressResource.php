<?php

namespace App\Http\Resources;

use App\Domain\Address\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Address $resource */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'label' => $this->resource->label,
            ...$this->resource->snapshot(),
            'is_default' => $this->resource->isDefault,
        ];
    }
}

<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductSpecificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'group' => $this->spec_group,
            'name'  => $this->spec_name,
            'value' => $this->spec_value,
        ];
    }
}

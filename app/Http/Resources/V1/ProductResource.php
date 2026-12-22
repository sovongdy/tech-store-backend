<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'slug'            => $this->slug,
            'description'     => $this->description,
            'base_price'      => (float) $this->base_price,
            'warranty_months' => $this->warranty_months,
            'is_featured'     => $this->is_featured,
            'thumbnail'       => $this->getFirstMediaUrl('products') ?: null,
            'gallery'         => $this->getMedia('products')->map(fn ($media) => $media->getUrl()),
            'brand'           => [
                'id'   => $this->brand?->id,
                'name' => $this->brand?->name,
                'slug' => $this->brand?->slug,
            ],
            'category'        => [
                'id'   => $this->category?->id,
                'name' => $this->category?->name,
                'slug' => $this->category?->slug,
            ],
            'variants'        => ProductVariantResource::collection($this->whenLoaded('variants')),
            'specifications'  => ProductSpecificationResource::collection($this->whenLoaded('specifications')),
        ];
    }
}

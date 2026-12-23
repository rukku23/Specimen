<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BoardResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'key_prefix' => $this->key_prefix ?? 'SP',
            'is_starred' => (bool) $this->is_starred,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'columns' => ColumnResource::collection($this->whenLoaded('columns')),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ColumnResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'board_id' => $this->board_id,
            'name' => $this->name,
            'position' => $this->position,
            'is_done' => (bool) ($this->is_done ?? false),
            'status_key' => $this->status_key,
            'cards' => CardResource::collection($this->whenLoaded('cards')),
        ];
    }
}

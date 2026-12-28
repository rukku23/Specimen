<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CardResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'column_id' => $this->column_id,
            'key' => $this->issue_key ?? ('SP-'.$this->id),
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type ?? 'Bug',
            'priority' => $this->priority ?? 'Medium',
            'status' => $this->status,
            'status_key' => $this->whenLoaded('column', fn () => $this->column?->status_key),
            'resolution' => $this->resolution,
            'assignee_name' => $this->assignee_name,
            'reporter_name' => $this->reporter_name,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'parent_id' => $this->parent_id,
            'position' => $this->position,
            'completed_at' => $this->completed_at,
            'resolved_at' => $this->resolved_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

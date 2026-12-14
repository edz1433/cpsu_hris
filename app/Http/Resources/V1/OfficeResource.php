<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Office */
class OfficeResource extends JsonResource
{
    public function toArray($request)
    {
        $head = $this->head;

        return [
            'id' => $this->id,
            'name' => $this->office_name,
            // null when no head is assigned
            'head' => $head ? [
                'name' => $head->fullName(),
                'designation' => trim((string) $head->position) ?: null,
            ] : null,
        ];
    }
}

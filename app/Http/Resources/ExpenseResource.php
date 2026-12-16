<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'amount'   => $this->amount,
            'note'     => $this->note,
            'spent_on' => $this->spent_on->toDateString(),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
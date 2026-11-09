<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecipeCardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'intro' => $this->intro,
            'category' => $this->category,
            'cut_group' => $this->cut_group,
            'cut' => $this->cut,
            'short_cut' => $this->short_cut,
            'time' => $this->time,
            'image_url' => $this->image_url,
        ];
    }
}


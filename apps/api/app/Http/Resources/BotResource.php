<?php

namespace App\Http\Resources;

use App\Models\Bot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bot */
class BotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'name' => $this->name,
            'public_key' => $this->public_key,
            'settings' => $this->settings,
            'allowed_domains' => $this->allowed_domains,
            'embedding_model' => $this->embedding_model,
            'embedding_dim' => $this->embedding_dim,
            'sources_count' => $this->whenCounted('sources'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

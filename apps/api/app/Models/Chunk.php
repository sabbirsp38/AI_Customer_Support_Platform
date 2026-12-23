<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $bot_id
 * @property string $source_id
 * @property string $content
 * @property array<string, mixed>|null $metadata
 * @property int $token_count
 * @property string|null $embedding_model
 * @property-read Source|null $source
 * @property-read Bot|null $bot
 */
class Chunk extends Model
{
    use HasUlids;

    protected $fillable = [
        'organization_id',
        'bot_id',
        'source_id',
        'content',
        'metadata',
        'token_count',
        'embedding_model',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Source, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** @return BelongsTo<Bot, $this> */
    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }
}

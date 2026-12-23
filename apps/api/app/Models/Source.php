<?php

namespace App\Models;

use Database\Factories\SourceFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $bot_id
 * @property string $type
 * @property string $name
 * @property string|null $uri
 * @property string $status
 * @property string|null $content_hash
 * @property string|null $error
 * @property int $byte_size
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization|null $organization
 * @property-read Bot|null $bot
 * @property-read Collection<int, Chunk> $chunks
 */
class Source extends Model
{
    /** @use HasFactory<SourceFactory> */
    use HasFactory, HasUlids;

    public const TYPES = ['upload', 'url', 'sitemap', 'faq'];

    public const STATUSES = ['queued', 'processing', 'ready', 'failed'];

    protected $fillable = [
        'organization_id',
        'bot_id',
        'type',
        'name',
        'uri',
        'status',
        'content_hash',
        'error',
        'byte_size',
        'metadata',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Bot, $this> */
    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    /** @return HasMany<Chunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class);
    }
}

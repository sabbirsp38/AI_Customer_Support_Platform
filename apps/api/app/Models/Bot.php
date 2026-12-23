<?php

namespace App\Models;

use Database\Factories\BotFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $public_key
 * @property array<string, mixed>|null $settings
 * @property list<string>|null $allowed_domains
 * @property string|null $embedding_model
 * @property int|null $embedding_dim
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization|null $organization
 * @property-read Collection<int, Source> $sources
 * @property-read Collection<int, Chunk> $chunks
 * @property-read Collection<int, Conversation> $conversations
 */
class Bot extends Model
{
    /** @use HasFactory<BotFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'organization_id',
        'name',
        'public_key',
        'settings',
        'allowed_domains',
        'embedding_model',
        'embedding_dim',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'allowed_domains' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Bot $bot): void {
            if (! $bot->public_key) {
                $bot->public_key = 'pk_'.Str::lower(Str::random(32));
            }
            if (! $bot->settings) {
                $bot->settings = self::defaultSettings();
            }
            if (! $bot->allowed_domains) {
                $bot->allowed_domains = ['localhost', '127.0.0.1'];
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultSettings(): array
    {
        return [
            'tone' => 'friendly',
            'language' => 'en',
            'welcome_message' => 'Hi! I am an AI assistant. Ask me anything from our help center.',
            'instructions' => '',
            'color' => '#2563eb',
            'logo_url' => null,
            'position' => 'right',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Source, $this> */
    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    /** @return HasMany<Chunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class);
    }

    /** @return HasMany<Conversation, $this> */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }
}

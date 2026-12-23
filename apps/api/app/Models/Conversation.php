<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $bot_id
 * @property string $visitor_id
 * @property string|null $visitor_token_hash
 * @property string $status
 * @property string|null $assigned_to
 * @property string|null $handoff_reason
 * @property string|null $visitor_email
 * @property bool $email_consent
 * @property string|null $parent_origin
 * @property int $failure_count
 * @property Carbon|null $last_message_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization|null $organization
 * @property-read Bot|null $bot
 * @property-read User|null $assignee
 * @property-read Collection<int, Message> $messages
 * @property-read Collection<int, ConversationNote> $notes
 */
class Conversation extends Model
{
    use HasUlids;

    public const STATUSES = ['open', 'pending', 'resolved'];

    protected $fillable = [
        'organization_id',
        'bot_id',
        'visitor_id',
        'visitor_token_hash',
        'status',
        'assigned_to',
        'handoff_reason',
        'visitor_email',
        'email_consent',
        'parent_origin',
        'failure_count',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'email_consent' => 'boolean',
            'last_message_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return HasMany<ConversationNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ConversationNote::class);
    }

    public function isTakenOver(): bool
    {
        return $this->assigned_to !== null || $this->handoff_reason !== null;
    }
}

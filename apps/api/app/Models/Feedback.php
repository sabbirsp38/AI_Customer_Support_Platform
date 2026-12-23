<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $message_id
 * @property int $rating
 * @property string|null $comment
 * @property-read Message|null $message
 */
class Feedback extends Model
{
    use HasUlids;

    protected $table = 'feedback';

    protected $fillable = ['message_id', 'rating', 'comment'];

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $message_id
 * @property string $chunk_id
 * @property int $rank
 * @property float $score
 * @property-read Message|null $message
 * @property-read Chunk|null $chunk
 */
class Citation extends Model
{
    use HasUlids;

    protected $fillable = ['message_id', 'chunk_id', 'rank', 'score'];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'score' => 'float',
        ];
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** @return BelongsTo<Chunk, $this> */
    public function chunk(): BelongsTo
    {
        return $this->belongsTo(Chunk::class);
    }
}

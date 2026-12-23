<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $period
 * @property int $messages
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $storage_bytes
 * @property bool $alerted_80
 * @property bool $alerted_100
 * @property-read Organization|null $organization
 */
class UsageRecord extends Model
{
    use HasUlids;

    protected $fillable = [
        'organization_id',
        'period',
        'messages',
        'input_tokens',
        'output_tokens',
        'storage_bytes',
        'alerted_80',
        'alerted_100',
    ];

    protected function casts(): array
    {
        return [
            'messages' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'storage_bytes' => 'integer',
            'alerted_80' => 'boolean',
            'alerted_100' => 'boolean',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}

<?php

namespace App\Services\Support;

use App\Models\Organization;
use App\Models\UsageRecord;
use App\Notifications\AppNotification;
use App\Services\Billing\PlanLimits;

class UsageLimiter
{
    public function __construct(private readonly PlanLimits $plans) {}

    public function current(Organization $organization): UsageRecord
    {
        return UsageRecord::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'period' => now()->format('Y-m'),
            ],
            [
                'messages' => 0,
                'input_tokens' => 0,
                'output_tokens' => 0,
                'storage_bytes' => (int) $organization->bots()->with('sources')->get()->sum(fn ($bot) => $bot->sources->sum('byte_size')),
            ],
        );
    }

    public function ensureCanCreateBot(Organization $organization): void
    {
        $this->plans->ensureWithinLimit($organization, 'bots', $organization->bots()->count());
    }

    public function ensureCanMessage(Organization $organization): void
    {
        $usage = $this->current($organization);
        $this->plans->ensureWithinLimit($organization, 'messages', $usage->messages);
    }

    public function ensureStorage(Organization $organization, int $adding): void
    {
        $usage = $this->current($organization);
        $this->plans->ensureWithinLimit($organization, 'storage_bytes', (int) $usage->storage_bytes, $adding);
    }

    public function addMessage(Organization $organization, int $inputTokens, int $outputTokens): UsageRecord
    {
        $usage = $this->current($organization);
        $usage->increment('messages');
        $usage->increment('input_tokens', $inputTokens);
        $usage->increment('output_tokens', $outputTokens);
        $usage->refresh();
        $this->maybeAlert($organization, $usage);

        return $usage;
    }

    public function addStorage(?Organization $organization, int $bytes): void
    {
        if ($organization === null) {
            return;
        }
        $usage = $this->current($organization);
        $usage->storage_bytes = max(0, (int) $usage->storage_bytes + $bytes);
        $usage->save();
        $this->maybeAlert($organization, $usage);
    }

    public function snapshot(Organization $organization): array
    {
        $plan = $this->plans->planFor($organization);
        $usage = $this->current($organization);

        return [
            'period' => $usage->period,
            'messages' => $usage->messages,
            'input_tokens' => $usage->input_tokens,
            'output_tokens' => $usage->output_tokens,
            'storage_bytes' => $usage->storage_bytes,
            'bots' => $organization->bots()->count(),
            'limits' => [
                'messages' => $plan->limit('messages'),
                'bots' => $plan->limit('bots'),
                'storage_bytes' => $plan->limit('storage_bytes'),
            ],
        ];
    }

    private function maybeAlert(Organization $organization, UsageRecord $usage): void
    {
        $plan = $this->plans->planFor($organization);
        $limit = $plan->limit('messages');
        if ($limit === null || $limit <= 0) {
            return;
        }

        $ratio = $usage->messages / $limit;
        $owner = $organization->owner;
        if ($owner === null) {
            return;
        }

        if ($ratio >= 1 && ! $usage->alerted_100) {
            $owner->notify(new AppNotification(
                category: 'billing',
                title: 'Message limit reached',
                message: $organization->name.' has used 100% of this month\'s messages.',
                url: rtrim((string) config('app.frontend_url'), '/').'/'.$organization->slug.'/settings/billing',
                organizationId: $organization->id,
            ));
            $usage->update(['alerted_100' => true, 'alerted_80' => true]);
        } elseif ($ratio >= 0.8 && ! $usage->alerted_80) {
            $owner->notify(new AppNotification(
                category: 'billing',
                title: 'Message usage at 80%',
                message: $organization->name.' has used 80% of this month\'s messages.',
                url: rtrim((string) config('app.frontend_url'), '/').'/'.$organization->slug.'/settings/billing',
                organizationId: $organization->id,
            ));
            $usage->update(['alerted_80' => true]);
        }
    }
}

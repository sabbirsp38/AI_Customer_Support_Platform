<?php

namespace App\Jobs;

use App\Models\Source;
use App\Services\Ingestion\IngestionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class IngestSourceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(public string $sourceId) {}

    public function handle(IngestionService $ingestion): void
    {
        $source = Source::query()->find($this->sourceId);
        if ($source === null) {
            return;
        }

        $ingestion->ingest($source);
    }

    public function failed(?Throwable $exception): void
    {
        Source::query()->where('id', $this->sourceId)->update([
            'status' => 'failed',
            'error' => $exception?->getMessage() ?? 'Ingestion failed.',
        ]);
    }
}

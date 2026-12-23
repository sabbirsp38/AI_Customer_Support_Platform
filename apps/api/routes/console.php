<?php

use App\Models\Conversation;
use App\Services\Chat\RagChatService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('data:purge-expired', function () {
    $days = (int) config('ai.retention_days', 90);
    $deleted = Conversation::query()->where('created_at', '<', now()->subDays($days))->delete();
    $this->info("Deleted {$deleted} expired conversations.");
})->purpose('Delete conversations older than the retention window');

Artisan::command('eval:run {--path=../../eval/questions.json}', function (RagChatService $rag) {
    $path = base_path($this->option('path'));
    if (! is_file($path)) {
        $path = dirname(base_path(), 2).'/eval/questions.json';
    }
    $payload = json_decode((string) file_get_contents($path), true);
    $this->error('Eval runner requires a seeded bot. Use tests/Feature/Support/EvalTest.php for CI.');
    $this->line('Questions loaded: '.count($payload['questions'] ?? []));
})->purpose('Run the evaluation question set');

Schedule::command('data:purge-expired')->daily();

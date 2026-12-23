<?php

/**
 * Evaluation runner. Measures retrieval hit rate, answer correctness, citation accuracy and latency.
 * Run from the repository root after seeding:
 *   php eval/run.php
 */

$root = dirname(__DIR__);
require $root.'/apps/api/vendor/autoload.php';
$app = require $root.'/apps/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$questions = json_decode((string) file_get_contents(__DIR__.'/questions.json'), true)['questions'] ?? [];
$bot = App\Models\Bot::query()->where('name', 'Acme Support')->first();
if ($bot === null) {
    fwrite(STDERR, "Seed the database first so Acme Support exists.\n");
    exit(1);
}

$rag = app(App\Services\Chat\RagChatService::class);
$correct = 0;
$hits = 0;
$cited = 0;
$latencies = [];

foreach ($questions as $item) {
    $started = hrtime(true);
    $result = $rag->answer($bot, $item['question']);
    $latencies[] = (hrtime(true) - $started) / 1e6;

    $answer = strtolower($result['answer']);
    $ok = true;
    foreach ($item['must_include'] ?? [] as $needle) {
        if (! str_contains($answer, strtolower($needle))) {
            $ok = false;
        }
    }
    if (($item['unanswerable'] ?? false) === true) {
        $ok = $result['escalate'] || str_contains($answer, "don't know") || str_contains($answer, 'do not know');
    }
    if ($ok) {
        $correct++;
    }
    if ($result['sources'] !== []) {
        $hits++;
    }
    $allowed = collect($result['sources'])->pluck('id');
    $validCitations = collect($result['citations'])->every(fn ($citation) => $allowed->contains($citation['chunk_id']));
    if ($validCitations) {
        $cited++;
    }
}

$total = max(1, count($questions));
sort($latencies);
$p95 = $latencies[(int) floor(0.95 * (count($latencies) - 1))] ?? 0;

echo json_encode([
    'total' => count($questions),
    'answer_correctness' => round($correct / $total, 4),
    'retrieval_hit_rate' => round($hits / $total, 4),
    'citation_accuracy' => round($cited / $total, 4),
    'latency_p95_ms' => round($p95, 2),
], JSON_PRETTY_PRINT), PHP_EOL;

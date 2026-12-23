<?php

namespace App\Services\Retrieval;

class RankFusion
{
    /**
     * Reciprocal rank fusion for hybrid retrieval (RAG-1).
     *
     * @param  array<int, array<int, string>>  $rankings  lists of chunk IDs, best first
     * @return array<int, array{id: string, score: float}>
     */
    public function fuse(array $rankings, int $k = 60): array
    {
        $scores = [];
        foreach ($rankings as $ranking) {
            foreach (array_values($ranking) as $rank => $id) {
                $scores[$id] = ($scores[$id] ?? 0) + (1 / ($k + $rank + 1));
            }
        }

        arsort($scores);

        $fused = [];
        foreach ($scores as $id => $score) {
            $fused[] = ['id' => (string) $id, 'score' => $score];
        }

        return $fused;
    }
}

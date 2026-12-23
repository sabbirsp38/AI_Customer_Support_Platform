<?php

return [
    'provider' => env('LLM_PROVIDER', 'fake'),
    'api_key' => env('LLM_API_KEY'),
    'base_url' => env('LLM_BASE_URL', 'https://api.openai.com/v1'),
    'model' => env('LLM_MODEL', 'gpt-4o-mini'),
    'embedding_model' => env('EMBEDDING_MODEL', 'text-embedding-3-small'),
    'embedding_dim' => (int) env('EMBEDDING_DIM', 384),
    'rerank_model' => env('RERANK_MODEL'),
    'timeout' => (int) env('LLM_TIMEOUT', 30),
    'confidence_threshold' => (float) env('RAG_CONFIDENCE_THRESHOLD', 0.12),
    'retrieval_limit' => (int) env('RAG_RETRIEVAL_LIMIT', 8),
    'chunk_min_tokens' => (int) env('CHUNK_MIN_TOKENS', 500),
    'chunk_max_tokens' => (int) env('CHUNK_MAX_TOKENS', 800),
    'chunk_overlap_ratio' => (float) env('CHUNK_OVERLAP_RATIO', 0.12),
    'crawl_max_pages' => (int) env('CRAWL_MAX_PAGES', 25),
    'retention_days' => (int) env('DATA_RETENTION_DAYS', 90),
    'input_token_cost' => (float) env('TOKEN_COST_INPUT', 0.00000015),
    'output_token_cost' => (float) env('TOKEN_COST_OUTPUT', 0.0000006),
];

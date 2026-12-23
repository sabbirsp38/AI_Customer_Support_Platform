<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        $dim = (int) config('ai.embedding_dim', 384);

        Schema::create('bots', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('public_key', 64)->unique();
            $table->jsonb('settings');
            $table->jsonb('allowed_domains');
            $table->string('embedding_model')->nullable();
            $table->unsignedSmallInteger('embedding_dim')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('bot_id')->constrained('bots')->cascadeOnDelete();
            $table->string('type');
            $table->string('name');
            $table->string('uri')->nullable();
            $table->string('status')->default('queued');
            $table->string('content_hash', 64)->nullable();
            $table->text('error')->nullable();
            $table->unsignedBigInteger('byte_size')->default(0);
            $table->jsonb('metadata')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'bot_id', 'status']);
            $table->index(['bot_id', 'content_hash']);
        });

        Schema::create('chunks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('bot_id')->constrained('bots')->cascadeOnDelete();
            $table->foreignUlid('source_id')->constrained('sources')->cascadeOnDelete();
            $table->text('content');
            $table->jsonb('metadata')->nullable();
            $table->unsignedInteger('token_count')->default(0);
            $table->string('embedding_model')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'bot_id']);
            $table->index(['source_id']);
        });

        DB::statement("ALTER TABLE chunks ADD COLUMN embedding vector({$dim})");
        DB::statement('ALTER TABLE chunks ADD COLUMN tsv tsvector');
        DB::statement('CREATE INDEX chunks_embedding_hnsw ON chunks USING hnsw (embedding vector_cosine_ops)');
        DB::statement('CREATE INDEX chunks_tsv_gin ON chunks USING gin (tsv)');
        DB::statement('CREATE INDEX chunks_org_bot_idx ON chunks (organization_id, bot_id)');

        Schema::create('conversations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('bot_id')->constrained('bots')->cascadeOnDelete();
            $table->string('visitor_id', 64);
            $table->string('visitor_token_hash', 64)->nullable();
            $table->string('status')->default('open');
            $table->foreignUlid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('handoff_reason')->nullable();
            $table->string('visitor_email')->nullable();
            $table->boolean('email_consent')->default(false);
            $table->string('parent_origin')->nullable();
            $table->unsignedTinyInteger('failure_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'last_message_at']);
            $table->index(['bot_id', 'visitor_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->text('content');
            $table->float('confidence')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('citations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('chunk_id')->constrained('chunks')->cascadeOnDelete();
            $table->unsignedSmallInteger('rank')->default(1);
            $table->float('score')->default(0);
            $table->timestamps();

            $table->index(['message_id', 'rank']);
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('rating');
            $table->string('comment')->nullable();
            $table->timestamps();

            $table->unique('message_id');
        });

        Schema::create('conversation_notes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('usage_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->unsignedInteger('messages')->default(0);
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('storage_bytes')->default(0);
            $table->boolean('alerted_80')->default(false);
            $table->boolean('alerted_100')->default(false);
            $table->timestamps();

            $table->unique(['organization_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_records');
        Schema::dropIfExists('conversation_notes');
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('citations');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('chunks');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('bots');
    }
};

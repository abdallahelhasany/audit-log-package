<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('audit-log.connection');
    }

    public function up(): void
    {
        Schema::create(config('audit-log.table', 'audit_logs'), function (Blueprint $table) {
            $table->id();
            $table->string('event', 32);

            // Morph-safe: string ids hold integers, UUIDs and ULIDs alike.
            $table->string('auditable_type');
            $table->string('auditable_id', 64);

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->string('actor_kind', 16);
            $table->string('actor_type')->nullable();
            $table->string('actor_id', 64)->nullable();
            $table->string('actor_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 1024)->nullable();

            $table->json('meta')->nullable();

            $table->char('prev_hash', 64)->nullable();
            $table->char('hash', 64)->unique();
            $table->timestamp('created_at', 6);

            $table->index(['auditable_type', 'auditable_id', 'id'], 'audit_logs_auditable_index');
            $table->index(['actor_kind', 'actor_id'], 'audit_logs_actor_index');
        });

        Schema::create(config('audit-log.head_table', 'audit_log_heads'), function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('hash', 64)->nullable();
            $table->unsignedBigInteger('entries')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('audit-log.head_table', 'audit_log_heads'));
        Schema::dropIfExists(config('audit-log.table', 'audit_logs'));
    }
};

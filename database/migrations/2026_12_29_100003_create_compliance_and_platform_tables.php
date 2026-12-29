<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_alerts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parcel_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('severity', 20);
            $table->string('rule_code', 60);
            $table->string('title', 200);
            $table->json('explanation')->nullable();
            $table->unsignedBigInteger('risk_assessment_id')->nullable();
            $table->unsignedBigInteger('trace_id')->nullable();
            $table->string('dedupe_key', 160)->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamp('first_detected_at');
            $table->timestamp('last_detected_at');
            $table->unsignedInteger('detected_count')->default(1);
            $table->unsignedBigInteger('acknowledged_by')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('overridden_by')->nullable();
            $table->timestamp('overridden_at')->nullable();
            $table->text('override_reason')->nullable();
            $table->timestamps();

            $table->index(['parcel_id', 'type', 'status']);
            $table->index(['operator_id', 'status']);
            $table->index('severity');
        });

        Schema::create('parcel_traces', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('reference', 30)->unique();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('alert_id')->nullable();
            $table->string('reason', 255);
            $table->string('opened_by_type', 20)->default('system');
            $table->unsignedBigInteger('opened_by_user_id')->nullable();
            $table->string('status', 30)->default('open');
            $table->timestamp('opened_at');
            $table->timestamp('due_at')->nullable();
            $table->text('operator_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by_user_id')->nullable();
            $table->string('outcome', 60)->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
        });

        Schema::create('alert_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained('compliance_alerts')->cascadeOnDelete();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 40);
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['alert_id', 'created_at']);
        });

        Schema::create('ai_actions', function (Blueprint $table) {
            $table->id();
            $table->string('action_type', 40);
            $table->string('actor', 20)->default('automation');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('entity_type', 60);
            $table->string('entity_id', 80);
            $table->string('rule_version', 40)->nullable();
            $table->char('inputs_hash', 64)->nullable();
            $table->json('output')->nullable();
            $table->json('explanation')->nullable();
            $table->string('human_decision', 20)->default('pending');
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['action_type', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('occurred_at');
            $table->string('actor_type', 20)->default('system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_label', 160)->nullable();
            $table->string('action', 80);
            $table->string('entity_type', 80)->nullable();
            $table->string('entity_id', 80)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('request_id', 40)->nullable();
            $table->json('meta')->nullable();
            $table->char('prev_hash', 64)->nullable();
            $table->char('hash', 64);
            $table->timestamp('created_at')->nullable();

            $table->index('occurred_at');
            $table->index(['actor_type', 'actor_id']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('action');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40)->default('general');
            $table->string('key', 80)->unique();
            $table->json('value')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 60);
            $table->string('key', 120);
            $table->char('request_hash', 64);
            $table->unsignedSmallInteger('response_code');
            $table->json('response_body')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->unique(['scope', 'key']);
        });

        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('key_id', 40)->unique();
            $table->char('secret_hash', 64);
            $table->json('scopes')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('api_client_id')->nullable();
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->string('type', 20)->default('csv');
            $table->string('original_filename', 255)->nullable();
            $table->char('file_hash', 64)->nullable();
            $table->json('mapping')->nullable();
            $table->string('mapping_profile', 60)->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('accepted_rows')->default(0);
            $table->unsignedInteger('rejected_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->json('errors')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->unique();
            $table->foreignId('agent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('device_uuid', 120)->nullable();
            $table->unsignedInteger('events_received')->default(0);
            $table->unsignedInteger('accepted')->default(0);
            $table->unsignedInteger('duplicates')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->timestamp('received_at');
            $table->json('response_summary')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_batches');
        Schema::dropIfExists('import_runs');
        Schema::dropIfExists('api_clients');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ai_actions');
        Schema::dropIfExists('alert_actions');
        Schema::dropIfExists('parcel_traces');
        Schema::dropIfExists('compliance_alerts');
    }
};

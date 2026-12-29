<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('tracking_no', 30)->unique();
            $table->uuid('client_parcel_uuid')->nullable()->unique();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('registered_by_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 150);
            $table->text('sender_phone_enc');
            $table->char('sender_phone_hash', 64)->index();
            $table->text('sender_email_enc')->nullable();
            $table->char('sender_email_hash', 64)->nullable()->index();
            $table->string('receiver_name', 150);
            $table->text('receiver_phone_enc');
            $table->char('receiver_phone_hash', 64)->index();
            $table->text('receiver_email_enc')->nullable();
            $table->char('receiver_email_hash', 64)->nullable()->index();
            $table->foreignId('origin_district_id')->constrained('districts');
            $table->foreignId('destination_district_id')->constrained('districts');
            $table->foreignId('route_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 30)->default('standard');
            $table->decimal('weight_kg', 8, 3);
            $table->foreignId('weight_band_id')->nullable()->constrained();
            $table->decimal('declared_value_mwk', 12, 2)->nullable();
            $table->decimal('applied_tariff_mwk', 12, 2);
            $table->decimal('expected_tariff_mwk', 12, 2)->nullable();
            $table->foreignId('tariff_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('tariff_mismatch')->default(false);
            $table->unsignedBigInteger('licence_snapshot_id')->nullable();
            $table->foreignId('service_standard_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('commitment_basis_at')->nullable();
            $table->timestamp('commitment_due_at')->nullable();
            $table->string('status', 20)->default('registered');
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedBigInteger('last_event_id')->nullable();
            $table->string('service_state', 20)->nullable();
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->string('risk_band', 20)->nullable();
            $table->string('source', 20)->default('dashboard');
            $table->timestamp('registered_at');
            $table->timestamps();

            $table->index(['operator_id', 'status']);
            $table->index(['operator_id', 'created_at']);
            $table->index(['operator_id', 'destination_district_id']);
            $table->index(['operator_id', 'service_state']);
            $table->index(['operator_id', 'risk_band']);
            $table->index('commitment_due_at');
        });

        Schema::create('parcel_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_event_id');
            $table->string('type', 20);
            $table->timestamp('occurred_at');
            $table->timestamp('received_at');
            $table->string('source', 20)->default('dashboard');
            $table->string('actor_type', 20)->default('system');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('notes', 500)->nullable();
            $table->json('payload')->nullable();
            $table->unsignedInteger('sequence');
            $table->char('prev_hash', 64)->nullable();
            $table->char('hash', 64);
            $table->timestamp('created_at')->nullable();

            $table->unique(['operator_id', 'client_event_id']);
            $table->unique(['parcel_id', 'sequence']);
            $table->index(['parcel_id', 'occurred_at']);
            $table->index(['operator_id', 'type']);
            $table->index(['operator_id', 'received_at']);
        });

        Schema::create('parcel_licence_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('operator_licence_id')->nullable();
            $table->string('licence_no', 80)->nullable();
            $table->string('category', 80)->nullable();
            $table->string('status', 20)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('source', 30)->nullable();
            $table->char('raw_payload_hash', 64)->nullable();
            $table->timestamp('captured_at');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('revenue_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('expected_amount_mwk', 12, 2);
            $table->decimal('applied_amount_mwk', 12, 2);
            $table->decimal('collected_amount_mwk', 12, 2)->default(0);
            $table->decimal('balance_mwk', 12, 2);
            $table->string('status', 20)->default('unverified');
            $table->char('currency', 3)->default('MWK');
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
        });

        Schema::create('service_standard_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('service_standard_id')->nullable();
            $table->string('state', 20);
            $table->timestamp('due_at')->nullable();
            $table->decimal('hours_elapsed', 10, 2)->nullable();
            $table->json('inputs')->nullable();
            $table->timestamp('evaluated_at');

            $table->index(['parcel_id', 'evaluated_at']);
            $table->index(['operator_id', 'state']);
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->string('band', 20);
            $table->string('rule_version', 20);
            $table->char('inputs_hash', 64);
            $table->json('reasons');
            $table->timestamp('evaluated_at');

            $table->index(['parcel_id', 'evaluated_at']);
            $table->index(['operator_id', 'band']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('service_standard_evaluations');
        Schema::dropIfExists('revenue_records');
        Schema::dropIfExists('parcel_licence_snapshots');
        Schema::dropIfExists('parcel_events');
        Schema::dropIfExists('parcels');
    }
};

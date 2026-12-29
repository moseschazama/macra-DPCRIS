<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_assessments', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->char('period', 7);
            $table->string('fee_basis', 40)->default('percentage_of_recorded_charges');
            $table->decimal('rate_percent', 5, 2)->default(2.00);
            $table->decimal('base_amount_mwk', 14, 2)->default(0);
            $table->decimal('assessed_mwk', 14, 2);
            $table->decimal('paid_mwk', 14, 2)->default(0);
            $table->decimal('outstanding_mwk', 14, 2)->default(0);
            $table->date('due_date');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_reference', 80)->nullable();
            $table->string('source', 20)->default('assessment');
            $table->timestamp('synced_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['operator_id', 'period']);
            $table->index(['payment_status', 'due_date']);
        });

        Schema::create('fee_assessment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_assessment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('event_key', 120)->unique();
            $table->timestamp('occurred_at');
            $table->decimal('amount_mwk', 14, 2)->nullable();
            $table->string('reference', 80)->nullable();
            $table->string('actor_label', 100)->nullable();
            $table->string('body', 500)->nullable();
            $table->timestamps();

            $table->index(['fee_assessment_id', 'occurred_at']);
        });

        Schema::create('revenue_declarations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->char('period', 7);
            $table->unsignedInteger('declared_parcels')->default(0);
            $table->decimal('declared_revenue_mwk', 14, 2)->default(0);
            $table->string('channel', 30)->default('manual');
            $table->string('source_reference', 80)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['operator_id', 'period']);
        });

        Schema::create('reconciliation_exceptions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->char('period', 7);
            $table->string('type', 40);
            $table->string('severity', 20)->default('medium');
            $table->foreignId('parcel_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('expected_mwk', 14, 2)->nullable();
            $table->decimal('actual_mwk', 14, 2)->nullable();
            $table->decimal('variance_mwk', 14, 2)->nullable();
            $table->integer('variance_parcels')->nullable();
            $table->string('description', 500);
            $table->string('status', 20)->default('open');
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('detected_at');
            $table->timestamp('resolved_at')->nullable();
            $table->char('fingerprint', 40)->unique();
            $table->timestamps();

            $table->index(['operator_id', 'period', 'status']);
            $table->index(['status', 'severity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_exceptions');
        Schema::dropIfExists('revenue_declarations');
        Schema::dropIfExists('fee_assessment_events');
        Schema::dropIfExists('fee_assessments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->foreignId('parcel_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('contact_type', 10)->nullable();
            $table->string('channel', 15);
            $table->string('purpose', 40)->default('parcel_notifications');
            $table->boolean('granted');
            $table->string('source', 30);
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['parcel_id', 'contact_type', 'channel', 'purpose'], 'consents_parcel_lookup_index');
            $table->index(['customer_id', 'channel', 'purpose']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('operator_id')->nullable()->index();
            $table->foreignId('parcel_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('complaint_id')->nullable();
            $table->string('channel', 15);
            $table->text('recipient_enc')->nullable();
            $table->char('recipient_hash', 64)->nullable();
            $table->string('template', 60);
            $table->string('subject', 200)->nullable();
            $table->text('body')->nullable();
            $table->json('payload')->nullable();
            $table->unsignedBigInteger('consent_id')->nullable();
            $table->string('status', 20)->default('queued');
            $table->string('provider', 30)->nullable();
            $table->string('provider_message_id', 120)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'queued_at']);
            $table->index(['parcel_id', 'template']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('parcel_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('complainant_customer_id')->nullable();
            $table->string('complainant_name', 150);
            $table->text('complainant_phone_enc');
            $table->char('complainant_phone_hash', 64)->index();
            $table->text('complainant_email_enc')->nullable();
            $table->string('category', 40);
            $table->text('description');
            $table->string('priority', 15)->default('normal');
            $table->string('status', 20)->default('submitted');
            $table->unsignedBigInteger('assigned_to_user_id')->nullable();
            $table->text('resolution_summary')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedTinyInteger('satisfaction_rating')->nullable();
            $table->text('satisfaction_comment')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('complaint_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['complaint_id', 'created_at']);
        });

        Schema::create('evidence_files', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('complaint_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('complaint_event_id')->nullable();
            $table->foreignId('parcel_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('parcel_event_id')->nullable();
            $table->string('uploaded_by_type', 20);
            $table->unsignedBigInteger('uploaded_by_id')->nullable();
            $table->string('original_name', 255);
            $table->string('disk', 30)->default('local');
            $table->string('path', 500);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->string('visibility', 20)->default('involved_parties');
            $table->timestamp('created_at')->nullable();

            $table->index('complaint_id');
            $table->index('parcel_id');
        });

        Schema::create('verification_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 40)->unique();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20)->default('sms');
            $table->string('destination_masked', 80)->nullable();
            $table->char('otp_hash', 64)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->char('token_hash', 64)->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_sessions');
        Schema::dropIfExists('evidence_files');
        Schema::dropIfExists('complaint_events');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('consents');
    }
};

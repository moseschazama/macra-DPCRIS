<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('operator_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->string('status', 20)->default('active');
            $table->text('mfa_secret')->nullable();
            $table->timestamp('mfa_confirmed_at')->nullable();
            $table->unsignedBigInteger('mfa_last_used_step')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('region', 20);
            $table->timestamps();
        });

        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('short_code', 20)->unique();
            $table->string('operator_type', 20)->default('courier');
            $table->string('status', 20)->default('active');
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('operator_licences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('licence_no', 80);
            $table->string('category', 80)->nullable();
            $table->string('status', 20);
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('source', 30)->default('mock_macra');
            $table->string('external_ref', 120);
            $table->json('raw_payload')->nullable();
            $table->char('raw_payload_hash', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_ref']);
            $table->index(['operator_id', 'status']);
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('district_id')->constrained();
            $table->string('name', 120);
            $table->string('code', 30);
            $table->string('address', 255)->nullable();
            $table->timestamps();

            $table->unique(['operator_id', 'code']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('label', 120);
            $table->string('scope', 20)->default('staff');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_no', 40);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['operator_id', 'employee_no']);
        });

        Schema::create('agent_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->string('device_uuid', 120);
            $table->string('platform', 40)->nullable();
            $table->string('label', 120)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['agent_id', 'device_uuid']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->text('phone_enc');
            $table->char('phone_hash', 64)->index();
            $table->text('email_enc')->nullable();
            $table->char('email_hash', 64)->nullable()->index();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->foreignId('origin_district_id')->constrained('districts');
            $table->foreignId('destination_district_id')->constrained('districts');
            $table->string('service_type', 30)->default('standard');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['operator_id', 'origin_district_id', 'destination_district_id', 'service_type'], 'routes_operator_od_service_unique');
        });

        Schema::create('weight_bands', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operator_id')->nullable()->index();
            $table->string('label', 40);
            $table->decimal('min_kg', 8, 3);
            $table->decimal('max_kg', 8, 3)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('service_type', 30);
            $table->foreignId('weight_band_id')->constrained();
            $table->decimal('amount_mwk', 12, 2);
            $table->char('currency', 3)->default('MWK');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('approval_ref', 80)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['operator_id', 'service_type', 'weight_band_id', 'effective_from', 'effective_to'], 'tariffs_lookup_index');
        });

        Schema::create('service_standards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operator_id')->nullable()->index();
            $table->unsignedBigInteger('route_id')->nullable()->index();
            $table->string('service_type', 30)->nullable();
            $table->unsignedInteger('commitment_hours');
            $table->string('basis', 20)->default('registered_at');
            $table->decimal('at_risk_ratio', 4, 3)->default(0.750);
            $table->unsignedInteger('stale_after_hours')->nullable();
            $table->unsignedInteger('auto_trace_after_hours')->nullable();
            $table->unsignedInteger('escalate_after_hours')->nullable();
            $table->decimal('severe_ratio', 4, 3)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_standards');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('weight_bands');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('agent_devices');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('operator_licences');
        Schema::dropIfExists('operators');
        Schema::dropIfExists('districts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'operator_id', 'branch_id', 'phone', 'status', 'mfa_secret', 'mfa_confirmed_at',
                'mfa_last_used_step', 'must_change_password', 'last_login_at',
            ]);
        });
    }
};

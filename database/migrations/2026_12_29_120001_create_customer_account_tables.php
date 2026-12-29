<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('recipient_name', 150);
            $table->string('phone', 40);
            $table->foreignId('district_id')->constrained();
            $table->string('address_line', 255);
            $table->text('delivery_notes')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['customer_id', 'is_default']);
        });

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name', 150);
            $table->string('registration_no', 80)->nullable();
            $table->string('contact_phone', 40);
            $table->string('contact_email', 150);
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        Schema::create('merchant_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parcel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_order_id', 80);
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['merchant_id', 'external_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_shipments');
        Schema::dropIfExists('merchants');
        Schema::dropIfExists('customer_addresses');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->boolean('encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->string('pincode', 10)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('radius_km', 6, 2)->default(5);
            $table->decimal('hourly_rate', 10, 2)->nullable(); // null = use default
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pet_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('emoji', 16)->default('🐾');
            $table->decimal('extra_per_hour', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('surge_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->json('days')->nullable(); // [0..6], null = every day
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->boolean('instant_only')->default(false);
            $table->decimal('multiplier', 4, 2)->default(1.2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('walker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->string('gender', 16)->nullable();
            $table->date('dob')->nullable();
            $table->text('address')->nullable();
            $table->string('id_type', 32)->nullable();
            $table->string('id_number')->nullable();
            $table->string('id_front')->nullable();
            $table->string('id_back')->nullable();
            $table->string('selfie')->nullable();
            $table->string('upi_id')->nullable();
            $table->enum('kyc_status', ['incomplete', 'pending', 'approved', 'rejected'])->default('incomplete')->index();
            $table->string('kyc_note')->nullable();
            $table->timestamp('kyc_submitted_at')->nullable();
            $table->timestamp('kyc_reviewed_at')->nullable();
            $table->boolean('is_online')->default(false)->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamp('location_at')->nullable();
            $table->timestamps();
        });

        Schema::create('area_walker', function (Blueprint $table) {
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['area_id', 'user_id']);
        });

        Schema::create('pet_type_walker', function (Blueprint $table) {
            $table->foreignId('pet_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['pet_type_id', 'user_id']);
        });

        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pet_type_id')->constrained();
            $table->string('name');
            $table->string('breed')->nullable();
            $table->enum('size', ['small', 'medium', 'large'])->default('medium');
            $table->unsignedTinyInteger('age')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('walker_id')->nullable()->constrained('users');
            $table->foreignId('preferred_walker_id')->nullable()->constrained('users');
            $table->foreignId('pet_id')->constrained();
            $table->foreignId('pet_type_id')->constrained();
            $table->foreignId('area_id')->constrained();
            $table->enum('type', ['instant', 'scheduled']);
            $table->dateTime('start_at')->index();
            $table->unsignedTinyInteger('hours');
            $table->text('address');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('instructions')->nullable();
            $table->decimal('hourly_rate', 10, 2);
            $table->decimal('surge_multiplier', 4, 2)->default(1);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('walker_earning', 10, 2)->default(0);
            $table->enum('status', ['pending_payment', 'searching', 'accepted', 'ongoing', 'completed', 'cancelled'])->default('pending_payment')->index();
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded', 'failed'])->default('unpaid')->index();
            $table->string('start_otp', 6);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 16)->nullable();
            $table->string('cancel_reason')->nullable();
            $table->boolean('walker_paid_out')->default(false);
            $table->timestamps();
        });

        Schema::create('booking_declines', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['booking_id', 'user_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('order_id')->unique();
            $table->string('cf_order_id')->nullable();
            $table->string('payment_session_id', 512)->nullable();
            $table->string('cf_payment_id')->nullable();
            $table->string('method')->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['created', 'paid', 'failed', 'refunded'])->default('created')->index();
            $table->string('refund_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->unique(['booking_id', 'from_user_id']);
        });

        Schema::create('otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 15)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('body', 500);
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        foreach (['app_notifications', 'otps', 'ratings', 'payments', 'booking_declines', 'bookings', 'pets', 'pet_type_walker', 'area_walker', 'walker_profiles', 'surge_rules', 'pet_types', 'areas', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

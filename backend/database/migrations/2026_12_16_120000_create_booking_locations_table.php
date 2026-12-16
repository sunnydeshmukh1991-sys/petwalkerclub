<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('accuracy')->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->index(['booking_id', 'id']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('distance_m')->default(0)->after('lng');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_locations');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('distance_m'));
    }
};

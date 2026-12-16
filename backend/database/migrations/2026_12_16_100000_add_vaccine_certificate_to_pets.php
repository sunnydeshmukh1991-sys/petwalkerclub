<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->string('vaccine_certificate')->nullable()->after('photo');
            $table->timestamp('vaccine_uploaded_at')->nullable()->after('vaccine_certificate');
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['vaccine_certificate', 'vaccine_uploaded_at']);
        });
    }
};

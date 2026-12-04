<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_schedules', function (Blueprint $table) {
            $table->string('discount_code', 40)->nullable()->unique();
            $table->unsignedTinyInteger('discount_percent')->default(0);
        });
        Schema::table('book_tours', function (Blueprint $table) {
            $table->string('discount_code', 40)->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('book_tours', fn (Blueprint $table) => $table->dropColumn(['discount_code', 'discount_percent', 'discount_amount']));
        Schema::table('tour_schedules', function (Blueprint $table) {
            $table->dropUnique(['discount_code']);
            $table->dropColumn(['discount_code', 'discount_percent']);
        });
    }
};

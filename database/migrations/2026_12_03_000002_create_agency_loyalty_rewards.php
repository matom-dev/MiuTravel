<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_loyalty_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->unique()->constrained('agencies');
            $table->boolean('enabled')->default(false);
            $table->unsignedSmallInteger('trip_threshold')->default(3);
            $table->unsignedTinyInteger('discount_percent')->default(5);
            $table->unsignedSmallInteger('validity_days')->default(30);
            $table->timestamps();
        });
        Schema::create('agency_loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedInteger('completed_trips');
            $table->string('code', 40)->unique();
            $table->unsignedTinyInteger('discount_percent');
            // A business deadline must never inherit MariaDB's implicit ON UPDATE timestamp.
            $table->dateTime('expires_at');
            $table->foreignId('used_booking_id')->nullable()->unique()->constrained('book_tours');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('email_failed_at')->nullable();
            $table->timestamps();
            $table->unique(['agency_id', 'user_id', 'completed_trips'], 'loyalty_customer_milestone_unique');
            $table->index(['agency_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_loyalty_rewards');
        Schema::dropIfExists('agency_loyalty_settings');
    }
};

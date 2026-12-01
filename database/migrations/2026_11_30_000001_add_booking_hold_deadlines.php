<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_tours', function (Blueprint $table) {
            // Null deadlines deliberately preserve legacy bookings for manual reconciliation.
            $table->string('payment_method', 16)->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('hold_expired_at')->nullable();
            $table->index(['b_status', 'hold_expires_at']);
        });
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->json('travel_context')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', fn (Blueprint $table) => $table->dropColumn('travel_context'));
        Schema::table('book_tours', function (Blueprint $table) {
            $table->dropIndex(['b_status', 'hold_expires_at']);
            $table->dropColumn(['payment_method', 'hold_expires_at', 'hold_expired_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Older MariaDB installations implicitly added ON UPDATE CURRENT_TIMESTAMP.
        // Changing to DATETIME removes that behavior while preserving stored deadlines.
        Schema::table('agency_loyalty_rewards', function (Blueprint $table) {
            $table->dateTime('expires_at')->change();
        });
    }

    public function down(): void
    {
        Schema::table('agency_loyalty_rewards', function (Blueprint $table) {
            // Explicit DEFAULT prevents MariaDB from reintroducing implicit ON UPDATE.
            $table->timestamp('expires_at')->useCurrent()->change();
        });
    }
};

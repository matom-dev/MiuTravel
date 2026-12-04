<?php

use App\Models\GroupPermission;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('direct_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_type', 12);
            $table->string('recipient_key', 64);
            $table->foreignId('agency_id')->nullable()->constrained('agencies')->nullOnDelete();
            $table->foreignId('tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('book_tours')->nullOnDelete();
            $table->unsignedBigInteger('last_message_id')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'recipient_key']);
            $table->index(['agency_id', 'last_message_at']);
            $table->index(['recipient_type', 'last_message_at']);
        });
        Schema::create('direct_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('direct_conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_guard', 20);
            $table->string('sender_name', 191);
            $table->uuid('client_message_id');
            $table->text('body');
            $table->timestamps();
            $table->unique(['conversation_id', 'sender_id', 'sender_guard', 'client_message_id'], 'direct_message_request_unique');
            $table->index(['conversation_id', 'id']);
        });
        Schema::create('direct_conversation_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('direct_conversations')->cascadeOnDelete();
            $table->foreignId('reader_id')->constrained('users')->cascadeOnDelete();
            $table->string('reader_guard', 20);
            $table->unsignedBigInteger('last_read_message_id')->default(0);
            $table->timestamps();
            $table->unique(['conversation_id', 'reader_id', 'reader_guard'], 'direct_reader_unique');
        });

        $group = GroupPermission::firstOrCreate(['name' => 'Tin nhắn'], ['description' => 'Hỗ trợ khách hàng qua tin nhắn trực tiếp']);
        $permission = Permission::firstOrCreate(['name' => 'quan-ly-tin-nhan'], [
            'display_name' => 'Nhận và trả lời tin nhắn hỗ trợ', 'group_permission_id' => $group->id,
        ]);
        Role::where('name', 'cham-soc-khach-hang')->get()->each(fn ($role) => $role->permissionRole()->syncWithoutDetaching([$permission->id]));
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_conversation_reads');
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('direct_conversations');
        // Keep ACL assignments, like the existing portal ACL migrations.
    }
};

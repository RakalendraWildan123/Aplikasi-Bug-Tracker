<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('reply_to_id')->nullable()->after('recipient_id')->constrained('chat_messages')->nullOnDelete();
            $table->foreignId('forwarded_from_id')->nullable()->after('reply_to_id')->constrained('chat_messages')->nullOnDelete();
            $table->boolean('is_forwarded')->default(false)->after('message');
            $table->timestamp('edited_at')->nullable()->after('is_forwarded');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
            $table->dropConstrainedForeignId('forwarded_from_id');
            $table->dropColumn(['is_forwarded', 'edited_at']);
        });
    }
};

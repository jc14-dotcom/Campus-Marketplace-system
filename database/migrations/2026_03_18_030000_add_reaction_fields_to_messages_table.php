<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('reaction_emoji', 16)->nullable()->after('reply_to_message_id');
            $table->foreignId('reaction_user_id')
                ->nullable()
                ->after('reaction_emoji')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reaction_user_id');
            $table->dropColumn('reaction_emoji');
        });
    }
};

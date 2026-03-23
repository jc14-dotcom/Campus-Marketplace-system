<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
            $table->index(['message_id', 'emoji']);
        });

        DB::table('messages')
            ->select(['id', 'reaction_emoji', 'reaction_user_id', 'created_at', 'updated_at'])
            ->whereNotNull('reaction_emoji')
            ->whereNotNull('reaction_user_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                $payload = [];

                foreach ($rows as $row) {
                    $emoji = trim((string) ($row->reaction_emoji ?? ''));
                    $userId = (int) ($row->reaction_user_id ?? 0);
                    if ($emoji === '' || $userId <= 0) {
                        continue;
                    }

                    $payload[] = [
                        'message_id' => (int) $row->id,
                        'user_id' => $userId,
                        'emoji' => $emoji,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ];
                }

                if ($payload !== []) {
                    DB::table('message_reactions')->insertOrIgnore($payload);
                }
            }, 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reactions');
    }
};

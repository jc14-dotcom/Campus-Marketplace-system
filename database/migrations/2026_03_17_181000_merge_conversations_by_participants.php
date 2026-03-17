<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $duplicateGroups = DB::table('conversations')
            ->select([
                'participant_low_id',
                'participant_high_id',
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('participant_low_id', 'participant_high_id')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicateGroups as $group) {
            $ids = DB::table('conversations')
                ->where('participant_low_id', $group->participant_low_id)
                ->where('participant_high_id', $group->participant_high_id)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->all();

            $keepId = (int) array_shift($ids);

            foreach ($ids as $duplicateId) {
                DB::table('messages')
                    ->where('conversation_id', $duplicateId)
                    ->update(['conversation_id' => $keepId]);

                DB::table('conversations')
                    ->where('id', $duplicateId)
                    ->delete();
            }
        }

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique('conversations_product_participants_unique');
            $table->unique(['participant_low_id', 'participant_high_id'], 'conversations_participants_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique('conversations_participants_unique');
            $table->unique(
                ['product_id', 'participant_low_id', 'participant_high_id'],
                'conversations_product_participants_unique'
            );
        });
    }
};

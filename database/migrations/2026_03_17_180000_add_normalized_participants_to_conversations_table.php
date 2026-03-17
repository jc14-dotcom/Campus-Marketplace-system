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
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedBigInteger('participant_low_id')->nullable()->after('seller_id');
            $table->unsignedBigInteger('participant_high_id')->nullable()->after('participant_low_id');
        });

        DB::table('conversations')
            ->select(['id', 'buyer_id', 'seller_id'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $buyerId = (int) $row->buyer_id;
                    $sellerId = (int) $row->seller_id;

                    DB::table('conversations')
                        ->where('id', $row->id)
                        ->update([
                            'participant_low_id' => min($buyerId, $sellerId),
                            'participant_high_id' => max($buyerId, $sellerId),
                        ]);
                }
            });

        $duplicateGroups = DB::table('conversations')
            ->select([
                'product_id',
                'participant_low_id',
                'participant_high_id',
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('product_id', 'participant_low_id', 'participant_high_id')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicateGroups as $group) {
            $ids = DB::table('conversations')
                ->where('product_id', $group->product_id)
                ->where('participant_low_id', $group->participant_low_id)
                ->where('participant_high_id', $group->participant_high_id)
                ->orderBy('id')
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
            $table->unique(
                ['product_id', 'participant_low_id', 'participant_high_id'],
                'conversations_product_participants_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique('conversations_product_participants_unique');
            $table->dropColumn(['participant_low_id', 'participant_high_id']);
        });
    }
};

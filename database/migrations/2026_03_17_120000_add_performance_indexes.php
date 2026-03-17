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
        Schema::table('users', function (Blueprint $table) {
            $table->index('verification_status', 'users_verification_status_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('created_at', 'products_created_at_index');
            $table->index(['user_id', 'created_at'], 'products_user_created_at_index');
            $table->index(['category_id', 'created_at'], 'products_category_created_at_index');
            $table->index(['status', 'created_at'], 'products_status_created_at_index');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->index(['product_id', 'sort_order'], 'product_images_product_sort_order_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['buyer_id', 'created_at'], 'conversations_buyer_created_at_index');
            $table->index(['seller_id', 'created_at'], 'conversations_seller_created_at_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'is_read'], 'messages_conversation_is_read_index');
            $table->index(['sender_id', 'created_at'], 'messages_sender_created_at_index');
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->index('product_id', 'wishlists_product_id_index');
        });

        Schema::table('ratings', function (Blueprint $table) {
            $table->index('buyer_id', 'ratings_buyer_id_index');
            $table->index('created_at', 'ratings_created_at_index');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'reports_status_created_at_index');
            $table->index('reporter_id', 'reports_reporter_id_index');
        });

        Schema::table('student_verifications', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'student_verifications_status_created_at_index');
            $table->index(['user_id', 'status'], 'student_verifications_user_status_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index('read_at', 'notifications_read_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_read_at_index');
        });

        Schema::table('student_verifications', function (Blueprint $table) {
            $table->dropIndex('student_verifications_status_created_at_index');
            $table->dropIndex('student_verifications_user_status_index');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_status_created_at_index');
            $table->dropIndex('reports_reporter_id_index');
        });

        Schema::table('ratings', function (Blueprint $table) {
            $table->dropIndex('ratings_buyer_id_index');
            $table->dropIndex('ratings_created_at_index');
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->dropIndex('wishlists_product_id_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_conversation_is_read_index');
            $table->dropIndex('messages_sender_created_at_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_buyer_created_at_index');
            $table->dropIndex('conversations_seller_created_at_index');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex('product_images_product_sort_order_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_created_at_index');
            $table->dropIndex('products_user_created_at_index');
            $table->dropIndex('products_category_created_at_index');
            $table->dropIndex('products_status_created_at_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_verification_status_index');
        });
    }
};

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
        if (! Schema::hasColumn('news_comments', 'status')) {
            if (Schema::hasColumn('news_comments', 'is_visible')) {
                Schema::table('news_comments', function (Blueprint $table): void {
                    $table->renameColumn('is_visible', 'status');
                });
            } else {
                Schema::table('news_comments', function (Blueprint $table): void {
                    $table->boolean('status')->default(true);
                });
            }
        }

        $addParentId = ! Schema::hasColumn('news_comments', 'parent_id');
        $addIsAdmin = ! Schema::hasColumn('news_comments', 'is_admin');

        Schema::table('news_comments', function (Blueprint $table) use ($addParentId, $addIsAdmin): void {
            if ($addParentId) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('news_comments')
                    ->cascadeOnDelete();
            }

            if ($addIsAdmin) {
                $table->boolean('is_admin')->default(false);
            }

            if ($addParentId) {
                $table->index(
                    ['news_article_id', 'status', 'parent_id', 'created_at'],
                    'news_comments_thread_status_index'
                );
            }
        });

        Schema::table('news_comments', function (Blueprint $table): void {
            $table->foreign('tai_khoan_id')
                ->references('id')
                ->on('tai_khoans')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_comments', function (Blueprint $table): void {
            $table->dropForeign(['tai_khoan_id']);
            $table->dropForeign(['parent_id']);
            $table->dropIndex('news_comments_thread_status_index');
            $table->dropColumn(['parent_id', 'is_admin']);
        });

        Schema::table('news_comments', function (Blueprint $table): void {
            $table->renameColumn('status', 'is_visible');
        });
    }
};

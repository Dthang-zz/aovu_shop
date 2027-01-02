<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contact_messages')) {
            return;
        }

        Schema::table('contact_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('contact_messages', 'reply_message')) {
                $table->text('reply_message')->nullable()->after('status');
            }
            if (! Schema::hasColumn('contact_messages', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('reply_message');
            }
            if (! Schema::hasColumn('contact_messages', 'replied_by')) {
                $table->unsignedInteger('replied_by')->nullable()->after('replied_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('contact_messages')) {
            return;
        }

        Schema::table('contact_messages', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('contact_messages', 'reply_message') ? 'reply_message' : null,
                Schema::hasColumn('contact_messages', 'replied_at') ? 'replied_at' : null,
                Schema::hasColumn('contact_messages', 'replied_by') ? 'replied_by' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

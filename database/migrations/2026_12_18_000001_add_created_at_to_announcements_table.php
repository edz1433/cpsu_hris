<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When each announcement was added (shown by the API). Rows from before this
 * migration keep null: the real date is not known.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('announcements', 'created_at')) {
            return;
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('announcements', 'created_at')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('created_at');
            });
        }
    }
};

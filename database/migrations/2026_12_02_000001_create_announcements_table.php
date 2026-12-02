<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements (App\Models\Announcement). The live database already has this
 * table, so it is only created where it is missing (new installs, tests).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcements')) {
            return;
        }

        Schema::create('announcements', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('status')->default(1);
            $table->integer('camp_id')->default(0);
            $table->string('title', 255);
            $table->string('details', 255)->default('');
            $table->dateTime('start');
            $table->dateTime('end');
            $table->integer('show_time')->default(0);
            $table->integer('show_date')->default(1);
            $table->index(['camp_id', 'status', 'start', 'end']);
        });
    }

    public function down(): void
    {
        // Never drop: the table predates this migration on the live server.
    }
};

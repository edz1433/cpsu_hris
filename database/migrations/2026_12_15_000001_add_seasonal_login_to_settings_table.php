<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('settings', 'seasonal_login')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->boolean('seasonal_login')->default(true);
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('settings', 'seasonal_login')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('seasonal_login');
            });
        }
    }
};

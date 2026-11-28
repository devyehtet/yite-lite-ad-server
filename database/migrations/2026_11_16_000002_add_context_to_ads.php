<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->json('dayparts')->nullable()->after('languages');
        });

        Schema::table('ad_stats', function (Blueprint $table) {
            $table->dropUnique(['ad_id', 'day', 'event', 'gender', 'age']);
        });
        Schema::table('ad_stats', function (Blueprint $table) {
            $table->string('country', 2)->default('')->after('age');
            $table->unique(['ad_id', 'day', 'event', 'gender', 'age', 'country']);
        });
    }

    public function down(): void
    {
        Schema::table('ad_stats', function (Blueprint $table) {
            $table->dropUnique(['ad_id', 'day', 'event', 'gender', 'age', 'country']);
        });
        Schema::table('ad_stats', function (Blueprint $table) {
            $table->dropColumn('country');
            $table->unique(['ad_id', 'day', 'event', 'gender', 'age']);
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn('dayparts');
        });
    }
};

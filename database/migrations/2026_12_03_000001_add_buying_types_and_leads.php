<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->string('buying_type', 6)->default('fixed')->after('utm');
            $table->unsignedBigInteger('rate')->nullable()->after('buying_type');
            $table->unsignedBigInteger('budget')->nullable()->after('rate');
        });

        // Cost in thousandths of the currency unit, so a CPM view (rate / 1000) stays a whole number.
        Schema::table('ad_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('cost')->default(0)->after('count');
        });

        Schema::create('ad_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->string('cid', 36)->unique();
            $table->timestamp('created_at')->index();
            $table->timestamp('lead_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_clicks');
        Schema::table('ad_stats', function (Blueprint $table) {
            $table->dropColumn('cost');
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn(['buying_type', 'rate', 'budget']);
        });
    }
};

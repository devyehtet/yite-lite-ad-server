<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('contact', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('ads', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('format', 10)->default('bar')->after('client_id');
            $table->json('theme')->nullable()->after('color');
            $table->unsignedTinyInteger('daily_cap')->nullable()->after('weight');
            $table->unsignedInteger('max_impressions')->nullable()->after('daily_cap');
            $table->boolean('utm')->default(true)->after('max_impressions');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 10)->default('staff')->after('password');
            $table->boolean('active')->default(true)->after('role');
        });

        foreach (DB::table('ads')->select('advertiser')->distinct()->pluck('advertiser') as $name) {
            $name = mb_substr(trim((string) $name), 0, 80);
            if ($name === '') continue;
            $id = DB::table('clients')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('ads')->where('advertiser', $name)->update(['client_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'active']);
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn(['format', 'theme', 'daily_cap', 'max_impressions', 'utm']);
        });
        Schema::dropIfExists('clients');
    }
};

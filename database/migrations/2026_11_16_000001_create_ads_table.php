<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('advertiser');
            $table->string('title', 60);
            $table->string('body', 120)->nullable();
            $table->string('cta', 20)->default('Open');
            $table->string('url');
            $table->string('image_path')->nullable();
            $table->string('icon', 16)->nullable();
            $table->string('color', 9)->default('#EC6A92');
            $table->json('genders')->nullable();
            $table->json('ages')->nullable();
            $table->json('interests')->nullable();
            $table->json('countries')->nullable();
            $table->json('languages')->nullable();
            $table->unsignedSmallInteger('weight')->default(10);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('ad_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('event', 12);
            $table->string('gender', 8)->default('');
            $table->string('age', 8)->default('');
            $table->unsignedInteger('count')->default(0);
            $table->unique(['ad_id', 'day', 'event', 'gender', 'age']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_stats');
        Schema::dropIfExists('ads');
    }
};

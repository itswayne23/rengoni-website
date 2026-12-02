<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('type', ['show', 'movie', 'short_film', 'music_video'])->default('show');
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('tagline')->nullable();
            $table->text('synopsis');
            $table->string('language')->default('Assamese');
            $table->integer('release_year')->default(2026);
            $table->string('age_rating')->default('U/A 13+');
            $table->integer('duration_minutes')->nullable();
            $table->integer('total_seasons')->default(1);
            $table->string('poster_url');
            $table->string('backdrop_url');
            $table->string('video_url')->nullable();
            $table->json('cast_list')->nullable();
            $table->string('director')->nullable();
            $table->json('tags')->nullable();
            $table->string('air_schedule')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_trending')->default(false);
            $table->boolean('is_new_release')->default(false);
            $table->boolean('is_premium')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->integer('season_number')->default(1);
            $table->integer('episode_number');
            $table->string('title');
            $table->text('synopsis')->nullable();
            $table->integer('duration_minutes')->default(24);
            $table->string('thumbnail_url');
            $table->string('video_url');
            $table->date('air_date')->nullable();
            $table->boolean('is_free')->default(true);
            $table->timestamps();
        });

        Schema::create('live_channels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->string('stream_url');
            $table->string('poster_url');
            $table->boolean('is_live')->default(true);
            $table->integer('viewer_count')->default(1240);
            $table->timestamps();
        });

        Schema::create('epg_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_channel_id')->constrained()->cascadeOnDelete();
            $table->string('program_title');
            $table->string('category')->default('Entertainment');
            $table->text('description')->nullable();
            $table->string('start_time', 5); // HH:MM (24h)
            $table->string('end_time', 5);   // HH:MM (24h)
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('watchlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'program_id']);
        });

        Schema::create('watch_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('episode_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('progress_seconds')->default(0);
            $table->integer('duration_seconds')->default(0);
            $table->timestamp('last_watched_at')->useCurrent();
            $table->timestamps();
            $table->unique(['user_id', 'program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watch_histories');
        Schema::dropIfExists('watchlists');
        Schema::dropIfExists('epg_schedules');
        Schema::dropIfExists('live_channels');
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('categories');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('world');
            $table->string('trope');
            $table->text('synopsis');
            $table->string('poster_path')->nullable();
            $table->string('status')->default('coming_soon');
            $table->timestamp('drops_at')->nullable();
            $table->unsignedSmallInteger('free_episode_count')->default(7);
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('sort_order')->default(0);
            // When Staff confirmed that every character is 18 or older. A Series can't be Live without it.
            $table->timestamp('adult_characters_confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};

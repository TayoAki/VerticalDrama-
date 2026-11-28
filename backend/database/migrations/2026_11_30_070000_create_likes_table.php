<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('likes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['viewer_id', 'episode_id']);
            // Like counts are per Episode.
            $table->index('episode_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('likes');
    }
};

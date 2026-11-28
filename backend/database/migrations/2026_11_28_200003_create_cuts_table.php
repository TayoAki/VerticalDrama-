<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('bunny_video_id')->index();
            $table->string('status')->default('processing');
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            // When the status last changed, so a late Bunny webhook can't undo a newer status.
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->unique(['episode_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuts');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watch_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position_seconds');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['viewer_id', 'episode_id']);
            // The Resume point and the default Series both start from a Viewer's latest row.
            $table->index(['viewer_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watch_progress');
    }
};

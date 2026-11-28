<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // My List: the Series each Viewer has saved.
        Schema::create('saved_series', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['viewer_id', 'series_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_series');
    }
};

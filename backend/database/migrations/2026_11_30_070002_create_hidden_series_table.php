<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Series a Viewer removed from Continue watching, and when. Progress
        // made after `hidden_at` brings the Series back.
        Schema::create('hidden_series', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            $table->timestamp('hidden_at');

            $table->unique(['viewer_id', 'series_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hidden_series');
    }
};

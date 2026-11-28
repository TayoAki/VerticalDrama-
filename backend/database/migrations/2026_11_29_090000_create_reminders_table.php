<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['viewer_id', 'series_id']);
            // The go-live job walks one Series' Reminders.
            $table->index('series_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};

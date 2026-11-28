<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            // An Expo push token, e.g. ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]. One device, one row.
            $table->string('token')->unique();
            $table->string('platform', 16);
            $table->timestamps();

            $table->index('viewer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
};

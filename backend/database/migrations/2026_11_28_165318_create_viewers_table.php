<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('install_id')->unique();
            $table->string('apple_sub')->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('preferred_cut')->default('anime');
            // Mirrored from RevenueCat, which is the source of truth for Plus (ADR 0003).
            $table->timestamp('plus_expires_at')->nullable();
            $table->string('plus_product_id')->nullable();
            $table->boolean('plus_will_renew')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('viewers');
    }
};

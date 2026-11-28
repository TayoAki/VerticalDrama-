<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('series', function (Blueprint $table) {
            // When Staff ticked "Includes AI-generated content" (flow 21); a Series can't be Live without it.
            $table->timestamp('ai_generated_disclosed_at')->nullable()->after('adult_characters_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->dropColumn('ai_generated_disclosed_at');
        });
    }
};

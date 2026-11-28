<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viewers', function (Blueprint $table) {
            // Set on an anonymous Viewer merged into another after Sign in with
            // Apple. RevenueCat may still know a purchase by the merged id.
            $table->foreignUuid('merged_into_id')->nullable()->after('apple_sub')->constrained('viewers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('viewers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merged_into_id');
        });
    }
};

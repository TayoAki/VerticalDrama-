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
            // Apple's refresh token for the Viewer's Sign in with Apple, encrypted
            // with APP_KEY. Deleting the account revokes it.
            $table->text('apple_refresh_token')->nullable()->after('apple_sub');
        });
    }

    public function down(): void
    {
        Schema::table('viewers', function (Blueprint $table) {
            $table->dropColumn('apple_refresh_token');
        });
    }
};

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
            // When RevenueCat's state that the plus_* fields mirror was current, on
            // RevenueCat's clock (to the second). A webhook event from before it is out of date.
            $table->timestamp('plus_synced_at')->nullable()->after('plus_will_renew');
        });
    }

    public function down(): void
    {
        Schema::table('viewers', function (Blueprint $table) {
            $table->dropColumn('plus_synced_at');
        });
    }
};

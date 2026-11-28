<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RevenueCat's webhook events, one row each (ADR 0003). The Partner
        // revenue report sums them by the Series whose paywall sold Plus.
        Schema::create('plus_events', function (Blueprint $table) {
            $table->id();
            // RevenueCat's event id, which its retries reuse.
            $table->string('event_id')->unique();
            $table->string('type');
            // Null when the event is about an app user who isn't a Viewer.
            $table->foreignUuid('viewer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_id')->nullable();
            // Negative for a refund.
            $table->decimal('price_in_usd', 12, 4)->nullable();
            $table->foreignId('paywall_series_id')->nullable()->constrained('series')->nullOnDelete();
            // PRODUCTION or SANDBOX: sandbox purchases (TestFlight, App Review) earn nothing.
            $table->string('environment')->nullable();
            $table->timestamp('occurred_at');
            $table->json('payload');
            $table->timestamps();

            $table->index(['paywall_series_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plus_events');
    }
};

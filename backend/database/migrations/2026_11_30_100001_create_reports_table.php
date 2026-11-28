<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Viewers' reports on Episodes, which Staff work through in the CMS.
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('viewer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->string('reason');
            $table->text('details')->nullable();
            $table->string('status')->default('open');
            // The Staff member who resolved or dismissed it.
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            // The queue: open reports, oldest first.
            $table->index(['status', 'created_at']);
            $table->index('episode_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};

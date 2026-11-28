<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fan votes: a Vote on an Episode, its two Options, and each Viewer's one
 * Ballot in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('episode_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->timestamp('closes_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            // A foreign key to vote_options, added once that table exists.
            $table->unsignedBigInteger('winning_option_id')->nullable();
            // The Episode whose Drop tells voters "your ending dropped".
            $table->foreignId('resolved_by_episode_id')->nullable()->constrained('episodes')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vote_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vote_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('label');
            $table->timestamps();

            $table->unique(['vote_id', 'position']);
        });

        Schema::table('votes', function (Blueprint $table) {
            $table->foreign('winning_option_id')->references('id')->on('vote_options')->nullOnDelete();
        });

        Schema::create('ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vote_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('vote_options')->cascadeOnDelete();
            $table->timestamps();

            // One Ballot per Viewer per Vote, even when two requests race.
            $table->unique(['vote_id', 'viewer_id']);
            // Counting an Option's Ballots.
            $table->index('option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballots');
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['winning_option_id']);
        });
        Schema::dropIfExists('vote_options');
        Schema::dropIfExists('votes');
    }
};

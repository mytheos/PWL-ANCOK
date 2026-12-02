<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 255)->unique();
            $table->string('home_team', 100);
            $table->string('away_team', 100);
            $table->string('home_logo', 255)->nullable();
            $table->string('away_logo', 255)->nullable();
            $table->string('home_short', 8);
            $table->string('home_color', 16);
            $table->string('away_short', 8);
            $table->string('away_color', 16);
            $table->string('competition', 120);
            $table->string('stadium_name', 120);
            $table->string('city', 80);
            $table->string('kickoff_label', 120);
            $table->dateTime('kickoff_at');
            $table->enum('status', ['upcoming', 'ongoing', 'finished', 'cancelled'])->default('upcoming');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['status', 'kickoff_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_sector_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('sector_id')->constrained('stadium_sectors')->restrictOnDelete();
            $table->unsignedBigInteger('price');
            $table->timestamps();

            $table->unique(['match_id', 'sector_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_sector_prices');
    }
};

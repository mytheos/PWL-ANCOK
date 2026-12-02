<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booked_seats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('sector_id')->constrained('stadium_sectors')->restrictOnDelete();
            $table->string('row_label', 5);
            $table->unsignedSmallInteger('seat_number');
            $table->unsignedBigInteger('price');
            $table->tinyInteger('is_active')->nullable()->default(1);
            $table->timestamps();

            $table->unique(
                ['match_id', 'sector_id', 'row_label', 'seat_number', 'is_active'],
                'booked_seats_active_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booked_seats');
    }
};

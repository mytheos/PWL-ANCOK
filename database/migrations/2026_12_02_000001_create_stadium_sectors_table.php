<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stadium_sectors', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('tribune', 50);
            $table->string('gate_code', 20);
            $table->string('tier_label', 100);
            $table->string('row_start', 5)->default('1');
            $table->string('row_end', 5);
            $table->unsignedSmallInteger('total_rows');
            $table->unsignedSmallInteger('seats_per_row');
            $table->unsignedBigInteger('default_price');
            $table->float('angle_start');
            $table->float('angle_end');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stadium_sectors');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id('id_tariff');
            $table->foreignId('id_locations')->constrained('locations', 'id_locations')->onDelete('cascade');
            $table->decimal('harga_per_kwh', 10, 2);
            $table->decimal('biaya_minimum', 10, 2)->default(0);
            $table->decimal('biaya_parkir', 10, 2)->default(0);
            $table->date('periode_berlaku');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};

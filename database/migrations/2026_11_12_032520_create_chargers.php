<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chargers', function (Blueprint $table) {
            $table->id('id_charger');
            $table->foreignId('id_locations')->constrained('locations', 'id_locations')->onDelete('cascade');
            $table->string('kode_perangkat')->unique();
            $table->string('tipe_konektor');
            $table->decimal('daya_kw', 8, 2);
            $table->enum('status', ['tersedia', 'digunakan', 'rusak', 'maintenance'])->default('tersedia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chargers');
    }
};

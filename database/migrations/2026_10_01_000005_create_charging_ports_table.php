<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('charging_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charging_station_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('power');
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('charging_ports'); }
};

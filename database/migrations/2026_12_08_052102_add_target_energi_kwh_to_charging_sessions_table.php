<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('charging_sessions', 'target_energi_kwh')) {
            return;
        }

        Schema::table('charging_sessions', function (Blueprint $table) {
            $table->decimal('target_energi_kwh', 8, 2)->default(20)->after('energi_kwh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            Schema::hasColumn('charging_sessions', 'target_energi_kwh')
            && DB::table('charging_sessions')->doesntExist()
        ) {
            Schema::table('charging_sessions', function (Blueprint $table): void {
                $table->dropColumn('target_energi_kwh');
            });
        }
    }
};

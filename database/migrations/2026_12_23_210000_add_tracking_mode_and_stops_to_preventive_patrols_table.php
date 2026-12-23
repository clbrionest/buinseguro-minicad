<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preventive_patrols', function (Blueprint $table) {
            $table->string('tracking_mode', 20)->default('predeterminado')->after('patrol_type');
            $table->json('gps_stops')->nullable()->after('gps_route');
        });
    }

    public function down(): void
    {
        Schema::table('preventive_patrols', function (Blueprint $table) {
            $table->dropColumn(['tracking_mode', 'gps_stops']);
        });
    }
};

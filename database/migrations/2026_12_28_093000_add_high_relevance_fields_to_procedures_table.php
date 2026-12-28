<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procedures', function (Blueprint $table) {
            $table->boolean('is_high_relevance')->default(false)->index()->after('is_preventive');
            $table->string('high_relevance_reason', 255)->nullable()->after('is_high_relevance');
        });
    }

    public function down(): void
    {
        Schema::table('procedures', function (Blueprint $table) {
            $table->dropIndex(['is_high_relevance']);
            $table->dropColumn(['is_high_relevance', 'high_relevance_reason']);
        });
    }
};

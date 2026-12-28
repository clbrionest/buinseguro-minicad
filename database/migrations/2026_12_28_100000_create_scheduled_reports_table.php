<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_reports', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('description', 300)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('date_range_preset', 30)->default('last_7d'); // last_24h | last_7d | last_30d | this_month | last_month
            $table->json('filters')->nullable();
            $table->json('sections')->nullable();
            $table->string('frequency', 20)->default('manual'); // manual | daily | weekly | monthly
            $table->unsignedTinyInteger('schedule_day')->nullable(); // 1-7 (weekly ISO) | 1-28 (monthly)
            $table->string('schedule_time', 5)->default('08:00');
            $table->json('recipients')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_reports');
    }
};

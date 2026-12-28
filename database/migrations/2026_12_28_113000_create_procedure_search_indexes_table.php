<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedure_search_indexes', function (Blueprint $table) {
            $table->foreignId('procedure_id')->primary()->constrained('procedures')->cascadeOnDelete();
            $table->longText('searchable_text');
            $table->text('metadata_text')->nullable();
            $table->longText('logs_text')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('procedure_search_indexes', function (Blueprint $table) {
                $table->fullText('searchable_text', 'procedure_search_indexes_fulltext');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('procedure_search_indexes');
    }
};

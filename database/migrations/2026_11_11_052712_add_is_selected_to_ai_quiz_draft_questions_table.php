<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_quiz_draft_questions', function (Blueprint $table) {
            $table->boolean('is_selected')->default(true)->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_quiz_draft_questions', function (Blueprint $table) {
            $table->dropColumn('is_selected');
        });
    }
};

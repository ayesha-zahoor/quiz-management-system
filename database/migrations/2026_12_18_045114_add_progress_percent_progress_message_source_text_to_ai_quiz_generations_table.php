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
        Schema::table('ai_quiz_generations', function (Blueprint $table) {
    $table->longText('source_text')->change();
    $table->string('progress_message')->nullable();
    $table->unsignedTinyInteger('progress_percent')->default(0);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_quiz_generations', function (Blueprint $table) {
            $table->dropColumn(['source_text']);
            $table->dropColumn(['progress_message']);
            $table->dropColumn(['progress_percent']);
        });
    }
};

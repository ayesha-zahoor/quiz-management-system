
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_quiz_draft_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('generation_id')
                ->constrained('ai_quiz_generations')
                ->cascadeOnDelete();

            $table->longText('question_text');
            $table->longText('explanation')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('marks')->default(1);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_quiz_draft_questions');
    }
};

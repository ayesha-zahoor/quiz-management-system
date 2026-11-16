
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_quiz_draft_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('draft_question_id')
                ->constrained('ai_quiz_draft_questions')
                ->cascadeOnDelete();

            $table->text('option_text');
            $table->string('image_url')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_quiz_draft_options');
    }
};
